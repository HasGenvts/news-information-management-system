@php
    // 错误页可能在数据库不可用时渲染，所有动态内容都要兜底，不能让它二次报错。
    $siteName = rescue(fn () => \App\Models\Setting::get('site_name'), '新闻信息管理系统', false) ?: '新闻信息管理系统';
    $navCategories = rescue(fn () => \App\Models\Category::orderBy('sort')->take(4)->get(['name', 'slug']), collect(), false);
@endphp
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', '出错了') · {{ $siteName }}</title>
    <link rel="stylesheet" href="{{ asset('css/news.css') }}">
</head>
<body style="display:flex;flex-direction:column;min-height:100vh">
<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="{{ url('/') }}">
            <span>{{ $siteName }}</span>
            <span class="brand-sub" style="font-size:11px;letter-spacing:.16em;color:var(--muted);margin-left:8px">NEWSROOM</span>
        </a>
        <nav class="main-nav">
            <a href="{{ url('/') }}">首页</a>
            @foreach($navCategories as $item)
                <a href="{{ url('category/'.$item->slug) }}">{{ $item->name }}</a>
            @endforeach
            <a href="{{ url('about') }}">关于</a>
        </nav>
    </div>
</header>

<div class="login-wrap" style="flex:1;min-height:auto;padding:64px 20px 72px">
    <div class="login-card" style="text-align:center;max-width:520px">
        <div style="font-family:var(--serif);font-size:56px;line-height:1;color:var(--brand);margin-bottom:6px">@yield('code')</div>
        <h1 style="font-size:20px">@yield('title', '出错了')</h1>
        <p class="sub">@yield('message')</p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
            <a class="btn btn-primary" href="{{ url('/') }}">回到首页</a>
            <a class="btn" href="javascript:history.back()">返回上一页</a>
        </div>
    </div>
</div>

<footer class="site-footer" style="margin-top:auto">
    <div class="container footer-inner" style="justify-content:center;text-align:center">
        <span>© {{ date('Y') }} {{ $siteName }} · 演示站点，内容为虚构</span>
    </div>
</footer>
</body>
</html>
