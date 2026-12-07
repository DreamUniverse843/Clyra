<x-clyra-layout :title="$competition->name">
    <a class="d-inline-block mb-3" href="{{ route('manage.competitions') }}">← 竞赛管理</a>
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3"><a class="btn btn-primary" href="{{ route('manage.competitions.edit', $competition->id) }}">编辑竞赛</a></div>
    <section class="card card-body">
        <h2>竞赛概览</h2>
        <p><span class="badge badge-info">{{ \App\Services\CompetitionSchedule::PHASES[$competition->phase] }}</span> {{ $competition->edition }}</p>
        <p>起始时间 {{ \App\Services\CompetitionSchedule::display($competition->starts_at) ?: '待安排' }} · 结束时间 {{ \App\Services\CompetitionSchedule::display($competition->ends_at) ?: '待安排' }}</p>
        <nav class="nav nav-pills" aria-label="竞赛操作">
            <a class="nav-link" href="#units">参与单位</a><a class="nav-link" href="#entries">作品</a><a class="nav-link" href="#rules">评分规则</a>
            <a class="nav-link" href="{{ route('system', ['section' => 'allocate', 'competition' => $competition->id]) }}">评审调度</a>
            <a class="nav-link" href="{{ route('system.results', ['competition' => $competition->id]) }}">成绩汇总</a>
        </nav>
    </section>
    <section class="card card-body" id="units">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3"><h2>参与单位</h2><a href="{{ route('system', ['section' => 'units', 'competition' => $competition->id]) }}">添加参与单位</a></div>
        @forelse($units as $unit)
            <a class="list-group-item d-flex justify-content-between flex-wrap" href="{{ url('units/'.$unit->id) }}">{{ $unit->unit }} <span class="badge badge-info">{{ $unit->kind === 'school' ? '参赛单位' : '评审单位' }}</span></a>
        @empty
            <p class="text-muted">尚未添加参与单位。</p>
        @endforelse
    </section>
    <div class="card-deck">
        <section class="card card-body" id="rules">
            <h2>评分设置</h2>
            <div class="mb-3">
                @foreach ($rubric as $dimension)
                    <span class="badge badge-info">{{ $dimension['label'] }} · {{ $dimension['max'] }} 分</span>
                @endforeach
            </div>
            <form method="POST" action="{{ route('manage.task-count', $competition->id) }}" class="form-inline mb-3">
                @csrf
                <label class="form-group d-block">每件作品应评分任务数<input class="form-control" type="number" name="required_tasks" min="1" max="20" value="{{ old('required_tasks', $competition->required_tasks) }}" required></label>
                <button class="btn btn-default">保存</button>
            </form>
            <form method="POST" action="{{ route('manage.tasks.generate', $competition->id) }}" class="d-flex align-items-center flex-wrap">
                @csrf
                <button class="btn btn-default" name="preview" value="1">预览</button>
                <button class="btn btn-primary" name="preview" value="0">生成评分子任务</button>
            </form>
            @if ($summary = session('task_summary'))
                <div class="alert alert-info" role="status">
                    <strong>{{ session('preview_only') ? '预览结果' : '生成结果' }}</strong>
                    <p>可送审 {{ $summary['eligible_entries'] }} 件 · 应有 {{ $summary['required'] }} 个 · 原有 {{ $summary['existing'] }} 个 · {{ session('preview_only') ? '待生成 '.$summary['to_generate'] : '已生成 '.$summary['generated'] }} 个</p>
                    @if ($summary['blocked_entries'])
                        <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#blocked-entries" aria-controls="blocked-entries" aria-expanded="false">缺评审文件 · {{ count($summary['blocked_entries']) }} 件</button><div id="blocked-entries" class="collapse pt-2">{{ implode('、', $summary['blocked_entries']) }}</div>
                    @endif
                </div>
            @endif
        </section>
        <section class="card card-body">
            <h2>登记作品</h2>
            <form method="POST" action="{{ route('manage.entries.store', $competition->id) }}" >
                @csrf
                <label class="form-group d-block">作品编号<input class="form-control" name="code" value="{{ old('code') }}" maxlength="40" required></label>
                <label class="form-group d-block">作品名称<input class="form-control" name="title" value="{{ old('title') }}" maxlength="255" required></label>
                <button class="btn btn-primary">登记作品</button>
            </form>
        </section>
    </div>
    <section class="card card-body" id="entries">
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-3"><h2>作品</h2><span class="text-muted">{{ $entries->total() }} 件</span></div>
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr><th>作品编号</th><th>作品名称</th><th>评分进度</th><th>操作</th></tr></thead>
            <tbody>
            @forelse ($entries as $entry)
                <tr><td class="number">{{ $entry->current_code }}</td><td>{{ $entry->title }}</td>
                    <td><span class="badge {{ $entry->completed == $competition->required_tasks ? 'badge-success' : 'badge-secondary' }}">{{ $entry->completed }} / {{ $competition->required_tasks }}</span></td>
                    <td><a href="{{ route('manage.entry', $entry->id) }}">查看作品</a></td></tr>
            @empty
                <tr><td colspan="4" class="text-muted">还没有登记作品。</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-clyra-pages :items="$entries" />
    </section>
</x-clyra-layout>
