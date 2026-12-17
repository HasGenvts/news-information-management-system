@extends('layouts.admin')

@section('title', '文章管理')
@section('crumb', '后台 / 内容')
@section('heading', '文章管理')

@section('content')
    <section class="panel">
        <div class="toolbar">
            <form method="GET" action="{{ route('admin.articles.index') }}">
                <input class="input" type="search" name="q" value="{{ $keyword }}" placeholder="按标题搜索">
                <select class="select" name="status">
                    <option value="">全部状态</option>
                    <option value="published" @selected($status === 'published')>已发布</option>
                    <option value="draft" @selected($status === 'draft')>草稿</option>
                </select>
                <select class="select" name="category">
                    <option value="">全部栏目</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm" type="submit">筛选</button>
                @if($keyword !== '' || $status || $categoryId)
                    <a class="btn btn-sm btn-ghost" href="{{ route('admin.articles.index') }}">重置</a>
                @endif
            </form>

            <div style="margin-left:auto">
                <a class="btn btn-primary btn-sm" href="{{ route('admin.articles.create') }}">+ 发布新文章</a>
            </div>
        </div>

        <table class="table">
            <thead>
            <tr>
                <th style="width:56px">ID</th>
                <th>标题</th>
                <th>栏目</th>
                <th>作者</th>
                <th>状态</th>
                <th style="width:84px">置顶</th>
                <th>阅读</th>
                <th>发布时间</th>
                <th style="width:150px">操作</th>
            </tr>
            </thead>
            <tbody>
            @forelse($articles as $article)
                <tr>
                    <td style="color:var(--muted)">{{ $article->id }}</td>
                    <td class="title-cell">
                        @if($article->is_pinned)<span class="pin-chip">置顶</span>@endif
                        <a href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener">{{ $article->title }}</a>
                    </td>
                    <td>{{ $article->category->name }}</td>
                    <td>{{ $article->author }}</td>
                    <td>
                        @if($article->status === 'published')
                            <span class="badge badge-live">已发布</span>
                        @else
                            <span class="badge badge-draft">草稿</span>
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('admin.articles.pin', $article) }}">
                            @csrf
                            @method('PATCH')
                            <button class="pin-toggle {{ $article->is_pinned ? 'on' : '' }}" type="submit"
                                    title="{{ $article->is_pinned ? '点击取消置顶' : '点击置顶到首页' }}">
                                {{ $article->is_pinned ? '已置顶' : '置顶' }}
                            </button>
                        </form>
                    </td>
                    <td style="color:var(--muted)">{{ number_format($article->views) }}</td>
                    <td style="color:var(--muted)">{{ $article->published_at?->format('Y-m-d H:i') ?? '—' }}</td>
                    <td>
                        <div class="row-actions">
                            <a class="btn btn-sm" href="{{ route('admin.articles.edit', $article) }}">编辑</a>
                            @if(auth()->user()->isAdmin())
                                <form method="POST" action="{{ route('admin.articles.destroy', $article) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="empty">没有符合条件的文章。</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="panel-body">{{ $articles->links() }}</div>
    </section>
@endsection