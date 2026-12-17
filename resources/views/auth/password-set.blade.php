<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>设置新密码 · 新闻信息管理系统</title>
    <link rel="stylesheet" href="{{ asset('css/news.css') }}?v={{ filemtime(public_path('css/news.css')) }}">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <h1>设置新密码</h1>
        <p class="sub">{{ $user->name }} · {{ $user->email }}</p>

        @if($errors->any())
            <div class="alert alert-err">
                <div>
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ $action }}">
            @csrf
            <div class="field">
                <label for="password">新密码（至少 8 位）</label>
                <input class="input" id="password" type="password" name="password" minlength="8" required autofocus autocomplete="new-password">
            </div>
            <div class="field">
                <label for="password_confirmation">再输一次</label>
                <input class="input" id="password_confirmation" type="password" name="password_confirmation" minlength="8" required autocomplete="new-password">
            </div>
            <button class="btn btn-primary" type="submit" style="width:100%">保存并去登录</button>
        </form>

        <div class="login-foot">
            <span>链接 24 小时内有效，只能使用一次</span>
        </div>
    </div>
</div>
</body>
</html>
