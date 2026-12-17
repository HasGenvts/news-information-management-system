@extends('layouts.admin')

@section('title', $article->exists ? '编辑文章' : '发布文章')
@section('crumb', '后台 / 内容 / '.( $article->exists ? '编辑' : '新建'))
@section('heading', $article->exists ? '编辑文章' : '发布新文章')

@push('head')
    <link rel="stylesheet" href="{{ asset('vendor/quill/quill.snow.css') }}">
@endpush

@section('content')
    @php($editing = $article->exists)

    <form id="article-form" method="POST"
          action="{{ $editing ? route('admin.articles.update', $article) : route('admin.articles.store') }}">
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
                        <label>正文内容</label>
                        <div class="editor-shell">
                            <div id="editor-toolbar">
                                <span class="ql-formats">
                                    <select class="ql-header">
                                        <option value="2"></option>
                                        <option value="3"></option>
                                        <option selected></option>
                                    </select>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-bold" type="button"></button>
                                    <button class="ql-italic" type="button"></button>
                                    <button class="ql-underline" type="button"></button>
                                    <button class="ql-strike" type="button"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-list" value="ordered" type="button"></button>
                                    <button class="ql-list" value="bullet" type="button"></button>
                                    <button class="ql-blockquote" type="button"></button>
                                    <button class="ql-code-block" type="button"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-link" type="button"></button>
                                    <button class="ql-image" type="button"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-clean" type="button"></button>
                                </span>
                            </div>
                            <div id="editor"></div>
                            <input type="file" id="editor-image" accept="image/jpeg,image/png,image/webp,image/gif" hidden>
                        </div>
                        <textarea name="content" id="content" hidden>{{ old('content', $article->content) }}</textarea>
                        <p class="hint">
                            支持标题、加粗、列表、引用、链接和图片。图片会重新编码压缩成 webp 存进
                            <code>storage/app/public</code>，不进 public 目录；正文提交后还会过一遍白名单清洗，脚本类标签一律丢弃。
                        </p>
                    </div>
                </div>
            </section>

            <div style="display:grid;gap:18px">
                <section class="panel">
                    <div class="panel-head"><h2>封面图</h2></div>
                    <div class="panel-body">
                        <div class="cover-uploader" id="cover-drop">
                            <input type="file" id="cover-file" accept="image/jpeg,image/png,image/webp,image/gif" hidden>

                            <div class="cover-preview" id="cover-preview-wrap" @if(! $article->cover_url) hidden @endif>
                                <img id="cover-preview" src="{{ $article->cover_thumb_url }}" alt="封面预览">
                                <div class="cover-preview-actions">
                                    <button type="button" class="btn btn-sm" id="cover-replace">更换</button>
                                    <button type="button" class="btn btn-sm btn-danger" id="cover-remove">移除</button>
                                </div>
                            </div>

                            <div class="cover-empty" id="cover-empty" @if($article->cover_url) hidden @endif>
                                <button type="button" class="cover-pick" id="cover-pick">
                                    <span class="cover-icon">＋</span>
                                    <strong>点击上传封面</strong>
                                    <span>也可以把图片拖到这里 · JPG / PNG / WEBP · 5MB 以内</span>
                                </button>
                            </div>

                            <div class="cover-progress" id="cover-progress" hidden>正在处理图片…</div>
                        </div>

                        <div class="field" style="margin-top:14px">
                            <label for="cover_image">封面路径（上传后自动填入，也可直接粘贴外链）</label>
                            <input class="input" id="cover_image" name="cover_image"
                                   value="{{ old('cover_image', $article->cover_image) }}"
                                   placeholder="articles/2026/12/xxx.webp 或 https://...">
                        </div>
                        <p class="hint">留空时会尝试从正文里第一张图片自动作为封面。</p>
                    </div>
                </section>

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
                            <div class="quick-times" data-target="published_at">
                                <button class="chip" type="button" data-offset="0">立即发布</button>
                                <button class="chip" type="button" data-offset="60">1 小时后</button>
                                <button class="chip" type="button" data-offset="tomorrow9">明早 9:00</button>
                                <button class="chip" type="button" data-offset="10080">7 天后</button>
                            </div>
                            <p class="hint">选未来时间 + 状态“已发布”，前台到点才可见，后台显示“定时”。</p>
                        </div>

                        <label class="switch-row" for="is_pinned">
                            <input type="hidden" name="is_pinned" value="0">
                            <input type="checkbox" id="is_pinned" name="is_pinned" value="1"
                                   @checked(old('is_pinned', $article->is_pinned))>
                            <span>
                                <strong>置顶到首页</strong>
                                <small>置顶文章会排在最前，并优先成为首页头条</small>
                            </span>
                        </label>

                        <div class="field" style="margin-top:14px">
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
                            <div style="margin-top:8px">
                                草稿预览：
                                @if($article->previewUrl())
                                    <a href="{{ $article->previewUrl() }}" target="_blank" rel="noopener">打开预览链接</a>
                                @else
                                    <form method="POST" action="{{ route('admin.articles.preview-token', $article) }}">
                                        @csrf
                                        <button class="btn btn-sm" type="submit">生成预览链接</button>
                                    </form>
                                @endif
                            </div>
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

