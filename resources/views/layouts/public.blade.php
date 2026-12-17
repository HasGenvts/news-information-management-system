<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '新闻信息管理系统')</title>
    <meta name="description" content="@yield('description', '新闻信息管理系统 · 栏目、文章与评论的完整示例')">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- 社交分享：微信 / 群聊 / X 抓取的卡片信息 --}}
    <meta property="og:site_name" content="{{ \App\Models\Setting::get('site_name', '新闻信息管理系统') }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', '新闻信息管理系统')">
    <meta property="og:description" content="@yield('description', '新闻信息管理系统 · 栏目、文章与评论的完整示例')">
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    @vite(['resources/css/app.css', 'resources/js/public.js'])
    <script>
        window.__PUBLIC__ = {suggestUrl: @json(route('api.suggest'))};
    </script>
    @stack('head')
    <script>
        // 暗色模式：尽早读 localStorage，避免刷新时白屏闪一下
        (function () {
            try {
                var theme = localStorage.getItem('theme');
                if (theme === 'dark') document.documentElement.dataset.theme = 'dark';
            } catch (e) {}
        })();
    </script>
</head>
<body>
@php($navCategories = $categories ?? collect())
@php($siteName = \App\Models\Setting::get('site_name'))
@php($noticeText = $notice ?? \App\Models\Setting::get('site_notice'))

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="{{ route('home') }}">{{ $siteName }}<small>Newsroom</small></a>

        <button class="nav-toggle" type="button" id="nav-toggle" aria-label="打开菜单" aria-expanded="false" aria-controls="main-nav">☰</button>

        <nav class="main-nav" id="main-nav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">首页</a>
            @foreach($navCategories as $navCategory)
                <a href="{{ route('categories.show', $navCategory->slug) }}"
                   class="{{ request()->routeIs('categories.show') && request()->route('category')?->is($navCategory) ? 'active' : '' }}">
                    {{ $navCategory->name }}
                </a>
            @endforeach
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">关于</a>

            @auth
                <a class="mobile-only" href="{{ route('admin.dashboard') }}">进入后台</a>
            @else
                <a class="mobile-only" href="{{ route('login') }}">后台登录</a>
            @endauth
        </nav>

        <div class="header-actions">
            <div class="search-wrap">
                <form class="search-mini" method="GET" action="{{ route('search') }}" role="search">
                    <input type="search" name="q" id="site-search" value="{{ request('q') }}"
                           placeholder="搜索文章" aria-label="搜索文章" autocomplete="off">
                    <button type="submit">搜索</button>
                </form>
                <div class="suggest-box" id="suggest-box" hidden></div>
            </div>

            <button class="theme-toggle" type="button" id="theme-toggle" aria-label="切换深色模式" title="切换深色模式">
                <span class="theme-icon">◐</span>
            </button>

            @auth
                <a class="btn btn-primary btn-sm" href="{{ route('admin.dashboard') }}">进入后台</a>
            @else
                <a class="btn btn-sm" href="{{ route('login') }}">后台登录</a>
            @endauth
        </div>
    </div>
</header>

@if(filled($noticeText))
    <div class="site-notice">
        <div class="container">📢 {{ $noticeText }}</div>
    </div>
@endif

<main class="container">
    @if(session('status') && ! str_contains(session('status'), '订阅成功'))
        <div class="alert alert-ok">{{ session('status') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-err">
            <div>
                请检查以下问题：
                <ul>
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    @yield('content')
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <div class="footer-brand">{{ $siteName }}</div>
            <span>© {{ date('Y') }} {{ $siteName }} · Laravel {{ Illuminate\Foundation\Application::VERSION }}</span>
            <span style="display:block;margin-top:4px">数据仅用于演示，请勿当作真实新闻引用</span>
        </div>

        @if(\App\Models\Setting::flag('home_show_subscribe') && \App\Models\Setting::flag('subscribe_enabled'))
            <form class="subscribe-form" method="POST" action="{{ route('subscribe.store') }}">
                @csrf
                <label for="subscribe-email">订阅新文章</label>
                <div>
                    <input class="input" id="subscribe-email" type="email" name="email" placeholder="you@example.com" required>
                    <button class="btn btn-primary btn-sm" type="submit">订阅</button>
                </div>
                <small>只发新文章，随时可退订</small>
                @if(session('status') && str_contains(session('status'), '订阅成功'))
                    <div class="subscribe-done">{{ session('status') }}</div>
                @endif
            </form>
        @endif
    </div>
</footer>

<button class="back-top" type="button" id="back-top" aria-label="返回顶部" hidden>↑</button>

@stack('scripts')
</body>
</html>
