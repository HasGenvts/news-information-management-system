@extends('layouts.public')

@section('title', $category?->name ?? ($keyword !== '' ? '搜索：'.$keyword : '首页').' · 新闻信息管理系统')

@section('content')
    @if($keyword !== '')
        <div class="alert alert-info">
            搜索「{{ $keyword }}」共找到 {{ $articles->total() }} 篇文章。
            <a href="{{ route('home') }}" style="margin-left:8px;text-decoration:underline">清除搜索</a>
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

    <div class="layout">
        <div>
            <div class="section-head">
                <h2>{{ $keyword !== '' ? '搜索结果' : ($category ? $category->name.' · 全部文章' : '最新文章') }}</h2>
                <span class="more">第 {{ $articles->currentPage() }} / {{ max(1, $articles->lastPage()) }} 页</span>
            </div>

            @if($gridArticles->isEmpty() && ! $featured)
                <div class="card empty">
                    没有找到匹配的文章。
                    @if($keyword !== '')
                        <div style="margin-top:8px"><a class="btn btn-sm" href="{{ route('home') }}">回到首页</a></div>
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
                                    <span class="noimg">NO IMAGE</span>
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
                                    <span>{{ $article->approved_comments_count }} 条评论</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif

            <div class="pagination-wrap">{{ $articles->links() }}</div>
        </div>

        <aside class="sidebar">
            <section class="side-card">
                <h3>热门文章 <span>按阅读量</span></h3>
                <ol class="rank-list">
                    @foreach($popular as $item)
                        <li><a href="{{ route('articles.show', $item->slug) }}">{{ $item->title }}</a></li>
                    @endforeach
                </ol>
            </section>

            <section class="side-card">
                <h3>最新评论 <span>已审核</span></h3>
                <ul class="comment-mini">
                    @forelse($latestComments as $comment)
                        <li>
                            <div class="who">
                                <span>{{ $comment->nickname }}</span>
                                <span>{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <a href="{{ route('articles.show', $comment->article->slug) }}">{{ \Illuminate\Support\Str::limit($comment->content, 42) }}</a>
                        </li>
                    @empty
                        <li style="color:#667085">还没有通过审核的评论。</li>
                    @endforelse
                </ul>
            </section>

            <section class="side-card">
                <h3>标签云</h3>
                <div class="tag-cloud">
                    @foreach($tags as $tag)
                        <a href="{{ route('search', ['q' => $tag->name]) }}">#{{ $tag->name }}</a>
                    @endforeach
                </div>
            </section>
        </aside>
    </div>
@endsection