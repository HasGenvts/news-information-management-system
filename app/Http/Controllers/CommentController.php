<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Article;
use App\Models\BannedWord;
use App\Models\Comment;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;

class CommentController extends Controller
{
    public function store(CommentRequest $request, string $slug): RedirectResponse
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        $parent = null;

        if ($request->filled('parent_id')) {
            $parent = Comment::query()
                ->where('article_id', $article->id)
                ->where('is_approved', true)
                ->find($request->integer('parent_id'));

            // 只允许回复顶层评论，回复的回复统一挂回顶层，展示永远两层。
            if ($parent && $parent->parent_id) {
                $parent = $parent->parent()->first();
            }
        }

        $content = (string) $request->validated('content');
        $flagged = BannedWord::matchIn($content) !== null;

        $comment = Comment::create([
            'article_id' => $article->id,
            'parent_id' => $parent?->id,
            'nickname' => $request->validated('nickname'),
            'email' => $request->validated('email'),
            'content' => $content,
            // 命中敏感词一律进人工审核队列，不受"免审核"设置影响
            'is_approved' => ! Setting::flag('comment_require_approval') && ! $flagged,
            'is_flagged' => $flagged,
            'ip' => $request->ip(),
        ]);

        if (! $comment->exists) {
            return back()->withErrors(['content' => '评论提交失败，请稍后再试。']);
        }

        $message = $comment->is_approved
            ? ($parent ? '回复已发布。' : '评论已发布。')
            : ($flagged ? '内容命中敏感词，已进入人工审核队列。' : '评论已提交，通过审核后即可显示。');

        return redirect()
            ->route('articles.show', $article->slug)
            ->with('status', $message)
            ->withFragment('comments');
    }
}
