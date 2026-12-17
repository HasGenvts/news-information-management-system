@if ($paginator->hasPages())
    <nav class="pagination" role="navigation" aria-label="分页">
        @if ($paginator->onFirstPage())
            <span class="page-item disabled"><span class="page-link">上一页</span></span>
        @else
            <span class="page-item"><a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">上一页</a></span>
        @endif

        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="page-item disabled"><span class="page-link">{{ $element }}</span></span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="page-item active"><span class="page-link">{{ $page }}</span></span>
                    @else
                        <span class="page-item"><a class="page-link" href="{{ $url }}">{{ $page }}</a></span>
                    @endif
                @endforeach
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <span class="page-item"><a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">下一页</a></span>
        @else
            <span class="page-item disabled"><span class="page-link">下一页</span></span>
        @endif
    </nav>
@endif