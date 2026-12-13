<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Tag;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request, ?Category $category = null): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $keyword = mb_substr($keyword, 0, 60);

        $base = Article::query()
            ->published()
            ->with(['category', 'tags'])
            ->withCount(['comments as approved_comments_count' => fn ($query) => $query->where('is_approved', true)])
            ->when($category, fn ($query) => $query->where('category_id', $category->id))
            ->when($keyword !== '', fn ($query) => \App\Support\LikeSearch::apply(
                $query,
                ['title', 'excerpt', 'content'],
                $keyword
            ));

        $articles = (clone $base)->latest('published_at')->paginate(6)->withQueryString();

        // 只有在首页无筛选时，才把最新一篇提升为头条，避免筛选结果错位。
        $featured = ($category === null && $keyword === '' && $articles->currentPage() === 1)
            ? (clone $base)->latest('published_at')->first()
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
            'categories' => $this->categories(),
            'popular' => Article::published()->orderByDesc('views')->take(5)->get(),
            'latestComments' => Comment::with('article')->where('is_approved', true)->latest()->take(4)->get(),
            'tags' => Tag::withCount('articles')->orderByDesc('articles_count')->take(12)->get(),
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
            $article->increment('views');
        }

        return view('public.article', [
            'article' => $article,
            'comments' => $article->approvedComments()->latest()->take(30)->get(),
            'related' => Article::published()
                ->where('category_id', $article->category_id)
                ->whereKeyNot($article->id)
                ->latest('published_at')
                ->take(3)
                ->get(),
            'categories' => $this->categories(),
            'popular' => Article::published()->orderByDesc('views')->take(5)->get(),
        ]);
    }

    public function about(): View
    {
        return view('public.about', [
            'categories' => $this->categories(),
            'popular' => Article::published()->orderByDesc('views')->take(5)->get(),
        ]);
    }

    private function categories()
    {
        return Category::withCount(['articles' => fn ($query) => $query->published()])
            ->orderBy('sort')
            ->orderBy('id')
            ->get();
    }
}