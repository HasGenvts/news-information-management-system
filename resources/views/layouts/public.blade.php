<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', '新闻信息管理系统')</title>
    <meta name="description" content="@yield('description', '新闻信息管理系统 · 栏目、文章与评论的完整示例')">
    <link rel="stylesheet" href="{{ asset('css/news.css') }}?v={{ filemtime(public_path('css/news.css')) }}">
</head>
<body>
@php($navCategories = $categories ?? collect())

<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="{{ route('home') }}">新闻信息管理系统<small>Newsroom</small></a>

        <nav class="main-nav">
            <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}">首页</a>
            @foreach($navCategories as $navCategory)
                <a href="{{ route('categories.show', $navCategory->slug) }}"
                   class="{{ request()->routeIs('categories.show') && request()->route('category')?->is($navCategory) ? 'active' : '' }}">
                    {{ $navCategory->name }}
                </a>
            @endforeach
            <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">关于</a>
        </nav>

        <div class="header-actions">
            <form class="search-mini" method="GET" action="{{ route('search') }}" role="search">
                <input type="search" name="q" value="{{ request('q') }}" placeholder="搜索文章" aria-label="搜索文章">
                <button type="submit">搜索</button>
            </form>
            @auth
                <a class="btn btn-primary btn-sm" href="{{ route('admin.dashboard') }}">进入后台</a>
            @else
                <a class="btn btn-sm" href="{{ route('login') }}">后台登录</a>
            @endauth
        </div>
    </div>
</header>

<main class="container">
    @if(session('status'))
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
        <span>© {{ date('Y') }} 新闻信息管理系统 · Laravel {{ Illuminate\Foundation\Application::VERSION }}</span>
        <span>数据仅用于演示，请勿当作真实新闻引用</span>
    </div>
</footer>
</body>
</html>