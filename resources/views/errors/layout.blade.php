<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '出错了') · 新闻信息管理系统</title>
    <link rel="stylesheet" href="{{ asset('css/news.css') }}">
</head>
<body>
<div class="login-wrap">
    <div class="login-card" style="text-align:center">
        <div style="font-family:var(--serif);font-size:56px;line-height:1;color:var(--brand);margin-bottom:6px">@yield('code')</div>
        <h1 style="font-size:20px">@yield('title', '出错了')</h1>
        <p class="sub">@yield('message')</p>
        <div style="display:flex;gap:10px;justify-content:center">
            <a class="btn btn-primary" href="{{ url('/') }}">回到首页</a>
            <a class="btn" href="javascript:history.back()">返回上一页</a>
        </div>
    </div>
</div>
</body>
</html>