@extends('layouts.admin')

@section('title', '角色权限')
@section('crumb', '后台 / 结构')
@section('heading', '角色权限')

@section('content')
    <section class="panel">
        <div class="panel-head">
            <h2>角色列表</h2>
            <span style="font-size:12.5px;color:var(--muted)">内置角色（admin / editor）不可删除，有账号占用时也不能删</span>
        </div>
        <table class="table">
            <thead>
            <tr>
                <th style="width:52px">ID</th>
                <th>角色名称</th>
                <th>标识</th>
                <th>说明</th>
                <th>账号数</th>
                <th style="width:120px">操作</th>
            </tr>
            </thead>
            <tbody>
            @foreach($roles as $role)
                <tr>
                    <td style="color:var(--muted)">{{ $role->id }}</td>
                    <td>{{ $role->name }}</td>
                    <td style="font-size:12.5px;color:var(--muted)">{{ $role->slug }}</td>
                    <td style="color:var(--ink-soft);font-size:13px">{{ $role->description ?: '—' }}</td>
                    <td>{{ $role->users_count }}</td>
                    <td>
                        @if(! in_array($role->slug, ['admin', 'editor'], true) && $role->users_count === 0)
                            <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                  onsubmit="return armConfirm(this.querySelector('button'))">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-danger" type="submit">删除</button>
                            </form>
                        @else
                            <span style="color:var(--muted);font-size:12.5px">受保护</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </section>

    <div class="split">
        <section class="panel">
            <div class="panel-head"><h2>权限说明</h2></div>
            <div class="panel-body" style="font-size:13.5px;line-height:2;color:var(--ink-soft)">
                <p><strong>超级管理员（admin）</strong>：文章、评论、栏目、账号、角色的全部操作，包括删除文章与账号。</p>
                <p><strong>栏目编辑（editor）</strong>：发布与编辑文章、审核评论；不能进入栏目/账号/角色管理，也不能删除文章。</p>
                <p style="margin:0;color:var(--muted);font-size:13px">权限判断集中在 EnsureRole 中间件与控制器动作里，不依赖前端隐藏按钮。</p>
            </div>
        </section>

        <section class="panel">
            <div class="panel-head"><h2>修改角色信息</h2></div>
            <div class="panel-body" style="display:grid;gap:16px">
                @foreach($roles as $role)
                    <form method="POST" action="{{ route('admin.roles.update', $role) }}" style="display:grid;gap:8px;padding-bottom:14px;border-bottom:1px dashed var(--line)">
                        @csrf
                        @method('PUT')
                        <div style="font-size:12px;color:var(--muted)">{{ $role->slug }}</div>
                        <input class="input" name="name" value="{{ $role->name }}" maxlength="50" required aria-label="角色名称">
                        <input class="input" name="description" value="{{ $role->description }}" maxlength="255" placeholder="角色说明" aria-label="角色说明">
                        <button class="btn btn-sm" type="submit">保存</button>
                    </form>
                @endforeach
            </div>
        </section>
    </div>

    <section class="panel">
        <div class="panel-head"><h2>新增角色</h2></div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.roles.store') }}">
                @csrf
                <div class="form-row">
                    <div class="field">
                        <label for="role-name">角色名称</label>
                        <input class="input" id="role-name" name="name" value="{{ old('name') }}" maxlength="50" required>
                    </div>
                    <div class="field">
                        <label for="role-slug">角色标识（英文）</label>
                        <input class="input" id="role-slug" name="slug" value="{{ old('slug') }}" maxlength="50" placeholder="reviewer" required>
                    </div>
                </div>
                <div class="field">
                    <label for="role-desc">说明</label>
                    <input class="input" id="role-desc" name="description" value="{{ old('description') }}" maxlength="255">
                </div>
                <button class="btn btn-primary" type="submit">创建角色</button>
                <p class="hint" style="margin-top:10px">注意：目前只有 admin 与 editor 两种标识拥有后台入口，新建角色主要用于预留分组。</p>
            </form>
        </div>
    </section>
@endsection