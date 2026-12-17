@extends('layouts.public')

@section('title', $category?->name ?? ($keyword !== '' ? '搜索：'.$keyword : '首页').' · 新闻信息管理系统')

@push('head')
    @if($articles->hasMorePages())
        <link rel="prefetch" href="{{ $articles->nextPageUrl() }}">
    @endif
@endpush

@section('content')
    @if($keyword !== '')
        <div class="search-banner">
            <span>搜索 <strong>「{{ $keyword }}」</strong></span>
            <span>共 {{ $articles->total() }} 篇</span>
            <a href="{{ route('home') }}" class="chip">清除搜索</a>
        </div>
    @elseif($category)
        <div class="section-head">
            <h2>{{ $category->name }}</h2>
            <span class="more">{{ $category->description }} · 共 {{ $articles->total() }} 篇</span>
        </div>
    @endif

    @if($featured)
        <article class="hero">
            <div class="hero-cover" @if($featured->cover_url) style="background-image:url('{{ $featured->cover_url }}')" @endif></div>
            <div class="hero-body">
                <span class="hero-kicker">
                    <span class="dot"></span>头条 · {{ $featured->category->name }}
                    @if($featured->is_pinned)<span class="pin-chip">置顶</span>@endif
                </span>
                <h1><a href="{{ route('articles.show', $featured->slug) }}" style="color:inherit">{{ $featured->title }}</a></h1>
                <p>{{ $featured->excerpt_text }}</p>
                <div class="hero-meta">
                    <span>{{ $featured->author }}</span>
                    <span>{{ $featured->published_at?->format('Y-m-d H:i') }}</span>
                    <span>{{ number_format($featured->views) }} 次阅读</span>
                </div>
                <a class="hero-link" href="{{ route('articles.show', $featured->slug) }}">阅读全文 →</a>
            </div>
        </article>
    @endif

    @if(($isHome ?? false) && $collections->isNotEmpty())
        <section class="collection-strip">
            <div class="section-head" style="margin-bottom:10px">
                <h2>专题合集</h2>
                <span class="more">按主题连续阅读</span>
            </div>
            <div class="collection-row">
                @foreach($collections as $item)
                    <a class="collection-card" href="{{ route('collections.show', $item->slug) }}">
                        <strong>{{ $item->name }}</strong>
                        <span>{{ \Illuminate\Support\Str::limit($item->description ?: '进入专题查看完整系列', 46) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <div class="layout">
        <div>
            <div class="section-head">
                <h2>{{ $keyword !== '' ? '搜索结果' : ($category ? '全部文章' : '最新文章') }}</h2>
                <span class="more">第 {{ $articles->currentPage() }} / {{ max(1, $articles->lastPage()) }} 页</span>
            </div>

            @if($gridArticles->isEmpty() && ! $featured)
                <div class="card empty-search">
                    @if($keyword !== '')
                        <h3>没有找到「{{ $keyword }}」相关的文章</h3>
                        <p>换个关键词，或者从热门标签里挑一个看看。</p>
                        @if($tags->isNotEmpty())
                            <div class="tag-cloud" style="margin-bottom:14px">
                                @foreach($tags->take(8) as $tag)
                                    <a href="{{ route('tags.show', $tag->slug) }}">#{{ $tag->name }}</a>
                                @endforeach
                            </div>
                        @endif
                        <a class="btn btn-sm" href="{{ route('home') }}">回到首页</a>
                    @else
                        <h3>这个栏目还没有文章</h3>
                        <p>编辑还在写，先去别处逛逛。</p>
                        <a class="btn btn-sm" href="{{ route('home') }}">回到首页</a>
                    @endif
                </div>
            @else
                <div class="article-list">
                    @foreach($gridArticles as $article)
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
                                    <a href="{{ route('articles.show', $article->slug) }}">{!! \App\Support\Highlighter::mark($article->title, $keyword ?? '') !!}</a>
                                </h3>
                                <p class="article-excerpt">{!! \App\Support\Highlighter::mark($article->excerpt_text, $keyword ?? '') !!}</p>
                                <div class="article-meta">
                                    <a class="cat" href="{{ route('categories.show', $article->category->slug) }}">{{ $article->category->name }}</a>
                                    <span>{{ $article->author }}</span>
                                    <span class="meta-dot"></span>
                                    <span>{{ $article->published_at?->format('Y-m-d') }}</span>
                                    <span class="meta-dot"></span>
                                    <span>{{ $article->approved_comments_count }} 条评论</span>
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
