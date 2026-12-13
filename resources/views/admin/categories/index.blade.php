@extends('layouts.admin')

@section('title', '栏目管理')
@section('crumb', '后台 / 结构')
@section('heading', '栏目管理')

@section('content')
    <div class="split">
        <section class="panel">
            <div class="panel-head">
                <h2>全部栏目</h2>
                <span style="font-size:12.5px;color:var(--muted)">还有文章的栏目不能删除</span>
            </div>
            <table class="table">
                <thead>
                <tr>
                    <th style="width:52px">ID</th>
                    <th>栏目名称</th>
                    <th>标识</th>
                    <th>文章数</th>
                    <th>排序</th>
                    <th style="width:150px">操作</th>
                </tr>
                </thead>
                <tbody>
                @foreach($categories as $category)
                    <tr>
                        <td style="color:var(--muted)">{{ $category->id }}</td>
                        <td><a href="{{ route('categories.show', $category->slug) }}" target="_blank" rel="noopener">{{ $category->name }}</a></td>
                        <td style="color:var(--muted);font-size:12.5px">{{ $category->slug }}</td>
                        <td>{{ $category->articles_count }}</td>
                        <td>{{ $category->sort }}</td>
                        <td>
                            <div class="row-actions">
                                <form method="POST" action="{{ route('admin.categories.destroy', $category) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit" @disabled($category->articles_count > 0)>删除</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>新增栏目</h2></div>
            <div class="panel-body">
                <form method="POST" action="{{ route('admin.categories.store') }}">
                    @csrf
                    <div class="field">
                        <label for="name">栏目名称</label>
                        <input class="input" id="name" name="name" value="{{ old('name') }}" maxlength="50" required>
                    </div>
                    <div class="field">
                        <label for="description">栏目简介</label>
                        <input class="input" id="description" name="description" value="{{ old('description') }}" maxlength="255">
                    </div>
                    <div class="field">
                        <label for="sort">排序（越小越靠前）</label>
                        <input class="input" id="sort" type="number" name="sort" value="{{ old('sort', 0) }}" min="0" max="999">
                    </div>
                    <button class="btn btn-primary" type="submit">创建栏目</button>
                </form>
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head"><h2>重命名 / 调整排序</h2></div>
        <div class="panel-body" style="display:grid;gap:14px">
            @foreach($categories as $category)
                <form method="POST" action="{{ route('admin.categories.update', $category) }}"
                      style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;padding-bottom:12px;border-bottom:1px dashed var(--line)">
                    @csrf
                    @method('PUT')
                    <div style="min-width:160px">
                        <label style="font-size:12px;color:var(--muted)">名称</label>
                        <input class="input" name="name" value="{{ $category->name }}" maxlength="50" required>
                    </div>
                    <div style="flex:1;min-width:200px">
                        <label style="font-size:12px;color:var(--muted)">简介</label>
                        <input class="input" name="description" value="{{ $category->description }}" maxlength="255">
                    </div>
                    <div style="width:90px">
                        <label style="font-size:12px;color:var(--muted)">排序</label>
                        <input class="input" type="number" name="sort" value="{{ $category->sort }}" min="0" max="999">
                    </div>
                    <button class="btn btn-sm" type="submit">保存</button>
                </form>
            @endforeach
        </div>
    </section>
@endsection