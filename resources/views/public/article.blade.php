@extends('layouts.public')

@section('title', $article->title.' · 新闻信息管理系统')
@section('description', $article->excerpt_text)

@section('content')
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
                        @endif
                    </div>
                    <h1>{{ $article->title }}</h1>
                    <div class="byline">
                        <span>作者：{{ $article->author }}</span>
                        <span class="meta-dot"></span>
                        <span>{{ $article->published_at?->format('Y-m-d H:i') }}</span>
                        <span class="meta-dot"></span>
                        <span>{{ number_format($article->views) }} 次阅读</span>
                        <span class="meta-dot"></span>
                        <span>{{ $comments->count() }} 条评论</span>
                    </div>
                </header>

                @if($article->cover_url)
                    <figure class="article-cover">
                        <img src="{{ $article->cover_url }}" alt="{{ $article->title }}">
                    </figure>
                @endif

                {{-- 正文已由 HtmlSanitizer 白名单清洗，这里可以直接输出 --}}
                <div class="article-content rich">
                    {!! $article->rendered_content !!}
                </div>

                @if($article->tags->isNotEmpty())
                    <div class="tag-row">
                        @foreach($article->tags as $tag)
                            <a href="{{ route('search', ['q' => $tag->name]) }}">#{{ $tag->name }}</a>
                        @endforeach
                    </div>
                @endif
            </article>

            <section class="comments">
                <h2>评论（{{ $comments->count() }}）</h2>

                @forelse($comments as $comment)
                    <div class="comment-item">
                        <div class="head">
                            <span class="avatar">{{ mb_substr($comment->nickname, 0, 1) }}</span>
                            <span class="name">{{ $comment->nickname }}</span>
                            <span>{{ $comment->created_at->format('Y-m-d H:i') }}</span>
                        </div>
                        {{-- Blade 自动转义，评论里的 HTML 只会当文本显示 --}}
                        <p style="margin:0;color:#344054">{{ $comment->content }}</p>
                    </div>
                @empty
                    <p style="color:var(--muted)">还没有评论，来说两句。</p>
                @endforelse

                <form class="comment-form" method="POST" action="{{ route('comments.store', $article->slug) }}">
                    @csrf
                    <h3 style="font-size:15px">发表评论</h3>
                    <p class="hint" style="margin-bottom:12px">评论提交后需要审核，通过后才会显示在这里。</p>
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

        <aside class="sidebar">
            <section class="side-card">
                <h3>相关阅读</h3>
                <ul class="comment-mini">
                    @forelse($related as $item)
                        <li>
                            <a href="{{ route('articles.show', $item->slug) }}">{{ $item->title }}</a>
                            <div class="who" style="margin-top:2px">
                                <span>{{ $item->author }}</span>
                                <span>{{ $item->published_at?->format('m-d') }}</span>
                            </div>
                        </li>
                    @empty
                        <li style="color:var(--muted)">这个栏目暂时没有其它文章。</li>
                    @endforelse
                </ul>
            </section>

            <section class="side-card">
                <h3>热门文章 <span>按阅读量</span></h3>
                <ol class="rank-list">
                    @foreach($popular as $item)
                        <li><a href="{{ route('articles.show', $item->slug) }}">{{ $item->title }}</a></li>
                    @endforeach
                </ol>
            </section>

            <section class="side-card">
                <h3>栏目导航</h3>
                <div class="tag-cloud">
                    @foreach($categories as $item)
                        <a href="{{ route('categories.show', $item->slug) }}">{{ $item->name }}（{{ $item->articles_count }}）</a>
                    @endforeach
                </div>
            </section>
        </aside>
    </div>
@endsection