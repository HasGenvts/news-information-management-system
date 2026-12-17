@extends('layouts.admin')

@section('title', '敏感词')
@section('crumb', '后台 / 运营')
@section('heading', '敏感词与审核')

@section('content')
    <div class="split">
        <section class="panel">
            <div class="panel-head">
                <h2>词表（{{ $words->count() }}）</h2>
                <span class="hint">命中即标记，进入人工审核队列，不会直接丢弃</span>
            </div>

            <table class="table">
                <thead>
                <tr>
                    <th style="width:56px">ID</th>
                    <th>敏感词</th>
                    <th style="width:90px">命中次数</th>
                    <th style="width:90px">状态</th>
                    <th style="width:230px">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($words as $word)
                    <tr>
                        <td style="color:var(--muted)">{{ $word->id }}</td>
                        <td>{{ $word->word }}</td>
                        <td>{{ $word->hits }}</td>
                        <td>
                            @if($word->is_active)
                                <span class="badge badge-live">启用</span>
                            @else
                                <span class="badge badge-draft">停用</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('admin.banned.toggle', $word) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="btn btn-sm" type="submit">{{ $word->is_active ? '停用' : '启用' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.banned.destroy', $word) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认删除">删除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty title="还没有敏感词，先加几个试试（例如“广告”）。" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <div style="display:grid;gap:18px;align-content:start">
            <section class="panel">
                <div class="panel-head"><h2>添加敏感词</h2></div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('admin.banned.store') }}">
                        @csrf
                        <div class="field">
                            <label for="word">词或短语</label>
                            <input class="input" id="word" name="word" maxlength="60" placeholder="例如：加微信" required>
                        </div>
                        <button class="btn btn-primary" type="submit">加入词表</button>
                    </form>
                    <p class="hint" style="margin-top:12px">
                        命中后评论会带上“敏感”标记，在评论审核页的「命中敏感词」分类里集中处理。
                    </p>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head"><h2>审核队列</h2></div>
                <div class="panel-body">
                    <a class="btn btn-sm btn-primary" href="{{ route('admin.comments.index', ['status' => 'flagged']) }}">
                        查看命中敏感词的评论
                    </a>
                    <a class="btn btn-sm" style="margin-left:8px" href="{{ route('admin.comments.index', ['status' => 'pending']) }}">
                        待审核队列
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
