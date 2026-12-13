@extends('layouts.admin')

@section('title', '概览')
@section('crumb', '后台 / 概览')
@section('heading', '今日概览')

@section('content')
    <div class="stat-grid">
        @foreach($stats as $stat)
            <div class="stat">
                <span class="label">{{ $stat['label'] }}</span>
                <span class="value">{{ number_format($stat['value']) }}</span>
                <span class="hint">{{ $stat['hint'] }}</span>
            </div>
        @endforeach
    </div>

    <div class="split">
        <section class="panel">
            <div class="panel-head">
                <h2>最近更新的文章</h2>
                <a class="btn btn-sm" href="{{ route('admin.articles.index') }}">全部文章</a>
            </div>
            <table class="table">
                <thead>
                <tr>
                    <th>标题</th>
                    <th>栏目</th>
                    <th>状态</th>
                    <th>更新时间</th>
                </tr>
                </thead>
                <tbody>
                @forelse($recent as $article)
                    <tr>
                        <td class="title-cell">
                            <a href="{{ route('admin.articles.edit', $article) }}">{{ $article->title }}</a>
                        </td>
                        <td>{{ $article->category->name }}</td>
                        <td>
                            @if($article->status === 'published')
                                <span class="badge badge-live">已发布</span>
                            @else
                                <span class="badge badge-draft">草稿</span>
                            @endif
                        </td>
                        <td style="color:var(--muted)">{{ $article->updated_at->format('m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="empty">还没有文章。</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <div style="display:grid;gap:18px">
            <section class="panel">
                <div class="panel-head">
                    <h2>待审评论</h2>
                    <a class="btn btn-sm" href="{{ route('admin.comments.index') }}">去审核</a>
                </div>
                <div class="panel-body">
                    @forelse($pendingComments as $comment)
                        <div style="padding:8px 0;border-bottom:1px dashed var(--line)">
                            <div style="font-size:12.5px;color:var(--muted);display:flex;justify-content:space-between">
                                <span>{{ $comment->nickname }}</span>
                                <span>{{ $comment->created_at->diffForHumans() }}</span>
                            </div>
                            <div style="font-size:13.5px">{{ \Illuminate\Support\Str::limit($comment->content, 50) }}</div>
                            <div style="font-size:12px;color:var(--muted)">《{{ \Illuminate\Support\Str::limit($comment->article?->title, 24) }}》</div>
                        </div>
                    @empty
                        <p style="color:var(--muted);margin:0">没有待审核的评论，很干净。</p>
                    @endforelse
                </div>
            </section>

            <section class="panel">
                <div class="panel-head"><h2>阅读量前五</h2></div>
                <div class="panel-body">
                    <ol class="rank-list">
                        @foreach($topViewed as $item)
                            <li><a href="{{ route('admin.articles.edit', $item) }}">{{ $item->title }}</a></li>
                        @endforeach
                    </ol>
                </div>
            </section>
        </div>
    </div>
@endsection