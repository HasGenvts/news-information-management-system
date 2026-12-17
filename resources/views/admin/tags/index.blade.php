@extends('layouts.admin')

@section('title', '标签管理')
@section('crumb', '后台 / 内容')
@section('heading', '标签管理')

@section('content')
    <div class="split">
        <section class="panel">
            <div class="panel-head">
                <h2>全部标签（{{ $tags->count() }}）</h2>
                <span class="hint">按文章数排序，未被使用的标签容易变成脏数据</span>
            </div>

            <table class="table">
                <thead>
                <tr>
                    <th style="width:48px">ID</th>
                    <th style="width:240px">标签名</th>
                    <th>Slug</th>
                    <th style="width:80px">文章数</th>
                    <th style="width:280px">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($tags as $tag)
                    <tr>
                        <td style="color:var(--muted)">{{ $tag->id }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.tags.update', $tag) }}" class="inline-form">
                                @csrf
                                @method('PUT')
                                <input class="input input-sm" style="width:132px" name="name" value="{{ $tag->name }}" maxlength="40" required>
                                <button class="btn btn-sm" type="submit">改名</button>
                            </form>
                        </td>
                        <td><code style="font-size:11.5px;word-break:break-all">{{ $tag->slug }}</code></td>
                        <td>
                            <a href="{{ route('tags.show', $tag->slug) }}" target="_blank" rel="noopener">{{ $tag->articles_count }}</a>
                        </td>
                        <td>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('admin.tags.merge', $tag) }}" class="inline-form">
                                    @csrf
                                    <select class="select select-sm" style="max-width:120px" name="target_id" required>
                                        <option value="">合并到…</option>
                                        @foreach($tags as $other)
                                            @continue($other->id === $tag->id)
                                            <option value="{{ $other->id }}">{{ $other->name }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-sm" type="submit">合并</button>
                                </form>
                                <form method="POST" action="{{ route('admin.tags.destroy', $tag) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认删除">删除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5"><x-empty title="还没有标签。" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <div style="display:grid;gap:18px;align-content:start">
            <section class="panel">
                <div class="panel-head"><h2>新建标签</h2></div>
                <div class="panel-body">
                    <form method="POST" action="{{ route('admin.tags.store') }}">
                        @csrf
                        <div class="field">
                            <label for="tag-name">标签名</label>
                            <input class="input" id="tag-name" name="name" maxlength="40" placeholder="例如：人工智能" required>
                        </div>
                        <button class="btn btn-primary" type="submit">创建</button>
                    </form>
                    <p class="hint" style="margin-top:12px">
                        未被任何文章使用的标签共 <strong>{{ $unusedCount }}</strong> 个，可以直接删掉保持干净。
                    </p>
                </div>
            </section>

            <section class="panel">
                <div class="panel-head"><h2>命名建议</h2></div>
                <div class="panel-body" style="font-size:13px;color:var(--muted);line-height:1.9">
                    <div>· 一个标签只表达一个主题，不要写成句子。</div>
                    <div>· 同义词用「合并」，不要同时保留“AI”和“人工智能”。</div>
                    <div>· 改名会同步更新 slug，旧链接会 404，前台文章页链接自动跟随。</div>
                </div>
            </section>
        </div>
    </div>
@endsection
