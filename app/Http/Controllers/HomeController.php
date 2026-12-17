<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Comment;
use App\Models\Setting;
use App\Models\Tag;
use App\Models\User;
use App\Support\LikeSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request, ?Category $category = null): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $keyword = mb_substr($keyword, 0, 60);
        $perPage = max(3, min(24, (int) Setting::get('home_per_page', '6')));

        $base = Article::query()
            ->published()
            ->with(['category', 'tags'])
            ->withCount(['comments as approved_comments_count' => fn ($query) => $query->where('is_approved', true)])
            ->when($category, fn ($query) => $query->where('category_id', $category->id))
            ->when($keyword !== '', fn ($query) => LikeSearch::apply(
                $query,
                ['title', 'excerpt', 'content'],
                $keyword
            ));

        $articles = (clone $base)->pinnedFirst()->paginate($perPage)->withQueryString();

        // 只有在首页无筛选时，才把最靠前的一篇提升为头条（置顶优先），避免筛选结果错位。
        $featured = ($category === null && $keyword === '' && $articles->currentPage() === 1 && Setting::flag('home_show_hero'))
            ? (clone $base)->pinnedFirst()->first()
            : null;

        $gridArticles = $featured
            ? $articles->getCollection()->slice(1)->values()
            : $articles->getCollection();

        return view('public.home', [
            'articles' => $articles,
            'gridArticles' => $gridArticles,
            'featured' => $featured,
            'category' => $category,
            'keyword' => $keyword,
            'isHome' => $category === null && $keyword === '',
            'categories' => $this->categories(),
            'popular' => Setting::flag('home_show_popular')
                ? Article::published()->orderByDesc('views')->take(5)->get()
                : collect(),
            'latestComments' => Setting::flag('home_show_comments') ? $this->latestComments() : collect(),
            'tags' => Setting::flag('home_show_tags')
                ? Tag::withCount('articles')->orderByDesc('articles_count')->take(12)->get()
                : collect(),
            'collections' => Collection::query()->where('is_active', true)->orderBy('sort')->take(4)->get(),
            'notice' => Setting::get('site_notice'),
            'settings' => Setting::allValues(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $article = Article::with(['category', 'tags', 'user'])->where('slug', $slug)->firstOrFail();
        $isStaff = (bool) $request->user()?->isStaff();

        // 草稿或未到发布时间的文章，只有后台人员能预览，普通访客一律 404。
        if (! $article->isPublished() && ! $isStaff) {
            abort(404);
        }

        if ($article->isPublished()) {
            $this->recordView($request, $article);
        }

        return $this->renderArticle($article);
    }

    /** 草稿分享链接：token 对得上就能看，不要求登录。 */
    public function preview(string $token): View
    {
        $article = Article::with(['category', 'tags', 'user'])
            ->where('preview_token', $token)
            ->firstOrFail();

        return $this->renderArticle($article, true);
    }

    public function tag(Tag $tag): View
    {
        $articles = Article::query()
            ->published()
            ->with('category')
            ->whereHas('tags', fn ($query) => $query->whereKey($tag->id))
            ->pinnedFirst()
            ->paginate(max(3, min(24, (int) Setting::get('home_per_page', '6'))))
            ->withQueryString();

        return view('public.taxonomy', [
            'heading' => '#'.$tag->name,
            'subheading' => '标签下共 '.$articles->total().' 篇文章',
            'articles' => $articles,
            'categories' => $this->categories(),
            'popular' => Article::published()->orderByDesc('views')->take(5)->get(),
            'latestComments' => $this->latestComments(),
        ]);
    }

    public function author(User $user): View
    {
        $articles = Article::query()
            ->published()
            ->with('category')
            ->where('user_id', $user->id)
            ->pinnedFirst()
            ->paginate(max(3, min(24, (int) Setting::get('home_per_page', '6'))))
            ->withQueryString();

        return view('public.taxonomy', [
            'heading' => $user->name,
            'subheading' => '作者共发布 '.$articles->total().' 篇文章',
            'articles' => $articles,
            'categories' => $this->categories(),
            'popular' => Article::published()->orderByDesc('views')->take(5)->get(),
            'latestComments' => $this->latestComments(),
        ]);
    }

    public function collection(Collection $collection): View
    {
        abort_unless($collection->is_active, 404);

        $articles = $collection->articles()
            ->where('articles.status', Article::STATUS_PUBLISHED)
            ->whereNotNull('articles.published_at')
            ->where('articles.published_at', '<=', now())
            ->with('category')
            ->orderBy('article_collection.sort')
            ->paginate(12);

        return view('public.collection', [
            'collection' => $collection,
            'articles' => $articles,
            'categories' => $this->categories(),
        ]);
    }

    public function about(): View
    {
        return view('public.about', [
            'categories' => $this->categories(),
            'popular' => Article::published()->orderByDesc('views')->take(5)->get(),
            'latestComments' => $this->latestComments(),
        ]);
    }

    /** 搜索联想：标题包含匹配，最多 6 条，前端下拉用。 */
    public function suggest(Request $request): JsonResponse
    {
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 40);

        if ($keyword === '') {
            return response()->json(['items' => []]);
        }

        $items = Article::query()
            ->published()
            ->where(fn ($query) => LikeSearch::apply($query, ['title'], $keyword))
            ->orderByDesc('views')
            ->limit(6)
            ->get(['title', 'slug'])
            ->map(fn (Article $article) => [
                'title' => $article->title,
                'url' => route('articles.show', $article->slug),
            ]);

        return response()->json(['items' => $items]);
    }

    private function renderArticle(Article $article, bool $isPreview = false): View
    {
        return view('public.article', [
            'article' => $article,
            'isPreview' => $isPreview,
            'comments' => $article->approvedComments()
                ->roots()
                ->with(['replies' => fn ($query) => $query->where('is_approved', true)])
                ->latest()
                ->take(30)
                ->get(),
            'commentCount' => $article->approvedComments()->count(),
            'related' => Article::published()
                ->where('category_id', $article->category_id)
                ->whereKeyNot($article->id)
                ->latest('published_at')
                ->take(3)
                ->get(),
            'categories' => $this->categories(),
            'popular' => Article::published()->orderByDesc('views')->take(5)->get(),
            'latestComments' => $this->latestComments(),
        ]);
    }

    /** 最新已审评论，首页与各页侧栏共用。 */
    private function latestComments()
    {
        return Comment::with('article')
            ->where('is_approved', true)
            ->latest()
            ->take(4)
            ->get();
    }

    /** 阅读量：同一浏览器一天只记一次，同时累加日粒度统计。 */
    private function recordView(Request $request, Article $article): void
    {
        $key = 'seen_article_'.$article->id;
        $session = $request->session();

        // 双重判重：cookie 给浏览器用，session 兜底（禁用 cookie 时也不会重复计数）
        if ($request->cookie($key) || $session->has($key)) {
            return;
        }

        $article->increment('views');
        \App\Models\ArticleDailyView::bump($article->id);

        $session->put($key, true);
        cookie()->queue(cookie($key, '1', 60 * 24));
    }

    private function categories()
    {
        return Category::withCount(['articles' => fn ($query) => $query->published()])
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }
}
