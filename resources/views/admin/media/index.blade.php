@extends('layouts.admin')

@section('title', '媒体库')
@section('crumb', '后台 / 内容')
@section('heading', '媒体库')

@section('content')
    @push('scripts')
        <script>
            // 复制图片地址，方便贴到封面或正文
            window.copyMedia = function (btn) {
                var value = btn.dataset.copy;
                (navigator.clipboard ? navigator.clipboard.writeText(value) : Promise.reject())
                    .then(function () {
                        btn.textContent = '已复制';
                        setTimeout(function () { btn.textContent = '复制路径'; }, 1500);
                    })
                    .catch(function () {
                        btn.textContent = '复制失败';
                    });
            };
        </script>
    @endpush

    <section class="panel">
        <div class="toolbar">
            <form method="GET" action="{{ route('admin.media.index') }}">
                <input class="input" type="search" name="q" value="{{ $keyword }}" placeholder="按原始文件名搜索">
                <button class="btn btn-sm" type="submit">搜索</button>
                @if($keyword !== '')
                    <a class="btn btn-sm btn-ghost" href="{{ route('admin.media.index') }}">重置</a>
                @endif
            </form>
            <span style="margin-left:auto;font-size:12.5px;color:var(--muted)">
                共 {{ $totalCount }} 张 · 占用 {{ $totalSize >= 1048576 ? round($totalSize / 1048576, 1).' MB' : max(1, (int) round($totalSize / 1024)).' KB' }} · 新图请到文章编辑器里上传
            </span>
        </div>

        @if($media->isEmpty())
            <div class="panel-body empty">媒体库还是空的，去文章编辑器上传一张图片试试。</div>
        @else
            <div class="media-grid">
                @foreach($media as $item)
                    <figure class="media-card">
                        <a href="{{ $item->url }}" target="_blank" rel="noopener" class="media-thumb">
                            <img src="{{ $item->thumb_url }}" alt="{{ $item->original_name }}" loading="lazy">
                        </a>
                        <figcaption>
                            <div class="media-name" title="{{ $item->original_name }}">{{ $item->original_name ?: '未命名' }}</div>
                            <div class="media-meta">
                                {{ $item->width }}×{{ $item->height }} · {{ $item->size_text }}
                            </div>
                            <div class="media-meta">{{ $item->created_at->format('Y-m-d H:i') }} · {{ $item->user?->name ?? '系统' }}</div>
                            <div class="row-actions" style="margin-top:8px">
                                <button class="btn btn-sm btn-ghost" type="button" data-copy="{{ $item->path }}" onclick="copyMedia(this)">复制路径</button>
                                <form method="POST" action="{{ route('admin.media.destroy', $item) }}"
                                      onsubmit="return armConfirm(this.querySelector('button'))">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-danger" type="submit" data-arm-label="确认删除">删除</button>
                                </form>
                            </div>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        @endif

        <div class="panel-body">{{ $media->links() }}</div>
    </section>
@endsection
