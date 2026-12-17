<?php

namespace App\Support;

use App\Models\Comment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * 评论通知。
 *
 * 邮件走 Laravel 的 Mail 门面，默认 MAIL_MAILER=log 时只会写日志，
 * 配好 SMTP 就自动变成真发信；发信失败不影响评论落库。
 */
class CommentNotifier
{
    public static function reply(Comment $original, string $replyContent): void
    {
        if (! filled($original->email)) {
            return;
        }

        $articleTitle = $original->article?->title ?? '文章';
        $url = $original->article ? route('articles.show', $original->article->slug) : config('app.url');

        try {
            Mail::raw(
                "你在《{$articleTitle}》下的评论收到了管理员回复：\n\n"
                .$replyContent."\n\n"
                ."查看原文：{$url}\n\n（此邮件由系统自动发送，请勿直接回复）",
                function ($message) use ($original, $articleTitle) {
                    $message->to($original->email)
                        ->subject('你的评论收到回复 · '.$articleTitle);
                }
            );
        } catch (Throwable $e) {
            Log::warning('评论回复通知发送失败', [
                'comment_id' => $original->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
