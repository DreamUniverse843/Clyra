<x-clyra-layout title="竞赛管理">
    <section class="card">
        <div class="card-header">
            <a class="btn btn-primary" href="{{ route('manage.competitions.new') }}"><i class="fas fa-plus mr-1"></i>创建比赛</a>
        </div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped">
                <thead><tr><th>竞赛 / 届次</th><th>状态</th><th>起始时间</th><th>结束时间</th><th>参赛 / 评审单位</th><th>作品</th><th>评分进度</th><th>操作</th></tr></thead>
                <tbody>
                    @forelse($competitions as $competition)
                        <tr>
                            <td>
                                <a href="{{ route('manage.competition', $competition->id) }}">{{ $competition->name }}</a>
                                @if($competition->edition)<small class="d-block text-muted">{{ $competition->edition }}</small>@endif
                            </td>
                            <td>{{ \App\Services\CompetitionSchedule::PHASES[$competition->phase] }}</td>
                            <td>{{ \App\Services\CompetitionSchedule::display($competition->starts_at) ?: '待安排' }}</td>
                            <td>{{ \App\Services\CompetitionSchedule::display($competition->ends_at) ?: '待安排' }}</td>
                            <td>{{ $competition->school_count }} / {{ $competition->review_unit_count }}</td>
                            <td>{{ $competition->entry_count }}</td>
                            <td>{{ $competition->scored_count }} / {{ $competition->entry_count * $competition->required_tasks }}</td>
                            <td class="text-nowrap">
                                <a class="btn btn-default btn-sm" href="{{ route('manage.competition', $competition->id) }}">管理</a>
                                <a class="btn btn-default btn-sm" href="{{ route('manage.competitions.edit', $competition->id) }}">编辑</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center">尚无竞赛。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-clyra-pages :items="$competitions" />
    </section>
</x-clyra-layout>
