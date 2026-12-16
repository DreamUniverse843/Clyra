<x-clyra-layout :title="__('阅读站内信')" :parents="[__('站内信') => route('inbox')]">
    <x-panel :title="\App\Services\Communications::title($item)" class="card-outline card-info text-break">
        <div class="table-responsive">{!! \App\Services\Communications::render($item) !!}</div>
        <x-slot:footer>
            <span class="text-muted">{{ \App\Services\CompetitionSchedule::display($item->published_at) }}</span>
            <a class="btn btn-default btn-sm float-right" href="{{ route('inbox') }}">{{ __('返回收件箱') }}</a>
        </x-slot:footer>
    </x-panel>
</x-clyra-layout>
