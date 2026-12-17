@extends('layouts.admin')

@section('title', '概览')
@section('crumb', '后台 / 概览')
@section('heading', '今日概览')

@section('content')
    <div class="stat-grid">
        @foreach($stats as $stat)
            <div class="stat">
                <span class="label">{{ $stat['label'] }}</span>
                <span class="value">{{ is_numeric($stat['value']) ? number_format($stat['value']) : $stat['value'] }}</span>
                <span class="hint">{{ $stat['hint'] }}</span>
            </div>
        @endforeach
    </div>

    <section class="panel">
        <div class="panel-head">
            <h2>近 14 天阅读趋势</h2>
            <span class="hint">
                峰值 {{ number_format($trendMax) }} 次 · 今日 {{ number_format(end($trend)) }} 次
            </span>
        </div>
        <div class="panel-body">
            @php
                $series = array_values($trend);
                $days = array_keys($trend);
                $w = 720;
                $h = 160;
                $pad = 24;
                $step = count($series) > 1 ? ($w - $pad * 2) / (count($series) - 1) : 0;
            @endphp
            <svg class="trend-chart" viewBox="0 0 {{ $w }} {{ $h + 26 }}" preserveAspectRatio="none" role="img" aria-label="近 14 天阅读趋势">
                <line x1="{{ $pad }}" y1="{{ $h }}" x2="{{ $w - $pad }}" y2="{{ $h }}" class="axis"></line>
                <polyline
                    fill="none"
                    class="trend-line"
                    points="@foreach($series as $i => $v){{ round($pad + $i * $step, 1) }},{{ round($h - ($v / max(1, $trendMax)) * ($h - 20), 1) }} @endforeach"
                ></polyline>
                @foreach($series as $i => $v)
                    <circle cx="{{ round($pad + $i * $step, 1) }}" cy="{{ round($h - ($v / max(1, $trendMax)) * ($h - 20), 1) }}"
                            r="3" class="trend-dot"><title>{{ $days[$i] }}：{{ $v }} 次</title></circle>
                @endforeach
                @foreach([0, (int) floor(count($series) / 2), count($series) - 1] as $i)
                    <text x="{{ round($pad + $i * $step, 1) }}" y="{{ $h + 18 }}" class="trend-label" text-anchor="middle">
                        {{ \Illuminate\Support\Str::substr($days[$i], 5) }}
                    </text>
                @endforeach
            </svg>
            <p class="hint" style="margin:6px 0 0">统计口径：同一浏览器 24 小时内只计一次，避免刷新刷量。</p>
        </div>
    </section>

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
                            @if($article->isScheduled())
                                <span class="badge badge-scheduled">定时</span>
                            @elseif($article->status === 'published')
                                <span class="badge badge-live">已发布</span>
                            @else
                                <span class="badge badge-draft">草稿</span>
                            @endif
                        </td>
                        <td style="color:var(--muted)">{{ $article->updated_at->format('m-d H:i') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><x-empty title="还没有文章。" /></td></tr>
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
                                <span>{{ $comment->nickname }} @if($comment->is_flagged)<span class="badge badge-flag">敏感</span>@endif</span>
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

            <section class="panel">
                <div class="panel-head"><h2>运营状态</h2></div>
                <div class="panel-body" style="font-size:13px;line-height:2;color:var(--muted)">
                    <div>专题合集：{{ $collections->count() }} 个（{{ $collections->sum('articles_count') }} 篇文章已归类）</div>
                    <div>栏目：{{ $categories->count() }} 个</div>
                    <div>
                        回收站：{{ $trashCount }} 项
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.trash.index') }}" style="margin-left:6px">去看看</a>
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
