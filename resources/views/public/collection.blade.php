@extends('layouts.public')

@section('title', $collection->name.' · 专题 · 新闻信息管理系统')
@section('description', $collection->description ?: $collection->name)

@section('content')
    <header class="collection-hero" @if($collection->cover_url) style="background-image:linear-gradient(120deg,rgba(12,26,55,.86),rgba(12,26,55,.5)),url('{{ $collection->cover_url }}')" @endif>
        <span class="kicker">专题合集</span>
        <h1>{{ $collection->name }}</h1>
        <p>{{ $collection->description }}</p>
        <span class="more">共 {{ $articles->total() }} 篇文章</span>
    </header>

    @if($articles->isEmpty())
        <div class="card empty">这个专题还没有公开文章。</div>
    @else
        <div class="article-list">
            @foreach($articles as $index => $article)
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
                            <span class="order-no">{{ $articles->firstItem() + $index }}</span>
                            <a href="{{ route('articles.show', $article->slug) }}">{{ $article->title }}</a>
                        </h3>
                        <p class="article-excerpt">{{ $article->excerpt_text }}</p>
                        <div class="article-meta">
                            <a class="cat" href="{{ route('categories.show', $article->category->slug) }}">{{ $article->category->name }}</a>
                            <span>{{ $article->author }}</span>
                            <span class="meta-dot"></span>
                            <span>{{ $article->published_at?->format('Y-m-d') }}</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <div class="pagination-wrap">{{ $articles->links() }}</div>
@endsection
