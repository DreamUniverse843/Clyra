@php($footer = \App\Services\SiteFooter::render($footerValues ?? config('site'), $footerLocale ?? app()->getLocale()))
<div class="d-flex flex-wrap justify-content-between align-items-center text-break">
    <div class="mr-3">{{ $footer['text'] }}</div>
    @if($footer['credit']->isNotEmpty())
        <div>{{ $footer['credit'] }}</div>
    @endif
</div>
