<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '后台') · 新闻信息管理系统</title>
    <link rel="stylesheet" href="{{ asset('css/news.css') }}?v={{ filemtime(public_path('css/news.css')) }}">
    @stack('head')
</head>
<body>
@php($user = auth()->user())
<div class="admin-shell">
    <aside class="admin-side">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}">
            新闻后台
            <small>NEWSROOM ADMIN</small>
        </a>

        <nav class="admin-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">概览</a>

            <div class="group-label">内容</div>
            <a href="{{ route('admin.articles.index') }}" class="{{ request()->routeIs('admin.articles.*') ? 'active' : '' }}">文章管理</a>
            <a href="{{ route('admin.comments.index') }}" class="{{ request()->routeIs('admin.comments.*') ? 'active' : '' }}">评论审核</a>

            @if($user?->isAdmin())
                <div class="group-label">结构</div>
                <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">栏目管理</a>
                <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">账号管理</a>
                <a href="{{ route('admin.roles.index') }}" class="{{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">角色权限</a>
            @endif

            <div class="group-label">前台</div>
            <a href="{{ route('home') }}" target="_blank" rel="noopener">查看站点</a>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div>
                <div class="crumb">@yield('crumb', '后台')</div>
                <h1>@yield('heading', '概览')</h1>
            </div>
            <div class="admin-user">
                <span>{{ $user?->name }}</span>
                <span class="role-pill {{ $user?->isEditor() ? 'editor' : '' }}">{{ $user?->role?->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm">退出</button>
                </form>
            </div>
        </header>

        <div class="admin-body">
            @if(session('status'))
                <div class="alert alert-ok">{{ session('status') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-err">
                    <div>
                        操作没有完成：
                        <ul>
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </div>
</div>

<script>
    // 删除前二次点击确认，避免误触；不用原生 confirm，防止内嵌浏览器阻塞。
    window.armConfirm = function (btn) {
        if (!btn) return true;
        if (btn.dataset.armed === '1') {
            btn.dataset.armed = '0';
            return true;
        }
        if (btn.dataset.timer) clearTimeout(Number(btn.dataset.timer));
        btn.dataset.armed = '1';
        btn.dataset.original = btn.textContent;
        btn.textContent = btn.dataset.armLabel || '再点一次确认';
        btn.classList.add('is-armed');
        btn.dataset.timer = setTimeout(function () {
            btn.dataset.armed = '0';
            btn.textContent = btn.dataset.original;
            btn.classList.remove('is-armed');
        }, 4000);
        return false;
    };
</script>
@stack('scripts')
</body>
</html>