@push('scripts')
    <script src="{{ asset('vendor/quill/quill.js') }}"></script>
    <script>
        (function () {
            var uploadUrl = @json(route('admin.media.store'));
            var csrf = document.querySelector('meta[name="csrf-token"]').content;
            var textarea = document.getElementById('content');
            var form = document.getElementById('article-form');

            function upload(file) {
                var body = new FormData();
                body.append('file', file);

                return fetch(uploadUrl, {
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    body: body
                }).then(function (res) {
                    return res.json().catch(function () { return {}; }).then(function (data) {
                        if (!res.ok) throw new Error(data.message || '上传失败（' + res.status + '）');
                        return data;
                    });
                });
            }

            // ---------- 富文本 ----------
            var initial = textarea.value || '';
            var quill = new Quill('#editor', {
                theme: 'snow',
                placeholder: '在这里写正文…',
                modules: {
                    toolbar: {
                        container: '#editor-toolbar',
                        handlers: {image: pickImage}
                    }
                }
            });

            if (initial.trim() !== '') {
                if (/<[a-z][\s\S]*>/i.test(initial)) {
                    quill.clipboard.dangerouslyPasteHTML(initial);
                } else {
                    quill.setText(initial);
                }
            }

            function sync() {
                textarea.value = quill.getText().trim() === '' ? '' : quill.root.innerHTML;
            }

            function pickImage() {
                document.getElementById('editor-image').click();
            }

            var editorImage = document.getElementById('editor-image');

            editorImage.addEventListener('change', function () {
                var file = editorImage.files && editorImage.files[0];
                if (!file) return;

                var range = quill.getSelection(true) || {index: quill.getLength()};
                editorImage.value = '';

                upload(file).then(function (data) {
                    // 用 api 源插入，避免编辑器只读状态下被忽略
                    quill.insertEmbed(range.index, 'image', data.url, 'api');
                    quill.setSelection(range.index + 1, 0, 'silent');
                }).catch(function (err) {
                    alert(err.message);
                }).finally(function () {
                    sync();
                });
            });

            // 方便自动化测试与调试时直接操作编辑器实例
            window.__quill = quill;

            // 粘贴/拖拽进来的 base64 图自动转存服务端，避免正文里塞几百 KB 字符串
            var uploading = false;

            function harvestBase64() {
                if (uploading) return;

                var ops = quill.getContents().ops || [];
                var index = 0;
                var found = [];

                ops.forEach(function (op) {
                    if (typeof op.insert === 'string') {
                        index += op.insert.length;
                    } else if (op.insert && typeof op.insert === 'object') {
                        if (typeof op.insert.image === 'string' && op.insert.image.indexOf('data:') === 0) {
                            found.push({index: index, src: op.insert.image});
                        }
                        index += 1;
                    }
                });

                if (!found.length) return;

                uploading = true;

                Promise.all(found.slice().reverse().map(function (item) {
                    return fetch(item.src)
                        .then(function (res) { return res.blob(); })
                        .then(function (blob) {
                            return upload(new File([blob], 'pasted.png', {type: blob.type || 'image/png'}));
                        })
                        .then(function (data) {
                            quill.deleteText(item.index, 1, 'silent');
                            quill.insertEmbed(item.index, 'image', data.url, 'silent');
                        })
                        .catch(function () {
                            quill.deleteText(item.index, 1, 'silent');
                        });
                })).finally(function () {
                    uploading = false;
                    sync();
                });
            }

            quill.on('text-change', function () {
                sync();
                harvestBase64();
            });

            quill.root.addEventListener('paste', function () {
                setTimeout(harvestBase64, 60);
            });

            // ---------- 封面上传 ----------
            var coverField = document.getElementById('cover_image');
            var coverFile = document.getElementById('cover-file');
            var previewWrap = document.getElementById('cover-preview-wrap');
            var preview = document.getElementById('cover-preview');
            var emptyBox = document.getElementById('cover-empty');
            var progress = document.getElementById('cover-progress');
            var dropZone = document.getElementById('cover-drop');

            function showPreview(thumb, full) {
                preview.src = thumb || full;
                previewWrap.hidden = false;
                emptyBox.hidden = true;
            }

            function sendCover(file) {
                if (!file) return;

                progress.hidden = false;

                upload(file).then(function (data) {
                    coverField.value = data.path;
                    showPreview(data.thumb_url, data.url);
                }).catch(function (err) {
                    alert(err.message);
                }).finally(function () {
                    progress.hidden = true;
                    coverFile.value = '';
                });
            }

            document.getElementById('cover-pick').addEventListener('click', function () { coverFile.click(); });
            document.getElementById('cover-replace').addEventListener('click', function () { coverFile.click(); });

            coverFile.addEventListener('change', function () {
                sendCover(coverFile.files && coverFile.files[0]);
            });

            document.getElementById('cover-remove').addEventListener('click', function () {
                coverField.value = '';
                preview.removeAttribute('src');
                previewWrap.hidden = true;
                emptyBox.hidden = false;
            });

            ['dragenter', 'dragover'].forEach(function (evt) {
                dropZone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropZone.classList.add('dragging');
                });
            });

            ['dragleave', 'drop'].forEach(function (evt) {
                dropZone.addEventListener(evt, function (e) {
                    e.preventDefault();
                    dropZone.classList.remove('dragging');
                });
            });

            dropZone.addEventListener('drop', function (e) {
                var file = e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0];
                if (file) sendCover(file);
            });

            // ---------- 提交前同步 ----------
            form.addEventListener('submit', function (e) {
                sync();

                if (quill.getText().trim().length < 10) {
                    e.preventDefault();
                    alert('正文至少需要 10 个字。');
                    quill.focus();
                }
            });
        })();

        // ---------- 发布时间快捷选择 ----------
        (function () {
            var input = document.getElementById('published_at');
            var box = document.querySelector('.quick-times');
            if (!input || !box) return;

            function pad(n) { return String(n).length < 2 ? '0' + n : String(n); }

            function fmt(d) {
                return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate())
                    + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes());
            }

            box.addEventListener('click', function (e) {
                var btn = e.target.closest('button[data-offset]');
                if (!btn) return;

                var value = btn.dataset.offset;
                var d = new Date();

                if (value === 'tomorrow9') {
                    d.setDate(d.getDate() + 1);
                    d.setHours(9, 0, 0, 0);
                } else {
                    d.setMinutes(d.getMinutes() + Number(value));
                }

                input.value = fmt(d);
                input.dispatchEvent(new Event('change'));
            });
        })();
    </script>
@endpush
