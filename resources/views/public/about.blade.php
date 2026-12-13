@extends('layouts.public')

@section('title', '关于 · 新闻信息管理系统')

@section('content')
    <div class="layout">
        <div class="card" style="padding:32px 34px">
            <h1 style="font-family:var(--serif);font-size:26px">关于这个系统</h1>
            <p style="color:var(--muted)">
                这是一套用来演示「栏目 — 文章 — 评论 — 账号」完整链路的新闻信息管理系统，
                最初版本是 2021 年前后的过程式 PHP 练习项目，现在已经按现代框架重写。
            </p>

            <h2 style="font-size:17px;margin-top:26px">技术栈</h2>
            <ul style="display:grid;gap:8px;color:var(--ink-soft);font-size:14px">
                <li>· Laravel {{ Illuminate\Foundation\Application::VERSION }} + Eloquent ORM，所有查询走参数绑定</li>
                <li>· Blade 模板默认对输出做 HTML 转义，正文只允许换行不允许标签</li>
                <li>· 密码使用 bcrypt 哈希，不再保存 md5 + 盐</li>
                <li>· 角色分超级管理员与栏目编辑，越权访问直接 403</li>
                <li>· 评论先审后发，附带频率限制与 CSRF 校验</li>
                <li>· PHPUnit 覆盖认证、权限、增删改查与注入/XSS 防护</li>
            </ul>

            <h2 style="font-size:17px;margin-top:26px">演示账号</h2>
            <p style="color:var(--ink-soft);font-size:14px;line-height:1.9">
                超级管理员：<strong>admin@news.test</strong> / admin123<br>
                栏目编辑：<strong>editor@news.test</strong> / editor123
            </p>
        </div>

        <aside class="sidebar">
            <section class="side-card">
                <h3>热门文章</h3>
                <ol class="rank-list">
                    @foreach($popular as $item)
                        <li><a href="{{ route('articles.show', $item->slug) }}">{{ $item->title }}</a></li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
@endsection