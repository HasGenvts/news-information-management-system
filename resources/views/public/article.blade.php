@extends('layouts.public')

@section('title', $article->title.' · 新闻信息管理系统')
@section('description', $article->excerpt_text)
@section('og_type', 'article')
@if($article->cover_url)
    @section('og_image', $article->cover_url)
@endif

@push('head')
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            'headline' => $article->title,
            'description' => $article->excerpt_text,
            'datePublished' => $article->published_at?->toIso8601String(),
            'dateModified' => $article->updated_at?->toIso8601String(),
            'author' => ['@type' => 'Person', 'name' => $article->author],
            'publisher' => ['@type' => 'Organization', 'name' => \App\Models\Setting::get('site_name', '新闻信息管理系统')],
            'mainEntityOfPage' => url()->current(),
            'image' => $article->cover_url ? [$article->cover_url] : [],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>
@endpush

@section('content')
    <div id="read-progress" class="read-progress"></div>

    @if($isPreview)
        <div class="alert alert-info">
            这是草稿预览页（token 访问），内容尚未发布，搜索引擎不会收录。
        </div>
    @endif

    <div class="article-page">
        <div>
            <article class="article-sheet">
                <header class="article-head">
                    <div class="byline" style="margin-bottom:10px">
                        <a class="cat" href="{{ route('categories.show', $article->category->slug) }}"
                           style="color:var(--accent);background:var(--accent-soft);padding:2px 10px;border-radius:999px;font-size:12px">
                            {{ $article->category->name }}
                        </a>
                        @if($article->is_pinned)
                            <span class="pin-chip">置顶</span>
                        @endif
                        @if(! $article->isPublished())
                            <span class="badge badge-draft">草稿预览</span>
                        @elseif($article->isScheduled())
                            <span class="badge badge-scheduled">定时发布</span>
                        @endif
                    </div>
                    <h1>{{ $article->title }}</h1>
                    <div class="byline">
                        @if($article->user_id)
                            <a href="{{ route('authors.show', $article->user_id) }}"
                               style="color:inherit">{{ $article->author }}</a>
                        @else
                            <span>{{ $article->author }}</span>
                        @endif
                        <span class="meta-dot"></span>
                        <span>{{ $article->published_at?->format('Y-m-d H:i') }}</span>
                        <span class="meta-dot"></span>
                        <span>{{ number_format($article->views) }} 次阅读</span>
                        <span class="meta-dot"></span>
                        <span>{{ $commentCount }} 条评论</span>
                    </div>
                </header>

                <div class="article-tools">
                    <button class="tool-btn" type="button" data-font="down" title="减小字号">A−</button>
                    <button class="tool-btn" type="button" data-font="up" title="放大字号">A+</button>
                    <button class="tool-btn" type="button" data-share title="复制链接">分享</button>
                </div>

                @if($article->cover_url)
                    <figure class="article-cover">
                        <img src="{{ $article->cover_url }}" alt="{{ $article->title }}">
                    </figure>
                @endif

                @php($hasToc = substr_count($article->rendered_content, '<h2') + substr_count($article->rendered_content, '<h3') >= 2)
                <div class="article-with-toc {{ $hasToc ? '' : 'no-toc' }}">
                    {{-- 正文已由 HtmlSanitizer 白名单清洗，这里可以直接输出 --}}
                    <div class="article-content rich">
                        {!! $article->rendered_content !!}
                    </div>

                    <nav class="article-toc" id="article-toc" aria-label="文章目录" @if(! $hasToc) hidden @endif>
                        <div class="toc-title">目录</div>
                    </nav>
                </div>

                @if($article->tags->isNotEmpty())
                    <div class="tag-row">
                        @foreach($article->tags as $tag)
                            <a href="{{ route('tags.show', $tag->slug) }}">#{{ $tag->name }}</a>
                        @endforeach
                    </div>
                @endif
            </article>

            <section class="comments" id="comments">
                <h2>评论（{{ $commentCount }}）</h2>

                @forelse($comments as $comment)
                    <div class="comment-item" id="comment-{{ $comment->id }}">
                        <div class="head">
                            <span class="avatar">{{ mb_substr($comment->nickname, 0, 1) }}</span>
                            <span class="name">{{ $comment->nickname }}</span>
                            @if($comment->is_staff)<span class="badge badge-draft">管理员</span>@endif
                            <span>{{ $comment->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        {{-- Blade 自动转义，评论里的 HTML 只会当文本显示 --}}
                        <p style="margin:0;color:var(--body-text,#344054)">{{ $comment->content }}</p>
                        <button class="btn btn-sm btn-ghost" type="button"
                                data-reply-to="{{ $comment->id }}" data-reply-name="{{ $comment->nickname }}">回复</button>

                        @if($comment->replies->isNotEmpty())
                            <div class="comment-replies">
                                @foreach($comment->replies as $reply)
                                    <div class="comment-item reply" id="comment-{{ $reply->id }}">
                                        <div class="head">
                                            <span class="avatar small">{{ mb_substr($reply->nickname, 0, 1) }}</span>
                                            <span class="name">{{ $reply->nickname }}</span>
                                            @if($reply->is_staff)<span class="badge badge-draft">管理员</span>@endif
                                            <span>{{ $reply->created_at->format('Y-m-d H:i') }}</span>
                                        </div>
                                        <p style="margin:0">{{ $reply->content }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <p style="color:var(--muted)">还没有评论，来说两句。</p>
                @endforelse

                <form class="comment-form" id="comment-form" method="POST" action="{{ route('comments.store', $article->slug) }}">
                    @csrf
                    <input type="hidden" name="parent_id" id="parent_id" value="">
                    <h3 style="font-size:15px">发表评论</h3>
                    <p class="hint" id="reply-hint" hidden>
                        正在回复 <strong>该评论</strong>
                        <button class="btn btn-sm btn-ghost" type="button" id="reply-cancel">取消回复</button>
                    </p>
                    <p class="hint" style="margin-bottom:12px">评论提交后需要审核，通过后才会显示在这里；命中敏感词会进入人工队列。</p>
                    <div class="form-row">
                        <div class="field">
                            <label for="nickname">昵称</label>
                            <input class="input" id="nickname" name="nickname" value="{{ old('nickname') }}" maxlength="40" required>
                        </div>
                        <div class="field">
                            <label for="email">邮箱（选填，不会公开）</label>
                            <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" maxlength="120">
                        </div>
                    </div>
                    <div class="field">
                        <label for="content">评论内容</label>
                        <textarea class="textarea" id="content" name="content" maxlength="500" required>{{ old('content') }}</textarea>
                    </div>
                    <button class="btn btn-primary" type="submit">提交评论</button>
                </form>
            </section>
        </div>

        @include('public.partials.sidebar')
    </div>
@endsection
