<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommentController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'pending');

        $comments = Comment::with(['article', 'parent'])
            ->when($status === 'pending', fn ($query) => $query->where('is_approved', false))
            ->when($status === 'approved', fn ($query) => $query->where('is_approved', true))
            ->when($status === 'flagged', fn ($query) => $query->where('is_flagged', true))
            ->when($request->filled('q'), fn ($query) => $query->where('content', 'like', '%'.$request->query('q').'%'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.comments.index', [
            'comments' => $comments,
            'status' => $status,
            'keyword' => (string) $request->query('q', ''),
            'pendingCount' => Comment::where('is_approved', false)->count(),
            'flaggedCount' => Comment::where('is_flagged', true)->count(),
        ]);
    }

    public function approve(Comment $comment): RedirectResponse
    {
        $comment->update(['is_approved' => true]);

        return back()->with('status', '评论已通过审核。');
    }

    /** 后台直接以“管理员”身份回复，自动通过审核并邮件通知原评论者。 */
    public function reply(Request $request, Comment $comment): RedirectResponse
    {
        $data = $request->validate([
            'content' => ['required', 'string', 'min:2', 'max:1000'],
        ], [
            'content.required' => '回复内容不能为空。',
            'content.max' => '回复最多 1000 字。',
        ]);

        $rootId = $comment->parent_id ?: $comment->id;

        Comment::create([
            'article_id' => $comment->article_id,
            'parent_id' => $rootId,
            'nickname' => $request->user()->name.'（管理员）',
            'email' => $request->user()->email,
            'content' => $data['content'],
            'is_approved' => true,
            'is_staff' => true,
            'ip' => $request->ip(),
        ]);

        $comment->loadMissing('article');
        \App\Support\CommentNotifier::reply($comment, $data['content']);

        return back()->with('status', '回复已发布，并通过邮件通知了评论者。');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return back()->with('status', '评论已移入回收站。');
    }
}