<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>后台登录 · 新闻信息管理系统</title>
    <link rel="stylesheet" href="{{ asset('css/news.css') }}?v={{ filemtime(public_path('css/news.css')) }}">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <h1>后台登录</h1>
        <p class="sub">新闻信息管理系统 · 内容与评论管理</p>

        @if($errors->any())
            <div class="alert alert-err">
                <div>
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        @if(session('status'))
            <div class="alert alert-ok">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <div class="field">
                <label for="email">账号邮箱</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            </div>
            <div class="field">
                <label for="password">密码</label>
                <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
            </div>
            <div class="field inline-check">
                <input type="checkbox" id="remember" name="remember" value="1">
                <label for="remember" style="margin:0;font-weight:400">记住这台设备</label>
            </div>
            <button class="btn btn-primary" type="submit" style="width:100%">登录</button>
        </form>

        <div class="login-foot">
            <a href="{{ route('home') }}">← 返回首页</a>
            <span>仅限授权人员使用</span>
        </div>
    </div>
</div>
</body>
</html>