<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrashController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->query('type', 'articles');

        return view('admin.trash.index', [
            'type' => $type,
            'articles' => Article::onlyTrashed()->with('category')->latest('deleted_at')->paginate(10, ['*'], 'articles_page'),
            'comments' => Comment::onlyTrashed()->with('article')->latest('deleted_at')->paginate(10, ['*'], 'comments_page'),
            'articleTrashCount' => Article::onlyTrashed()->count(),
            'commentTrashCount' => Comment::onlyTrashed()->count(),
        ]);
    }

    public function restoreArticle(int $id): RedirectResponse
    {
        $article = Article::onlyTrashed()->findOrFail($id);
        $article->restore();

        return back()->with('status', '文章《'.$article->title.'》已恢复到文章列表。');
    }

    public function forceDeleteArticle(int $id): RedirectResponse
    {
        $article = Article::onlyTrashed()->findOrFail($id);

        // 彻底删除时才真正清掉封面文件，软删除阶段保留图片，方便恢复。
        ImageStore::delete($article->cover_image);
        $article->forceDelete();

        return back()->with('status', '文章已彻底删除，不可恢复。');
    }

    public function restoreComment(int $id): RedirectResponse
    {
        $comment = Comment::onlyTrashed()->findOrFail($id);
        $comment->restore();

        return back()->with('status', '评论已恢复。');
    }

    public function forceDeleteComment(int $id): RedirectResponse
    {
        Comment::onlyTrashed()->findOrFail($id)->forceDelete();

        return back()->with('status', '评论已彻底删除。');
    }
}
