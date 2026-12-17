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
    <link rel="stylesheet" href="{{ asset('css/news.css') }}?v={{ filemtime(public_path('css/news.css')) }}">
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

<script>
    // ---------- 暗色模式切换 ----------
    (function () {
        var btn = document.getElementById('theme-toggle');
        if (!btn) return;

        btn.addEventListener('click', function () {
            var dark = document.documentElement.dataset.theme === 'dark';
            if (dark) {
                delete document.documentElement.dataset.theme;
            } else {
                document.documentElement.dataset.theme = 'dark';
            }
            try { localStorage.setItem('theme', dark ? 'light' : 'dark'); } catch (e) {}
        });
    })();

    // ---------- 搜索联想 ----------
    (function () {
        var input = document.getElementById('site-search');
        var box = document.getElementById('suggest-box');
        if (!input || !box) return;

        var timer = null;

        function hide() { box.hidden = true; box.innerHTML = ''; }

        input.addEventListener('input', function () {
            var q = input.value.trim();
            clearTimeout(timer);

            if (q.length < 1) return hide();

            timer = setTimeout(function () {
                fetch(@json(route('api.suggest')) + '?q=' + encodeURIComponent(q), {
                    headers: {'Accept': 'application/json'}
                }).then(function (r) { return r.json(); }).then(function (data) {
                    if (!data.items || !data.items.length) return hide();

                    box.innerHTML = data.items.map(function (item) {
                        var a = document.createElement('a');
                        a.href = item.url;
                        a.textContent = item.title;
                        return a.outerHTML;
                    }).join('');
                    box.hidden = false;
                }).catch(hide);
            }, 180);
        });

        document.addEventListener('click', function (e) {
            if (!box.contains(e.target) && e.target !== input) hide();
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') hide();
        });
    })();

    // ---------- 阅读进度条 ----------
    (function () {
        var bar = document.getElementById('read-progress');
        if (!bar) return;

        function update() {
            var doc = document.documentElement;
            var total = doc.scrollHeight - doc.clientHeight;
            var pct = total > 0 ? (doc.scrollTop / total) * 100 : 0;
            bar.style.width = Math.min(100, Math.max(0, pct)) + '%';
        }

        document.addEventListener('scroll', update, {passive: true});
        update();
    })();

    // ---------- 手机端菜单 ----------
    (function () {
        var btn = document.getElementById('nav-toggle');
        var nav = document.getElementById('main-nav');
        if (!btn || !nav) return;

        btn.addEventListener('click', function () {
            var open = nav.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            btn.textContent = open ? '×' : '☰';
        });
    })();

    // ---------- 返回顶部 ----------
    (function () {
        var btn = document.getElementById('back-top');
        if (!btn) return;

        function update() {
            btn.hidden = window.scrollY < 600;
        }

        btn.addEventListener('click', function () {
            window.scrollTo({top: 0, behavior: 'smooth'});
        });

        document.addEventListener('scroll', update, {passive: true});
        update();
    })();

    // ---------- 图片淡入，避免长列表里突然蹦出大图 ----------
    (function () {
        var images = document.querySelectorAll('.article-thumb img, .article-cover img');
        Array.prototype.forEach.call(images, function (img) {
            if (img.complete && img.naturalWidth > 0) {
                img.classList.add('is-loaded');
                return;
            }
            img.addEventListener('load', function () { img.classList.add('is-loaded'); });
            img.addEventListener('error', function () { img.classList.add('is-loaded'); });
        });
    })();

    // ---------- 文章工具：字号、分享 ----------
    (function () {
        var content = document.querySelector('.article-content.rich');
        if (!content) return;

        var sizes = ['', 'font-lg', 'font-xl'];
        var stored = 0;
        try { stored = Number(localStorage.getItem('article-font') || 0); } catch (e) {}
        stored = Math.min(2, Math.max(0, stored || 0));

        function apply() {
            sizes.forEach(function (name) {
                if (name) content.classList.remove(name);
            });
            if (sizes[stored]) content.classList.add(sizes[stored]);
            try { localStorage.setItem('article-font', String(stored)); } catch (e) {}
        }

        apply();

        document.querySelectorAll('[data-font]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                stored = btn.dataset.font === 'up' ? Math.min(2, stored + 1) : Math.max(0, stored - 1);
                apply();
            });
        });

        var share = document.querySelector('[data-share]');
        if (share) {
            share.addEventListener('click', function () {
                var url = window.location.href;
                var done = function () {
                    share.textContent = '链接已复制';
                    setTimeout(function () { share.textContent = '分享'; }, 1800);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(url).then(done, done);
                } else {
                    var input = document.createElement('input');
                    input.value = url;
                    document.body.appendChild(input);
                    input.select();
                    try { document.execCommand('copy'); } catch (e) {}
                    input.remove();
                    done();
                }
            });
        }
    })();

    // ---------- 正文目录与图片灯箱 ----------
    document.addEventListener('DOMContentLoaded', function () {
        var content = document.querySelector('.article-content.rich');
        var tocBox = document.getElementById('article-toc');

        if (content) {
            // 给 h2/h3 生成锚点，并填充目录
            var heads = Array.prototype.slice.call(content.querySelectorAll('h2, h3'));
            if (tocBox && heads.length >= 2) {
                tocBox.hidden = false;
                heads.forEach(function (h, i) {
                    if (!h.id) h.id = 'sec-' + (i + 1);
                    var a = document.createElement('a');
                    a.href = '#' + h.id;
                    a.textContent = h.textContent;
                    a.className = h.tagName === 'H3' ? 'toc-sub' : 'toc-main';
                    tocBox.appendChild(a);
                });
            }

            // 点图片放大
            var overlay = document.createElement('div');
            overlay.className = 'lightbox';
            overlay.hidden = true;
            overlay.innerHTML = '<img alt="">';
            document.body.appendChild(overlay);

            content.addEventListener('click', function (e) {
                if (e.target.tagName !== 'IMG') return;
                overlay.querySelector('img').src = e.target.currentSrc || e.target.src;
                overlay.hidden = false;
            });

            overlay.addEventListener('click', function () { overlay.hidden = true; });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') overlay.hidden = true;
            });
        }
    });

    // ---------- 评论：点“回复”把 parent_id 写进表单 ----------
    (function () {
        var form = document.getElementById('comment-form');
        if (!form) return;

        var parentField = document.getElementById('parent_id');
        var hint = document.getElementById('reply-hint');

        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-reply-to]');
            if (!btn) return;

            e.preventDefault();
            parentField.value = btn.dataset.replyTo;
            hint.hidden = false;
            hint.querySelector('strong').textContent = btn.dataset.replyName || '该评论';
            form.scrollIntoView({behavior: 'smooth', block: 'center'});
            form.querySelector('textarea').focus();
        });

        document.getElementById('reply-cancel')?.addEventListener('click', function () {
            parentField.value = '';
            hint.hidden = true;
        });
    })();
</script>
@stack('scripts')
</body>
</html>
