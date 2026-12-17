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
        // 软删除：只打标记，封面文件保留，回收站里可以一键恢复。
        // 评论跟着一起软删，避免文章恢复后冒出一堆过期讨论。
        $article->comments()->delete();
        $article->delete();

        return redirect()->route('admin.articles.index')
            ->with('status', '文章《'.$title.'》已移入回收站，可在回收站恢复。');
    }

    /** 批量：发布 / 转草稿 / 置顶 / 取消置顶 / 改栏目 / 移入回收站。 */
    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer'],
            'action' => ['required', 'string', 'in:publish,draft,pin,unpin,category,trash'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
        ], [
            'ids.required' => '请先勾选要操作的文章。',
            'action.required' => '请选择批量操作。',
        ]);

        $articles = Article::whereIn('id', $data['ids'])->get();
        $count = $articles->count();

        if ($count === 0) {
            return back()->withErrors(['ids' => '没有找到要操作的文章。']);
        }

        $message = match ($data['action']) {
            'publish' => $this->bulkPublish($articles),
            'draft' => $this->bulkDraft($articles),
            'pin' => $this->bulkPin($articles),
            'unpin' => $this->bulkUnpin($articles),
            'category' => $this->bulkCategory($articles, (int) ($data['category_id'] ?? 0)),
            'trash' => $this->bulkTrash($articles),
        };

        return back()->with('status', $message);
    }

    /** 生成/重置草稿预览链接，返回给列表页展示。 */
    public function previewToken(Article $article): RedirectResponse
    {
        $token = $article->resetPreviewToken();

        return back()->with('status', '预览链接已生成：'.url('/preview/'.$token));
    }

    private function bulkPublish($articles): string
    {
        foreach ($articles as $article) {
            $article->status = Article::STATUS_PUBLISHED;
            $article->published_at ??= now();
            $article->save();
        }

        return '已发布 '.$articles->count().' 篇文章。';
    }

    private function bulkDraft($articles): string
    {
        foreach ($articles as $article) {
            $article->status = Article::STATUS_DRAFT;
            $article->save();
        }

        return '已将 '.$articles->count().' 篇文章转为草稿。';
    }

    private function bulkPin($articles): string
    {
        foreach ($articles as $article) {
            $article->pin();
        }

        return '已置顶 '.$articles->count().' 篇文章。';
    }

    private function bulkUnpin($articles): string
    {
        foreach ($articles as $article) {
            $article->unpin();
        }

        return '已取消置顶 '.$articles->count().' 篇文章。';
    }

    private function bulkCategory($articles, int $categoryId): string
    {
        if ($categoryId <= 0) {
            return '请选择目标栏目后再执行。';
        }

        Article::whereIn('id', $articles->pluck('id'))->update(['category_id' => $categoryId]);

        return '已把 '.$articles->count().' 篇文章移到新栏目。';
    }

    private function bulkTrash($articles): string
    {
        if (! Auth::user()->isAdmin()) {
            abort(403, '只有超级管理员可以删除文章。');
        }

        Article::whereIn('id', $articles->pluck('id'))->get()->each(function (Article $article) {
            $article->comments()->delete();
            $article->delete();
        });

        return '已把 '.$articles->count().' 篇文章移入回收站。';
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