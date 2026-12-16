<x-clyra-layout title="{{ __('成绩汇总') }}">
    <section class="card">
        <div class="card-header"><a class="btn btn-default" href="{{ route('system.export', request()->only('competition')) }}">{{ __('导出匿名成绩 CSV') }}</a></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped">
                <thead><tr><th>{{ __('赛事') }}</th><th>{{ __('匿名编号') }}</th><th>{{ __('进度') }}</th><th>{{ __('平均分') }}</th><th>{{ __('发布状态') }}</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->name }}</td>
                            <td><a href="{{ route('manage.entry', $entry->id) }}">{{ $entry->current_code }}</a></td>
                            <td>{{ $entry->completed }} / {{ $entry->required_tasks }}</td>
                            <td>{{ $entry->completed == $entry->required_tasks ? round($entry->average, 2) : __('待评齐') }}</td>
                            <td>{{ $entry->published_at ? __('已发布') : __('未发布') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center">{{ __('暂无作品。') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-clyra-pages :items="$entries" />
    </section>
</x-clyra-layout>
