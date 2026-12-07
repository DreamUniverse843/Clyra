<x-clyra-layout title="竞赛管理">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <a class="btn btn-primary" href="{{ route('manage.competitions.new') }}">创建比赛</a>
    </div>
    <section class="card card-body">
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr><th>竞赛 / 届次</th><th>状态</th><th>起止时间</th><th>参赛 / 评审单位</th><th>作品</th><th>评分进度</th><th>操作</th></tr></thead>
            <tbody>
                @forelse($competitions as $competition)
                <tr>
                    <td><strong>{{ $competition->name }}</strong>@if($competition->edition)<br><small>{{ $competition->edition }}</small>@endif</td>
                    <td><span class="badge badge-info">{{ \App\Services\CompetitionSchedule::PHASES[$competition->phase] }}</span></td>
                    <td>@if($competition->starts_at)
                        <span class="text-nowrap">{{ \App\Services\CompetitionSchedule::display($competition->starts_at) }}</span><br>
                        <span class="text-nowrap">至 {{ \App\Services\CompetitionSchedule::display($competition->ends_at) }}</span>
                    @else <span class="text-muted">待安排</span> @endif</td>
                    <td>{{ $competition->school_count }} / {{ $competition->review_unit_count }}</td>
                    <td>{{ $competition->entry_count }}</td>
                    <td>{{ $competition->scored_count }} / {{ $competition->entry_count * $competition->required_tasks }}</td>
                    <td class="text-nowrap"><a href="{{ route('manage.competition', $competition->id) }}">进入管理</a> · <a href="{{ route('manage.competitions.edit', $competition->id) }}">编辑</a></td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-muted">尚无竞赛。</td></tr>
                @endforelse
            </tbody>
        </table></div>
        <x-clyra-pages :items="$competitions" />
    </section>
</x-clyra-layout>
