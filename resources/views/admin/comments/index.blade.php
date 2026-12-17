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
                <a class="btn btn-sm {{ $status === 'flagged' ? 'btn-primary' : '' }}" href="{{ route('admin.comments.index', ['status' => 'flagged']) }}">
                    命中敏感词 @if($flaggedCount > 0)<span class="badge badge-flag">{{ $flaggedCount }}</span>@endif
                </a>
                <a class="btn btn-sm {{ $status === 'approved' ? 'btn-primary' : '' }}" href="{{ route('admin.comments.index', ['status' => 'approved']) }}">已通过</a>
                <a class="btn btn-sm {{ $status === 'all' ? 'btn-primary' : '' }}" href="{{ route('admin.comments.index', ['status' => 'all']) }}">全部</a>
            </div>
            <form method="GET" action="{{ route('admin.comments.index') }}" style="margin-left:auto">
                <input type="hidden" name="status" value="{{ $status }}">
                <input class="input" type="search" name="q" value="{{ $keyword }}" placeholder="按内容搜索">
                <button class="btn btn-sm" type="submit">搜索</button>
            </form>
        </div>

        <table class="table">
            <thead>
            <tr>
                <th style="width:52px">ID</th>
                <th style="width:130px">昵称</th>
                <th>评论内容</th>
                <th style="width:180px">所属文章</th>
                <th style="width:120px">时间</th>
                <th style="width:260px">操作</th>
            </tr>
            </thead>
            <tbody>
            @forelse($comments as $comment)
                <tr>
                    <td style="color:var(--muted)">{{ $comment->id }}</td>
                    <td>
                        {{ $comment->nickname }}
                        <div style="margin-top:2px">
                            @unless($comment->is_approved)
                                <span class="badge badge-pending">待审</span>
                            @endunless
                            @if($comment->is_flagged)
                                <span class="badge badge-flag">敏感</span>
                            @endif
                            @if($comment->is_staff)
                                <span class="badge badge-draft">管理员</span>
                            @endif
                        </div>
                    </td>
                    <td class="wrap" style="max-width:400px">
                        @if($comment->parent_id)
                            <div class="hint">回复 #{{ $comment->parent_id }}：{{ \Illuminate\Support\Str::limit($comment->parent?->content, 30) }}</div>
                        @endif
                        {{ $comment->content }}
                    </td>
                    <td>
                        @if($comment->article)
                            <a href="{{ route('articles.show', $comment->article->slug) }}" target="_blank" rel="noopener">
                                {{ \Illuminate\Support\Str::limit($comment->article->title, 20) }}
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
                            <button class="btn btn-sm btn-ghost" type="button"
                                    onclick="document.getElementById('reply-{{ $comment->id }}').hidden = !document.getElementById('reply-{{ $comment->id }}').hidden">
                                回复
                            </button>
                            <form method="POST" action="{{ route('admin.comments.destroy', $comment) }}"
                                  onsubmit="return armConfirm(this.querySelector('button'))">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit" data-arm-label="移入回收站">删除</button>
                            </form>
                        </div>

                        <form method="POST" action="{{ route('admin.comments.reply', $comment) }}"
                              id="reply-{{ $comment->id }}" hidden style="margin-top:8px">
                            @csrf
                            <textarea class="textarea" name="content" maxlength="1000" required
                                      style="min-height:60px" placeholder="以管理员身份回复 {{ $comment->nickname }}，发布后邮件通知"></textarea>
                            <button class="btn btn-sm btn-primary" type="submit" style="margin-top:6px">发送回复</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6"><x-empty title="这个分类下没有评论。" /></td></tr>
            @endforelse
            </tbody>
        </table>

        <div class="panel-body">{{ $comments->links() }}</div>
    </section>
@endsection
