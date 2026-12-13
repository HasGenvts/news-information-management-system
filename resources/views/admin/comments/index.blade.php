@extends('layouts.admin')

@section('title', '评论审核')
@section('crumb', '后台 / 内容')
@section('heading', '评论审核')

@section('content')
    <section class="panel">
        <div class="toolbar">
            <div style="display:flex;gap:6px">
                <a class="btn btn-sm {{ $status === 'pending' ? 'btn-primary' : '' }}" href="{{ route('admin.comments.index', ['status' => 'pending']) }}">
                    待审核 @if($pendingCount > 0)<span class="badge badge-pending">{{ $pendingCount }}</span>@endif
                </a>
                <a class="btn btn-sm {{ $status === 'approved' ? 'btn-primary' : '' }}" href="{{ route('admin.comments.index', ['status' => 'approved']) }}">已通过</a>
                <a class="btn btn-sm {{ $status === 'all' ? 'btn-primary' : '' }}" href="{{ route('admin.comments.index', ['status' => 'all']) }}">全部</a>
            </div>
            <span style="margin-left:auto;font-size:12.5px;color:var(--muted)">评论默认不公开，审核通过后才出现在文章页</span>
        </div>

        <table class="table">
            <thead>
            <tr>
                <th style="width:52px">ID</th>
                <th style="width:120px">昵称</th>
                <th>评论内容</th>
                <th style="width:200px">所属文章</th>
                <th style="width:130px">时间</th>
                <th style="width:150px">操作</th>
            </tr>
            </thead>
            <tbody>
            @forelse($comments as $comment)
                <tr>
                    <td style="color:var(--muted)">{{ $comment->id }}</td>
                    <td>
                        {{ $comment->nickname }}
                        @unless($comment->is_approved)
                            <div><span class="badge badge-pending">待审</span></div>
                        @endunless
                    </td>
                    <td class="wrap" style="max-width:420px">{{ $comment->content }}</td>
                    <td>
                        @if($comment->article)
                            <a href="{{ route('articles.show', $comment->article->slug) }}" target="_blank" rel="noopener">
                                {{ \Illuminate\Support\Str::limit($comment->article->title, 22) }}
                            </a>
                        @else
                            <span style="color:var(--muted)">文章已删除</span>
                        @endif
                    </td>
                    <td style="color:var(--muted)">{{ $comment->created_at->format('Y-m-d H:i') }}</td>
                    <td>
                        <div class="row-actions">
                            @unless($comment->is_approved)
                                <form method="POST" action="{{ route('admin.comments.approve', $comment) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm btn-primary" type="submit">通过</button>
                                </form>
                            @endunless
                            <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}"
                                  onsubmit="return armConfirm(this.querySelector('button'))">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">删除</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="empty">这个分类下没有评论。</td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="panel-body">{{ $comments->links() }}</div>
    </section>
@endsection