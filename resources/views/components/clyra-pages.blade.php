@props(['items'])
@if ($items->hasPages())
    <nav class="pages" aria-label="分页">
        @if ($items->previousPageUrl())<a class="button secondary" href="{{ $items->previousPageUrl() }}">上一页</a>@endif
        <span>第 {{ $items->currentPage() }} / {{ $items->lastPage() }} 页</span>
        @if ($items->nextPageUrl())<a class="button secondary" href="{{ $items->nextPageUrl() }}">下一页</a>@endif
    </nav>
@endif
