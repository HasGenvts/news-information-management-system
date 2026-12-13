<?php

namespace App\Http\Controllers;

use App\Http\Requests\CommentRequest;
use App\Models\Article;
use App\Models\Comment;
use Illuminate\Http\RedirectResponse;

class CommentController extends Controller
{
    public function store(CommentRequest $request, string $slug): RedirectResponse
    {
        $article = Article::published()->where('slug', $slug)->firstOrFail();

        $comment = Comment::create([
            'article_id' => $article->id,
            'nickname' => $request->validated('nickname'),
            'email' => $request->validated('email'),
            'content' => $request->validated('content'),
            'is_approved' => false,
            'ip' => $request->ip(),
        ]);

        return redirect()
            ->route('articles.show', $article->slug)
            ->with('status', $comment->id
                ? '评论已提交，通过审核后即可显示。'
                : '评论提交失败，请稍后再试。');
    }
}