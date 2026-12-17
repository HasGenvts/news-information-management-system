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
@php($pendingComments = \App\Models\Comment::where('is_approved', false)->count())
@php($trashTotal = \App\Models\Article::onlyTrashed()->count() + \App\Models\Comment::onlyTrashed()->count())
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
            <a href="{{ route('admin.comments.index') }}" class="{{ request()->routeIs('admin.comments.*') ? 'active' : '' }}">
                评论审核
                @if($pendingComments > 0)<span class="nav-badge">{{ $pendingComments }}</span>@endif
            </a>
            <a href="{{ route('admin.media.index') }}" class="{{ request()->routeIs('admin.media.*') ? 'active' : '' }}">媒体库</a>
            <a href="{{ route('admin.tags.index') }}" class="{{ request()->routeIs('admin.tags.*') ? 'active' : '' }}">标签管理</a>
            <a href="{{ route('admin.collections.index') }}" class="{{ request()->routeIs('admin.collections.*') ? 'active' : '' }}">专题合集</a>

            @if($user?->hasPermission('categories.manage') || $user?->hasPermission('users.manage') || $user?->hasPermission('roles.manage'))
                <div class="group-label">结构</div>
                @if($user->hasPermission('categories.manage'))
                    <a href="{{ route('admin.categories.index') }}" class="{{ request()->routeIs('admin.categories.*') ? 'active' : '' }}">栏目管理</a>
                @endif
                @if($user->hasPermission('users.manage'))
                    <a href="{{ route('admin.users.index') }}" class="{{ request()->routeIs('admin.users.*') ? 'active' : '' }}">账号管理</a>
                @endif
                @if($user->hasPermission('roles.manage'))
                    <a href="{{ route('admin.roles.index') }}" class="{{ request()->routeIs('admin.roles.*') ? 'active' : '' }}">角色权限</a>
                @endif
            @endif

            @if($user?->hasPermission('trash.manage') || $user?->hasPermission('settings.manage') || $user?->hasPermission('subscribers.manage') || $user?->hasPermission('banned.manage') || $user?->hasPermission('audit.view'))
                <div class="group-label">运营</div>
                @if($user->hasPermission('trash.manage'))
                    <a href="{{ route('admin.trash.index') }}" class="{{ request()->routeIs('admin.trash.*') ? 'active' : '' }}">
                        回收站
                        @if($trashTotal > 0)<span class="nav-badge">{{ $trashTotal }}</span>@endif
                    </a>
                @endif
                @if($user->hasPermission('subscribers.manage'))
                    <a href="{{ route('admin.subscribers.index') }}" class="{{ request()->routeIs('admin.subscribers.*') ? 'active' : '' }}">订阅用户</a>
                @endif
                @if($user->hasPermission('banned.manage'))
                    <a href="{{ route('admin.banned.index') }}" class="{{ request()->routeIs('admin.banned.*') ? 'active' : '' }}">敏感词</a>
                @endif
                @if($user->hasPermission('settings.manage'))
                    <a href="{{ route('admin.settings.index') }}" class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}">站点设置</a>
                @endif
                @if($user->hasPermission('audit.view'))
                    <a href="{{ route('admin.audit.index') }}" class="{{ request()->routeIs('admin.audit.*') ? 'active' : '' }}">操作审计</a>
                @endif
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
                <button type="button" class="cmd-trigger" data-cmd-open>
                    <span>搜索文章 / 账号 / 标签</span>
                    <kbd>⌘K</kbd>
                </button>
                <span>{{ $user?->name }}</span>
                <span class="role-pill {{ $user?->isEditor() ? 'editor' : '' }}">{{ $user?->role?->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn btn-sm">退出</button>
                </form>
            </div>
        </header>

        <div class="admin-body">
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

<div class="toast-stack" id="toast-stack" aria-live="polite"></div>

<dialog class="cmd-dialog" id="cmd-dialog">
    <form method="dialog" class="cmd-head">
        <input type="search" id="cmd-input" placeholder="搜索文章标题、账号邮箱、标签名…" autocomplete="off">
        <button type="submit" class="cmd-close" aria-label="关闭">Esc</button>
    </form>
    <div class="cmd-results" id="cmd-results"></div>
</dialog>


<div class="toast-stack" id="toast-stack" aria-live="polite"></div>

<dialog class="cmd-dialog" id="cmd-dialog">
    <form method="dialog" class="cmd-head">
        <input type="search" id="cmd-input" placeholder="搜索文章标题、账号邮箱、标签名…" autocomplete="off">
        <button type="submit" class="cmd-close" aria-label="关闭">Esc</button>
    </form>
    <div class="cmd-results" id="cmd-results"></div>
</dialog>

<script src="{{ asset('js/admin.js') }}?v={{ filemtime(public_path('js/admin.js')) }}"
        data-search-url="{{ route('admin.search') }}"
        data-flash="{{ session('status') }}"></script>
@stack('scripts')

</body>
</html>
