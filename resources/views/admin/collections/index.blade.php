@extends('layouts.admin')

@section('title', '专题合集')
@section('crumb', '后台 / 内容')
@section('heading', '专题合集')

@section('content')
    <div class="split">
        <section class="panel">
            <div class="panel-head">
                <h2>全部专题（{{ $collections->count() }}）</h2>
                <span class="hint">专题把同一主题的旧文章串成系列，前台有独立落地页</span>
            </div>

            <table class="table">
                <thead>
                <tr>
                    <th style="width:56px">ID</th>
                    <th>名称</th>
                    <th>Slug</th>
                    <th style="width:80px">文章数</th>
                    <th style="width:80px">状态</th>
                    <th style="width:210px">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($collections as $collection)
                    <tr>
                        <td style="color:var(--muted)">{{ $collection->id }}</td>
                        <td class="title-cell">
                            <a href="{{ route('collections.show', $collection->slug) }}" target="_blank" rel="noopener">{{ $collection->name }}</a>
                            @if($collection->description)
                                <div class="hint">{{ \Illuminate\Support\Str::limit($collection->description, 40) }}</div>
                            @endif
                        </td>
                        <td><code>{{ $collection->slug }}</code></td>
                        <td>{{ $collection->articles_count }}</td>
                        <td>
                            @if($collection->is_active)
                                <span class="badge badge-live">上架</span>
                            @else
                                <span class="badge badge-draft">下架</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <a class="btn btn-sm" href="{{ route('admin.collections.edit', $collection) }}">编辑</a>
                                <form method="POST" action="{{ route('admin.collections.destroy', $collection) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认删除">删除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6"><x-empty title="还没有专题，右边建一个试试。" /></td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        <section class="panel">
            <div class="panel-head">
                <h2>{{ $editing ? '编辑专题' : '新建专题' }}</h2>
                @if($editing)
                    <a class="btn btn-sm btn-ghost" href="{{ route('admin.collections.index') }}">改成新建</a>
                @endif
            </div>
            <div class="panel-body">
                <form method="POST"
                      action="{{ $editing ? route('admin.collections.update', $editing) : route('admin.collections.store') }}">
                    @csrf
                    @if($editing)
                        @method('PUT')
                    @endif

                    <div class="field">
                        <label for="collection-name">专题名称</label>
                        <input class="input" id="collection-name" name="name" maxlength="80" required
                               value="{{ old('name', $editing->name ?? '') }}" placeholder="例如：大模型入门系列">
                    </div>

                    <div class="field">
                        <label for="collection-desc">一句话介绍</label>
                        <textarea class="textarea" id="collection-desc" name="description" maxlength="300"
                                  style="min-height:64px">{{ old('description', $editing->description ?? '') }}</textarea>
                    </div>

                    <div class="field">
                        <label for="collection-sort">排序值（小的靠前）</label>
                        <input class="input" id="collection-sort" type="number" name="sort" min="0" max="9999"
                               value="{{ old('sort', $editing->sort ?? 0) }}">
                    </div>

                    <label class="switch-row" for="collection-active">
                        <input type="hidden" name="is_active" value="0">
                        <input type="checkbox" id="collection-active" name="is_active" value="1"
                               @checked(old('is_active', $editing->is_active ?? true))>
                        <span>
                            <strong>前台展示</strong>
                            <small>关掉后专题页 404，但文章本身不受影响</small>
                        </span>
                    </label>

                    <div class="field" style="margin-top:16px">
                        <label>收录文章（Ctrl / ⌘ 多选）</label>
                        <select class="select multi-select" name="article_ids[]" multiple size="12">
                            @foreach($articles as $article)
                                <option value="{{ $article->id }}"
                                    @selected(in_array($article->id, old('article_ids', $editing?->articles->pluck('id')->all() ?? [])))>
                                    #{{ $article->id }} {{ $article->title }}
                                </option>
                            @endforeach
                        </select>
                        <p class="hint">只列出已发布文章，最多 200 篇候选。</p>
                    </div>

                    <button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '创建专题' }}</button>
                </form>
            </div>
        </section>
    </div>
@endsection
