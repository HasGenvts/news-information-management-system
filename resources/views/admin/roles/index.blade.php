@extends('layouts.admin')

@section('title', '角色权限')
@section('crumb', '后台 / 结构')
@section('heading', '角色权限')

@section('content')
    <div class="split split-roles">
        <section class="panel">
            <div class="panel-head">
                <div>
                    <h2>角色列表</h2>
                    <p class="panel-sub">内置角色不能删除；选中一个角色，右侧勾选它能做什么。</p>
                </div>
                <button class="btn btn-primary" type="button" data-dialog-open="role-create">+ 新建角色</button>
            </div>

            <div class="table-scroll">
                <table class="table table-sticky">
                    <thead>
                    <tr>
                        <th>角色</th>
                        <th style="width:80px">账号</th>
                        <th style="width:86px">权限</th>
                        <th style="width:110px"></th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach($roles as $role)
                        <tr class="{{ $editing && $editing->id === $role->id ? 'is-selected' : '' }}">
                            <td>
                                <span class="cell-strong">{{ $role->name }}</span>
                                @if($role->isBuiltIn())<span class="badge badge-draft">内置</span>@endif
                                <div class="cell-sub">{{ $role->description ?: '暂无说明' }}</div>
                            </td>
                            <td class="cell-muted">{{ $role->users_count }}</td>
                            <td class="cell-muted">{{ $role->permissions_count }}</td>
                            <td>
                                <div class="row-actions">
                                    <a class="btn btn-sm" href="{{ route('admin.roles.index', ['role' => $role->id]) }}">配置</a>
                                    @unless($role->isBuiltIn())
                                        <form method="POST" action="{{ route('admin.roles.destroy', $role) }}"
                                              onsubmit="return armConfirm(this.querySelector('button'))">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认删除">删除</button>
                                        </form>
                                    @endunless
                                </div>
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            @if($editing)
                <div class="panel-head">
                    <div>
                        <h2>{{ $editing->name }}</h2>
                        <p class="panel-sub">{{ $editing->users_count }} 个账号正在使用这个角色。</p>
                    </div>
                </div>

                @if($editing->slug === 'admin')
                    <div class="panel-body">
                        <p class="note">超级管理员固定拥有全部权限，不能减少，避免把自己锁在门外。</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.roles.permissions', $editing) }}">
                    @csrf
                    @method('PUT')

                    <div class="matrix">
                        @foreach($groups as $group => $items)
                            <div class="matrix-group">
                                <div class="matrix-head">
                                    <h3>{{ $group }}</h3>
                                    <button type="button" class="link-btn" data-toggle-group>全选 / 清空</button>
                                </div>
                                <div class="matrix-items">
                                    @foreach($items as $permission)
                                        <label class="matrix-item">
                                            <input type="checkbox" name="permissions[]" value="{{ $permission->id }}"
                                                   @checked($editing->slug === 'admin' || $editing->permissions->contains($permission->id))
                                                   @disabled($editing->slug === 'admin')>
                                            <span>
                                                <b>{{ $permission->label }}</b>
                                                <em>{{ $permission->key }}</em>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="panel-body row-between">
                        <span class="cell-sub">勾选即生效，保存后对方刷新页面就能看到变化。</span>
                        <button class="btn btn-primary" type="submit">保存权限</button>
                    </div>
                </form>

                <div class="panel-body">
                    <form method="POST" action="{{ route('admin.roles.update', $editing) }}" class="form-inline-end">
                        @csrf
                        @method('PUT')
                        <label class="field">
                            <span>角色名称</span>
                            <input class="input" name="name" value="{{ $editing->name }}" maxlength="30" required>
                        </label>
                        <label class="field">
                            <span>说明</span>
                            <input class="input" name="description" value="{{ $editing->description }}" maxlength="120">
                        </label>
                        <button class="btn" type="submit">更新资料</button>
                    </form>
                </div>
            @endif
        </section>
    </div>

    <dialog class="drawer" id="role-create">
        <form method="POST" action="{{ route('admin.roles.store') }}" class="drawer-form">
            @csrf
            <header class="drawer-head">
                <h2>新建角色</h2>
                <button type="button" class="icon-btn" data-dialog-close aria-label="关闭">×</button>
            </header>

            <div class="drawer-body">
                <fieldset class="form-section">
                    <legend>基本信息</legend>
                    <label class="field">
                        <span>角色名称 <i>*</i></span>
                        <input class="input" name="name" maxlength="30" required placeholder="例如：审稿编辑">
                    </label>
                    <label class="field">
                        <span>标识（slug） <i>*</i></span>
                        <input class="input" name="slug" maxlength="30" required placeholder="reviewer，仅小写字母与下划线">
                    </label>
                    <label class="field">
                        <span>说明</span>
                        <input class="input" name="description" maxlength="120" placeholder="一句话说明这个角色负责什么">
                    </label>
                </fieldset>
            </div>

            <footer class="drawer-foot">
                <button type="button" class="btn" data-dialog-close>取消</button>
                <button type="submit" class="btn btn-primary">创建角色</button>
            </footer>
        </form>
    </dialog>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-toggle-group]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var boxes = btn.closest('.matrix-group').querySelectorAll('input[type=checkbox]:not(:disabled)');
                var allOn = Array.prototype.every.call(boxes, function (b) { return b.checked; });
                boxes.forEach(function (b) { b.checked = !allOn; });
            });
        });
    </script>
@endpush
