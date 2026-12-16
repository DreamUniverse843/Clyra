@props(['items'])
@if($items->hasPages())
    <div class="card-footer clearfix">
        <nav class="float-right" aria-label="{{ __('分页') }}">
            <ul class="pagination flex-wrap mb-0">
                <li @class(['page-item', 'disabled' => $items->onFirstPage()])>
                    <a class="page-link" href="{{ $items->previousPageUrl() }}" aria-label="{{ __('上一页') }}" @if($items->onFirstPage()) tabindex="-1" aria-disabled="true" @endif>‹<span class="d-sm-none ml-1">{{ __('上一页') }}</span></a>
                </li>
                @foreach($items->onEachSide(1)->linkCollection()->slice(1, -1) as $link)
                    <li @class(['page-item d-none d-sm-block', 'active' => $link['active'], 'disabled' => !$link['url']])>
                        <a class="page-link" href="{{ $link['url'] }}" @if($link['active']) aria-current="page" @endif>{{ $link['label'] }}</a>
                    </li>
                @endforeach
                <li @class(['page-item', 'disabled' => !$items->hasMorePages()])>
                    <a class="page-link" href="{{ $items->nextPageUrl() }}" aria-label="{{ __('下一页') }}" @unless($items->hasMorePages()) tabindex="-1" aria-disabled="true" @endunless><span class="d-sm-none mr-1">{{ __('下一页') }}</span>›</a>
                </li>
            </ul>
        </nav>
    </div>
@endif
