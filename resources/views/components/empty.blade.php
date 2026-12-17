@props(['title' => '这里还是空的', 'hint' => null, 'action' => null, 'actionLabel' => '刷新'])

{{-- 统一空态：标题 + 一句说明 + 可选主操作，避免每个表格各写一段秃文案 --}}
<div class="empty-state">
    <div class="empty-icon" aria-hidden="true">◌</div>
    <p class="empty-title">{{ $title }}</p>
    @if($hint)
        <p class="empty-hint">{{ $hint }}</p>
    @endif
    @if($action)
        <a class="btn btn-sm" href="{{ $action }}">{{ $actionLabel }}</a>
    @endif
</div>
