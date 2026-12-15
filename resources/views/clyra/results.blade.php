<x-clyra-layout title="成绩汇总">
    <section class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-striped">
                <thead><tr><th>赛事</th><th>匿名编号</th><th>进度</th><th>平均分</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->name }}</td>
                            <td><a href="{{ route('manage.entry', $entry->id) }}">{{ $entry->current_code }}</a></td>
                            <td>{{ $entry->completed }} / {{ $entry->required_tasks }}</td>
                            <td>{{ $entry->completed == $entry->required_tasks ? round($entry->average, 2) : '待评齐' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">暂无作品。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-clyra-pages :items="$entries" />
    </section>
</x-clyra-layout>
