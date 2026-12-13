@extends('layouts.admin')

@section('title', $article->exists ? '编辑文章' : '发布文章')
@section('crumb', '后台 / 内容 / '.( $article->exists ? '编辑' : '新建'))
@section('heading', $article->exists ? '编辑文章' : '发布新文章')

@section('content')
    @php($editing = $article->exists)

    <form method="POST" action="{{ $editing ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
        @csrf
        @if($editing)
            @method('PUT')
        @endif

        <div class="split">
            <section class="panel">
                <div class="panel-head"><h2>正文</h2></div>
                <div class="panel-body">
                    <div class="field">
                        <label for="title">标题</label>
                        <input class="input" id="title" name="title" value="{{ old('title', $article->title) }}" maxlength="180" required>
                    </div>

                    <div class="field">
                        <label for="excerpt">摘要（留空自动截取正文前 90 字）</label>
                        <textarea class="textarea" id="excerpt" name="excerpt" maxlength="300" style="min-height:70px">{{ old('excerpt', $article->excerpt) }}</textarea>
                    </div>

                    <div class="field">
                        <label for="content">正文内容</label>
                        <textarea class="textarea textarea-lg" id="content" name="content" required>{{ old('content', $article->content) }}</textarea>
                        <p class="hint">纯文本即可，换行会保留；HTML 会被转义成文本展示，避免 XSS。</p>
                    </div>

                    <div class="field">
                        <label for="cover_image">封面图地址（选填）</label>
                        <input class="input" id="cover_image" name="cover_image"
                               value="{{ old('cover_image', $article->cover_image) }}"
                               placeholder="uploads/covers/cover1.png 或 https://...">
                        <p class="hint">留空时会尝试从正文里第一张 &lt;img&gt; 自动提取。</p>
                    </div>
                </div>
            </section>

            <div style="display:grid;gap:18px">
                <section class="panel">
                    <div class="panel-head"><h2>发布设置</h2></div>
                    <div class="panel-body">
                        <div class="field">
                            <label for="category_id">栏目</label>
                            <select class="select" id="category_id" name="category_id" required>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}"
                                        @selected((string) old('category_id', $article->category_id) === (string) $category->id)>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="field">
                            <label for="author">作者署名</label>
                            <input class="input" id="author" name="author" value="{{ old('author', $article->author) }}" maxlength="60" required>
                        </div>

                        <div class="field">
                            <label for="status">状态</label>
                            <select class="select" id="status" name="status" required>
                                <option value="published" @selected(old('status', $article->status) === 'published')>已发布</option>
                                <option value="draft" @selected(old('status', $article->status) === 'draft')>草稿</option>
                            </select>
                        </div>

                        <div class="field">
                            <label for="published_at">发布时间（留空用当前时间）</label>
                            <input class="input" id="published_at" type="datetime-local" name="published_at"
                                   value="{{ old('published_at', $article->published_at?->format('Y-m-d\TH:i')) }}">
                        </div>

                        <div class="field">
                            <label for="tags">标签（用英文逗号分隔，最多 8 个）</label>
                            <input class="input" id="tags" name="tags"
                                   value="{{ old('tags', $article->tags->pluck('name')->implode(', ')) }}"
                                   placeholder="人工智能, 大模型">
                        </div>
                    </div>
                </section>

                @if($editing)
                    <section class="panel">
                        <div class="panel-head"><h2>文章信息</h2></div>
                        <div class="panel-body" style="font-size:13px;color:var(--muted);line-height:1.9">
                            <div>ID：{{ $article->id }}</div>
                            <div>链接：<a href="{{ route('articles.show', $article->slug) }}" target="_blank" rel="noopener">/article/{{ $article->slug }}</a></div>
                            <div>创建：{{ $article->created_at->format('Y-m-d H:i') }}</div>
                            <div>更新：{{ $article->updated_at->format('Y-m-d H:i') }}</div>
                            <div>阅读：{{ number_format($article->views) }}</div>
                            <div>评论：{{ $article->comments()->count() }} 条</div>
                        </div>
                    </section>
                @endif
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn-primary" type="submit">{{ $editing ? '保存修改' : '发布文章' }}</button>
            <a class="btn" href="{{ route('admin.articles.index') }}">取消</a>
        </div>
    </form>
@endsection