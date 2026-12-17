@extends('layouts.admin')

@section('title', '回收站')
@section('crumb', '后台 / 运营')
@section('heading', '回收站')

@section('content')
    <section class="panel">
        <div class="toolbar">
            <div style="display:flex;gap:6px">
                <a class="btn btn-sm {{ $type !== 'comments' ? 'btn-primary' : '' }}"
                   href="{{ route('admin.trash.index', ['type' => 'articles']) }}">
                    文章 <span class="badge badge-pending">{{ $articleTrashCount }}</span>
                </a>
                <a class="btn btn-sm {{ $type === 'comments' ? 'btn-primary' : '' }}"
                   href="{{ route('admin.trash.index', ['type' => 'comments']) }}">
                    评论 <span class="badge badge-pending">{{ $commentTrashCount }}</span>
                </a>
            </div>
            <span style="margin-left:auto;font-size:12.5px;color:var(--muted)">删除只是打标记，恢复后原位回到列表；彻底删除不可撤销</span>
        </div>

        @if($type !== 'comments')
            <table class="table">
                <thead>
                <tr>
                    <th style="width:56px">ID</th>
                    <th>标题</th>
                    <th>栏目</th>
                    <th>作者</th>
                    <th style="width:150px">删除时间</th>
                    <th style="width:220px">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($articles as $article)
                    <tr>
                        <td style="color:var(--muted)">{{ $article->id }}</td>
                        <td class="title-cell">{{ $article->title }}</td>
                        <td>{{ $article->category?->name ?? '—' }}</td>
                        <td>{{ $article->author }}</td>
                        <td style="color:var(--muted)">{{ $article->deleted_at?->format('Y-m-d H:i') }}</td>
                        <td>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('admin.trash.articles.restore', $article->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary" type="submit">恢复</button>
                                </form>
                                <form method="POST" action="{{ route('admin.trash.articles.force', $article->id) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit" data-arm-label="彻底删除">彻底删除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty title="回收站里没有文章。" /></td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="panel-body">{{ $articles->links() }}</div>
        @else
            <table class="table">
                <thead>
                <tr>
                    <th style="width:56px">ID</th>
                    <th style="width:130px">昵称</th>
                    <th>内容</th>
                    <th style="width:200px">所属文章</th>
                    <th style="width:150px">删除时间</th>
                    <th style="width:220px">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($comments as $comment)
                    <tr>
                        <td style="color:var(--muted)">{{ $comment->id }}</td>
                        <td>{{ $comment->nickname }}</td>
                        <td class="wrap" style="max-width:380px">{{ \Illuminate\Support\Str::limit($comment->content, 80) }}</td>
                        <td>{{ \Illuminate\Support\Str::limit($comment->article?->title, 22) ?? '—' }}</td>
                        <td style="color:var(--muted)">{{ $comment->deleted_at?->format('Y-m-d H:i') }}</td>
                        <td>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('admin.trash.comments.restore', $comment->id) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-primary" type="submit">恢复</button>
                                </form>
                                <form method="POST" action="{{ route('admin.trash.comments.force', $comment->id) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit" data-arm-label="彻底删除">彻底删除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty title="回收站里没有评论。" /></td></tr>
                @endforelse
                </tbody>
            </table>
            <div class="panel-body">{{ $comments->links() }}</div>
        @endif
    </section>
@endsection
