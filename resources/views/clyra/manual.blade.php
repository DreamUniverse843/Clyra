@php
    $keys = array_keys($chapters);
    $index = array_search($chapter, $keys, true);
    $current = $chapters[$chapter];
    $roles = \App\Services\Delegation::grants(auth()->user())->pluck('role');
@endphp
<x-clyra-layout :title="$current['title']" :parents="[__('操作手册') => route('manual')]">
    <div class="row">
        <aside class="col-lg-3">
            <x-panel title="{{ __('操作手册') }}" flush>
                <nav class="list-group list-group-flush">
                    @foreach($chapters as $slug => $item)
                        <a class="list-group-item list-group-item-action {{ $chapter === $slug ? 'active' : '' }}"
                           href="{{ route('manual', $slug) }}" @if($chapter === $slug) aria-current="page" @endif>{{ $item['title'] }}</a>
                    @endforeach
                </nav>
            </x-panel>
        </aside>
        <div class="col-lg-9">
            <x-panel title="{{ __('本页目录') }}">
                @foreach($current['sections'] as $anchor => $section)
                    <a class="d-block" href="#{{ $anchor }}">{{ $section['heading'] }}</a>
                @endforeach
            </x-panel>
            @foreach($current['sections'] as $anchor => $section)
                <x-panel :title="$section['heading']" :id="$anchor" class="card-outline card-primary">
                    <ol class="mb-0 pl-3">
                        @foreach($section['steps'] as $step)
                            <li class="mb-2">{{ $step }}</li>
                        @endforeach
                    </ol>
                </x-panel>
            @endforeach
            @if(!isset($current['role']) || $roles->contains($current['role']))
                <a class="btn btn-primary mb-3" href="{{ route($current['route']) }}">{{ $current['action'] }}</a>
            @endif
            <nav class="d-flex justify-content-between pb-4">
                @foreach([$index - 1, $index + 1] as $neighbor)
                    @isset($keys[$neighbor])
                        <a class="btn btn-default {{ $loop->last ? 'ml-auto' : '' }}" href="{{ route('manual', $keys[$neighbor]) }}">
                            {{ $loop->first ? '‹' : '' }} {{ $chapters[$keys[$neighbor]]['title'] }} {{ $loop->last ? '›' : '' }}
                        </a>
                    @endisset
                @endforeach
            </nav>
        </div>
    </div>
</x-clyra-layout>
