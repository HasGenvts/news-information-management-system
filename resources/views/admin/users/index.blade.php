@extends('layouts.admin')

@section('title', '账号管理')
@section('crumb', '后台 / 结构')
@section('heading', '账号管理')

@section('content')
    <section class="panel">
        <div class="toolbar">
            <form method="GET" action="{{ route('admin.users.index') }}">
                <input class="input" type="search" name="q" value="{{ $keyword }}" placeholder="按昵称或邮箱搜索">
                <button class="btn btn-sm" type="submit">搜索</button>
            </form>
        </div>

        <table class="table">
            <thead>
            <tr>
                <th style="width:52px">ID</th>
                <th>昵称</th>
                <th>邮箱</th>
                <th>角色</th>
                <th>状态</th>
                <th>创建时间</th>
                <th style="width:230px">操作</th>
            </tr>
            </thead>
            <tbody>
            @foreach($users as $user)
                <tr>
                    <td style="color:var(--muted)">{{ $user->id }}</td>
                    <td>{{ $user->name }} @if($user->is(auth()->user()))<span class="badge badge-draft">当前账号</span>@endif</td>
                    <td style="color:var(--muted)">{{ $user->email }}</td>
                    <td><span class="role-pill {{ $user->isEditor() ? 'editor' : '' }}">{{ $user->role?->name }}</span></td>
                    <td>
                        @if($user->is_active)
                            <span class="badge badge-live">启用</span>
                        @else
                            <span class="badge badge-off">停用</span>
                        @endif
                    </td>
                    <td style="color:var(--muted)">{{ $user->created_at->format('Y-m-d') }}</td>
                    <td>
                        <div class="row-actions">
                            <button class="btn btn-sm" type="button"
                                    onclick="document.getElementById('user-{{ $user->id }}').toggleAttribute('hidden')">编辑</button>
                            @unless($user->is(auth()->user()))
                                <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit">删除</button>
                                </form>
                            @endunless
                        </div>

                        <form id="user-{{ $user->id }}" hidden method="POST" action="{{ route('admin.users.update', $user) }}"
                              style="margin-top:10px;display:grid;gap:8px;padding:12px;background:#fafbfc;border:1px solid var(--line);border-radius:10px">
                            @csrf
                            @method('PUT')
                            <input class="input" name="name" value="{{ $user->name }}" maxlength="50" required aria-label="昵称">
                            <input class="input" type="email" name="email" value="{{ $user->email }}" maxlength="120" required aria-label="邮箱">
                            <select class="select" name="role_id" aria-label="角色">
                                @foreach($roles as $role)
                                    <option value="{{ $role->id }}" @selected($user->role_id === $role->id)>{{ $role->name }}</option>
                                @endforeach
                            </select>
                            <input class="input" type="password" name="password" placeholder="留空表示不修改密码" autocomplete="new-password" aria-label="新密码">
                            <label class="inline-check"><input type="checkbox" name="is_active" value="1" @checked($user->is_active)> 账号启用</label>
                            <button class="btn btn-primary btn-sm" type="submit">保存</button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

        <div class="panel-body">{{ $users->links() }}</div>
    </section>

    <section class="panel">
        <div class="panel-head"><h2>新建账号</h2></div>
        <div class="panel-body">
            <form method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="form-row">
                    <div class="field">
                        <label for="new-name">昵称</label>
                        <input class="input" id="new-name" name="name" value="{{ old('name') }}" maxlength="50" required>
                    </div>
                    <div class="field">
                        <label for="new-email">邮箱（登录账号）</label>
                        <input class="input" id="new-email" type="email" name="email" value="{{ old('email') }}" maxlength="120" required>
                    </div>
                </div>
                <div class="form-row">
                    <div class="field">
                        <label for="new-password">初始密码（至少 8 位）</label>
                        <input class="input" id="new-password" type="password" name="password" minlength="8" required autocomplete="new-password">
                    </div>
                    <div class="field">
                        <label for="new-role">角色</label>
                        <select class="select" id="new-role" name="role_id" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" @selected((string) old('role_id') === (string) $role->id)>{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <label class="inline-check" style="margin-bottom:14px">
                    <input type="checkbox" name="is_active" value="1" checked> 立即启用
                </label>
                <button class="btn btn-primary" type="submit">创建账号</button>
            </form>
        </div>
    </section>
@endsection