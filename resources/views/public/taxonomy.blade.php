@extends('layouts.public')

@section('title', $heading.' · 新闻信息管理系统')

@section('content')
    <div class="section-head">
        <h2>{{ $heading }}</h2>
        <span class="more">{{ $subheading }} · 第 {{ $articles->currentPage() }} / {{ max(1, $articles->lastPage()) }} 页</span>
    </div>

    <div class="layout">
        <div>
            @if($articles->isEmpty())
                <div class="card empty">这里还没有文章。</div>
            @else
                <div class="article-list">
                    @foreach($articles as $article)
                        <article class="article-item">
                            <a class="article-thumb" href="{{ route('articles.show', $article->slug) }}" aria-hidden="true" tabindex="-1">
                                @if($article->cover_url)
                                    <img src="{{ $article->cover_thumb_url }}" alt="{{ $article->title }}" loading="lazy">
                                @else
                                    <span class="noimg tone-{{ $article->id % 5 }}"><em>{{ $article->category->name }}</em></span>
                                @endif
                            </a>
                            <div class="article-body">
                                <h3 class="article-title">
                                    @if($article->is_pinned)<span class="pin-chip">置顶</span>@endif
                                    <a href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
                                </h3>
                                <p class="article-excerpt">{{ $article->excerpt_text }}</p>
                                <div class="article-meta">
                                    <a class="cat" href="{{ route('categories.show', $article->category->slug) }}">{{ $article->category->name }}</a>
                                    <span>{{ $article->author }}</span>
                                    <span class="meta-dot"></span>
                                    <span>{{ $article->published_at?->format('Y-m-d') }}</span>
                                    <span class="meta-dot"></span>
                                    <span>{{ number_format($article->views) }} 次阅读</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="pagination-wrap">{{ $articles->links() }}</div>
        </div>

        @include('public.partials.sidebar')
    </div>
@endsection
