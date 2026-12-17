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
                <li>· Laravel {{ Illuminate\Foundation\Application::VERSION }} + Eloquent ORM，查询全部走参数绑定</li>
                <li>· Blade 默认转义输出，富文本先按白名单清洗再入库、再输出</li>
                <li>· 密码使用 bcrypt 哈希，不保存明文或可逆摘要</li>
                <li>· 后台按 17 个权限点分权（文章、评论、账号、审计等），越权请求直接拦截</li>
                <li>· 账号安全：一次性设密链接（24 小时签名）、强制下线、停用即踢线</li>
                <li>· 评论先审后发，命中敏感词转人工队列，附频率限制与 CSRF 校验</li>
                <li>· 关键操作写入审计日志，后台可按动作与关键词检索</li>
                <li>· PHPUnit 覆盖认证、权限、增删改查与注入 / XSS 防护</li>
            </ul>

            <h2 style="font-size:17px;margin-top:26px">数据说明</h2>
            <ul style="display:grid;gap:8px;color:var(--ink-soft);font-size:14px">
                <li>· 本站文章、栏目与评论均为演示数据，人物与报道为虚构，不可作为新闻引用</li>
                <li>· 评论经审核后才会公开；订阅邮箱只用于新文章通知，不对外展示</li>
                <li>· 后台账号由管理员在后台创建，本页不展示任何账号或密码</li>
            </ul>

            <p style="margin-top:24px">
                <a class="btn btn-sm" href="{{ route('home') }}">回首页看看</a>
            </p>
        </div>

        @include('public.partials.sidebar')
    </div>
@endsection
