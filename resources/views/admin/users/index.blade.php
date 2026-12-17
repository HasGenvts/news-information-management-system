@extends('layouts.admin')

@section('title', '账号管理')
@section('crumb', '后台 / 结构')
@section('heading', '账号管理')

@php
    $sortLink = function (string $column, string $label) use ($sort, $direction, $keyword, $roleSlug, $status) {
        $next = ($sort === $column && $direction === 'asc') ? 'desc' : 'asc';
        $url = route('admin.users.index', array_filter([
            'q' => $keyword, 'role' => $roleSlug, 'status' => $status, 'sort' => $column, 'dir' => $next,
        ]));
        $arrow = $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '';
        return '<a class="th-sort" href="'.$url.'">'.e($label).' <span>'.$arrow.'</span></a>';
    };
@endphp

@section('content')
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>账号列表</h2>
                <p class="panel-sub">停用或强制下线会立即踢出对方，不用等会话过期。</p>
            </div>
            <button class="btn btn-primary" type="button" data-dialog-open="user-create">
                + 新建账号
            </button>
        </div>

        <div class="filter-bar">
            <form class="filter-search" method="GET" action="{{ route('admin.users.index') }}">
                <input class="input" type="search" name="q" value="{{ $keyword }}" placeholder="按昵称或邮箱搜索">
                @if($roleSlug)<input type="hidden" name="role" value="{{ $roleSlug }}">@endif
                @if($status)<input type="hidden" name="status" value="{{ $status }}">@endif
                <button class="btn btn-sm" type="submit">搜索</button>
            </form>

            <div class="chips">
                <a class="chip {{ $status === '' && $roleSlug === '' ? 'is-on' : '' }}"
                   href="{{ route('admin.users.index', array_filter(['q' => $keyword])) }}">全部 {{ $counts['all'] }}</a>
                <a class="chip {{ $status === 'active' ? 'is-on' : '' }}"
                   href="{{ route('admin.users.index', array_filter(['q' => $keyword, 'status' => 'active'])) }}">启用中 {{ $counts['active'] }}</a>
                <a class="chip {{ $status === 'inactive' ? 'is-on' : '' }}"
                   href="{{ route('admin.users.index', array_filter(['q' => $keyword, 'status' => 'inactive'])) }}">已停用 {{ $counts['inactive'] }}</a>
                @foreach($roles as $role)
                    <a class="chip {{ $roleSlug === $role->slug ? 'is-on' : '' }}"
                       href="{{ route('admin.users.index', array_filter(['q' => $keyword, 'role' => $role->slug])) }}">{{ $role->name }} {{ $role->users_count }}</a>
                @endforeach
            </div>
        </div>

        <div class="table-scroll">
            <table class="table table-sticky users-table">
                <thead>
                <tr>
                    <th>{!! $sortLink('name', '昵称') !!}</th>
                    <th>{!! $sortLink('email', '邮箱') !!}</th>
                    <th style="width:150px">角色</th>
                    <th style="width:110px">状态</th>
                    <th style="width:170px">{!! $sortLink('last_login_at', '最后登录') !!}</th>
                    <th style="width:300px">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse($users as $user)
                    <tr>
                        <td>
                            <span class="cell-strong">{{ $user->name }}</span>
                            @if($user->is(auth()->user()))<span class="badge badge-draft">当前账号</span>@endif
                        </td>
                        <td class="cell-muted">{{ $user->email }}</td>
                        <td><span class="role-pill {{ $user->isEditor() ? 'editor' : '' }}">{{ $user->role?->name }}</span></td>
                        <td>
                            @if($user->is(auth()->user()))
                                <span class="badge badge-live">启用</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.toggle', $user) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="switch {{ $user->is_active ? 'is-on' : '' }}" type="submit"
                                            title="{{ $user->is_active ? '点击停用' : '点击启用' }}"
                                            aria-pressed="{{ $user->is_active ? 'true' : 'false' }}">
                                        <span></span>
                                    </button>
                                </form>
                            @endif
                        </td>
                        <td class="cell-muted">
                            @if($user->last_login_at)
                                {{ $user->last_login_at->format('Y-m-d H:i') }}
                                <div class="cell-sub">{{ $user->last_login_ip }}</div>
                            @else
                                <span class="cell-sub">从未登录</span>
                            @endif
                        </td>
                        <td>
                            <div class="row-actions">
                                <button class="btn btn-sm" type="button"
                                        data-dialog-open="user-edit"
                                        data-title="编辑账号 · {{ $user->name }}"
                                        data-action="{{ route('admin.users.update', $user) }}"
                                        data-fill="{{ json_encode(['name' => $user->name, 'email' => $user->email, 'role_id' => (string) $user->role_id, 'is_active' => (bool) $user->is_active]) }}">编辑</button>

                                <form method="POST" action="{{ route('admin.users.reset-link', $user) }}">
                                    @csrf
                                    <button class="btn btn-sm" type="submit">重置密码</button>
                                </form>

                                @unless($user->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.users.force-logout', $user) }}"
                                          onsubmit="return armConfirm(this.querySelector('button'))">
                                        @csrf
                                        <button class="btn btn-sm" type="submit" data-arm-label="确认下线">强制下线</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                          onsubmit="return armConfirm(this.querySelector('button'))">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认删除">删除</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6">
                            <x-empty title="没有匹配的账号" hint="换个关键词，或者清空筛选条件再试试。"
                                     :action="route('admin.users.index')" action-label="清空筛选" />
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="panel-body">{{ $users->links() }}</div>
    </section>

    {{-- 编辑账号（共用抽屉，按行填充） --}}
    <dialog class="drawer" id="user-edit">
        <form method="POST" class="drawer-form">
            @csrf
            @method('PUT')
            <header class="drawer-head">
                <h2 data-dialog-title>编辑账号</h2>
                <button type="button" class="icon-btn" data-dialog-close aria-label="关闭">×</button>
            </header>

            <div class="drawer-body">
                <fieldset class="form-section">
                    <legend>基本信息</legend>
                    <label class="field">
                        <span>昵称 <i>*</i></span>
                        <input class="input" name="name" maxlength="50" required>
                    </label>
                    <label class="field">
                        <span>邮箱（登录账号） <i>*</i></span>
                        <input class="input" type="email" name="email" maxlength="120" required>
                    </label>
                </fieldset>

                <fieldset class="form-section">
                    <legend>权限与状态</legend>
                    <label class="field">
                        <span>角色</span>
                        <select class="select" name="role_id" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }} · {{ $role->permissions_count }} 项权限</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="field">
                        <span>新密码（留空不改）</span>
                        <input class="input" type="password" name="password" minlength="8" autocomplete="new-password"
                               placeholder="至少 8 位，留空表示保持原密码">
                    </label>
                    <label class="check-row">
                        <input type="checkbox" name="is_active" value="1">
                        <span>账号启用（取消勾选后对方立即被踢出）</span>
                    </label>
                </fieldset>
            </div>

            <footer class="drawer-foot">
                <button type="button" class="btn" data-dialog-close>取消</button>
                <button type="submit" class="btn btn-primary">保存修改</button>
            </footer>
        </form>
    </dialog>

    {{-- 新建账号 --}}
    <dialog class="drawer" id="user-create">
        <form method="POST" action="{{ route('admin.users.store') }}" class="drawer-form">
            @csrf
            <header class="drawer-head">
                <h2>新建账号</h2>
                <button type="button" class="icon-btn" data-dialog-close aria-label="关闭">×</button>
            </header>

            <div class="drawer-body">
                <fieldset class="form-section">
                    <legend>基本信息</legend>
                    <label class="field">
                        <span>昵称 <i>*</i></span>
                        <input class="input" name="name" maxlength="50" required placeholder="显示在文章署名里">
                    </label>
                    <label class="field">
                        <span>邮箱（登录账号） <i>*</i></span>
                        <input class="input" type="email" name="email" maxlength="120" required placeholder="name@example.com">
                    </label>
                </fieldset>

                <fieldset class="form-section">
                    <legend>权限与状态</legend>
                    <label class="field">
                        <span>初始密码 <i>*</i></span>
                        <input class="input" type="password" name="password" minlength="8" required autocomplete="new-password"
                               placeholder="至少 8 位；创建后也可发一次性设密链接">
                    </label>
                    <label class="field">
                        <span>角色</span>
                        <select class="select" name="role_id" required>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}">{{ $role->name }} · {{ $role->permissions_count }} 项权限</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="check-row">
                        <input type="checkbox" name="is_active" value="1" checked>
                        <span>创建后立即启用</span>
                    </label>
                </fieldset>
            </div>

            <footer class="drawer-foot">
                <button type="button" class="btn" data-dialog-close>取消</button>
                <button type="submit" class="btn btn-primary">创建账号</button>
            </footer>
        </form>
    </dialog>
@endsection
