@extends('layouts.public')

@section('title', '退出订阅 · 新闻信息管理系统')

@section('content')
    <div class="card" style="max-width:560px;margin:60px auto;text-align:center">
        @if($ok)
            <h2 style="margin-top:0">已退订</h2>
            <p style="color:var(--muted)">这个邮箱不会再收到新文章通知。想回来随时重新订阅。</p>
        @else
            <h2 style="margin-top:0">链接无效</h2>
            <p style="color:var(--muted)">退订链接已失效或邮箱已被移除。</p>
        @endif
        <a class="btn btn-primary" href="{{ route('home') }}" style="margin-top:10px">回到首页</a>
    </div>
@endsection
