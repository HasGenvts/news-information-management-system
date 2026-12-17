<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ArticleRequest;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Support\HtmlSanitizer;
use App\Support\ImageStore;
use App\Support\LikeSearch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = mb_substr(trim((string) $request->query('q', '')), 0, 60);
        $status = $request->query('status');
        $categoryId = $request->query('category');

        $articles = Article::query()
            ->with(['category', 'tags'])
            ->when($keyword !== '', fn ($query) => LikeSearch::apply($query, ['title'], $keyword))
            ->when(in_array($status, ['published', 'draft'], true), fn ($query) => $query->where('status', $status))
            ->when($categoryId, fn ($query) => $query->where('category_id', (int) $categoryId))
            ->orderByDesc('is_pinned')
            ->orderByDesc('pinned_at')
            ->latest('updated_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.articles.index', [
            'articles' => $articles,
            'categories' => Category::orderBy('sort')->get(),
            'keyword' => $keyword,
            'status' => $status,
            'categoryId' => $categoryId,
        ]);
    }

    public function create(): View
    {
        return view('admin.articles.form', [
            'article' => new Article(['status' => Article::STATUS_PUBLISHED, 'author' => Auth::user()->name]),
            'categories' => Category::orderBy('sort')->get(),
        ]);
    }

    public function store(ArticleRequest $request): RedirectResponse
    {
        $article = new Article($this->payload($request));
        $article->user_id = $request->user()->id;
        $article->slug = Article::makeSlug($request->validated('title'));
        $article->save();

        $this->syncTags($article, $request);
        $this->syncCoverFromHtml($article);

        return redirect()->route('admin.articles.index')
            ->with('status', '文章《'.$article->title.'》已保存。');
    }    public function edit(Article $article): View
    {
        return view('admin.articles.form', [
            'article' => $article->load('tags'),
            'categories' => Category::orderBy('sort')->get(),
        ]);
    }

    public function update(ArticleRequest $request, Article $article): RedirectResponse
    {
        $oldCover = $article->cover_image;

        $article->fill($this->payload($request, $article));

        if ($article->isDirty('title')) {
            $article->slug = Article::makeSlug($article->title, $article->id);
        }

        $article->save();
        $this->syncTags($article, $request);
        $this->syncCoverFromHtml($article);

        // 换了封面就把旧图删掉，避免 storage 里堆孤儿文件
        if ($oldCover !== $article->cover_image) {
            ImageStore::delete($oldCover);
        }

        return redirect()->route('admin.articles.index')
            ->with('status', '文章《'.$article->title.'》已更新。');
    }

    /** 列表页一键置顶 / 取消置顶。 */
    public function togglePin(Article $article): RedirectResponse
    {
        if ($article->is_pinned) {
            $article->unpin();
            $message = '已取消置顶';
        } else {
            $article->pin();
            $message = '已置顶，前台首页会优先展示';
        }

        return back()->with('status', '文章《'.$article->title.'》'.$message.'。');
    }

    public function destroy(Article $article): RedirectResponse
    {
        // 只有超管可以删除文章，编辑误删的代价太高。
        if (! Auth::user()->isAdmin()) {
            abort(403, '只有超级管理员可以删除文章。');
        }

        $title = $article->title;
        $cover = $article->cover_image;
        $article->delete();
        ImageStore::delete($cover);

        return redirect()->route('admin.articles.index')
            ->with('status', '文章《'.$title.'》已删除。');
    }

    private function payload(ArticleRequest $request, ?Article $article = null): array
    {
        $raw = (string) $request->validated('content');

        $data = [
            'title' => $request->validated('title'),
            'category_id' => $request->validated('category_id'),
            'author' => $request->validated('author'),
            'excerpt' => $request->validated('excerpt'),
            // 富文本入库前先过一遍白名单，脏标签不会进数据库
            'content' => HtmlSanitizer::looksLikeHtml($raw) ? HtmlSanitizer::clean($raw) : $raw,
            'cover_image' => $request->validated('cover_image'),
            'status' => $request->validated('status'),
        ];

        if ($request->hasFile('cover_file')) {
            $data['cover_image'] = ImageStore::store($request->file('cover_file'))['path'];
        }

        $data['excerpt'] = filled($data['excerpt'])
            ? $data['excerpt']
            : mb_substr(HtmlSanitizer::toText($raw), 0, 90);

        $data['published_at'] = $request->filled('published_at')
            ? $request->date('published_at')
            : now();

        $data['is_pinned'] = $request->boolean('is_pinned');
        $data['pinned_at'] = $data['is_pinned']
            ? ($article?->pinned_at ?? now())
            : null;

        return $data;
    }

    private function syncTags(Article $article, ArticleRequest $request): void
    {
        $ids = collect($request->tags())
            ->map(fn (string $name) => Tag::firstOrCreate(['name' => $name])->id)
            ->all();

        $article->tags()->sync($ids);
    }

    /**
     * 正文里贴的第一张图自动当作封面，省掉编辑手动填路径。
     */
    private function syncCoverFromHtml(Article $article): void
    {
        if (filled($article->cover_image)) {
            return;
        }

        if (preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', (string) $article->content, $m)) {
            $article->forceFill(['cover_image' => $m[1]])->save();
        }
    }
}