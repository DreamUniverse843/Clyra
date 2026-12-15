<x-clyra-layout :title="$competition->name" :parents="['竞赛管理' => route('manage.competitions')]">
    @if($summary = session('task_summary'))
        <div class="callout callout-info" role="status">
            <strong>{{ session('preview_only') ? '预览结果' : '生成结果' }}</strong>
            可送审 {{ $summary['eligible_entries'] }} 件 · 应有 {{ $summary['required'] }} 个 · 原有 {{ $summary['existing'] }} 个 · {{ session('preview_only') ? '待生成 '.$summary['to_generate'] : '已生成 '.$summary['generated'] }} 个
            @if($summary['blocked_entries'])
                <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#blocked-entries" aria-controls="blocked-entries" aria-expanded="false">缺评审文件 · {{ count($summary['blocked_entries']) }} 件</button>
                <div id="blocked-entries" class="collapse pt-2">{{ implode('、', $summary['blocked_entries']) }}</div>
            @endif
        </div>
    @endif
    <div class="row">
        <div class="col-md-6">
            <x-panel title="竞赛概览" class="card-primary">
                <x-slot:tools><a class="btn btn-tool" href="{{ route('manage.competitions.edit', $competition->id) }}" aria-label="编辑竞赛" title="编辑竞赛"><i class="fas fa-edit"></i></a></x-slot:tools>
                <dl class="row mb-0">
                    @if($competition->edition)<dt class="col-4">届次</dt><dd class="col-8">{{ $competition->edition }}</dd>@endif
                    <dt class="col-4">赛事状态</dt><dd class="col-8">{{ \App\Services\CompetitionSchedule::PHASES[$competition->phase] }}</dd>
                    <dt class="col-4">起始时间</dt><dd class="col-8">{{ \App\Services\CompetitionSchedule::display($competition->starts_at) ?: '待安排' }}</dd>
                    <dt class="col-4">结束时间</dt><dd class="col-8">{{ \App\Services\CompetitionSchedule::display($competition->ends_at) ?: '待安排' }}</dd>
                </dl>
                <x-slot:footer>
                    <a class="btn btn-default" href="{{ route('system', ['section' => 'allocate', 'competition' => $competition->id]) }}">评审调度</a>
                    <a class="btn btn-default" href="{{ route('system.results', ['competition' => $competition->id]) }}">成绩汇总</a>
                </x-slot:footer>
            </x-panel>
            <x-panel title="参与单位" id="units" flush>
                <div class="list-group list-group-flush">
                    @forelse($units as $unit)
                        <a class="list-group-item list-group-item-action" href="{{ route('workspace.unit', $unit->id) }}">
                            <span class="float-right text-muted">{{ $unit->kind === 'school' ? '参赛单位' : '评审单位' }}</span>{{ $unit->unit }}
                        </a>
                    @empty
                        <p class="text-center my-3">尚未添加参与单位。</p>
                    @endforelse
                </div>
                <x-slot:footer><a class="btn btn-primary" href="{{ route('system', ['section' => 'units', 'competition' => $competition->id]) }}">添加参与单位</a></x-slot:footer>
            </x-panel>
        </div>
        <div class="col-md-6">
            <x-panel title="评分设置" class="card-info" id="rules">
                <dl class="row">
                    @foreach($rubric as $dimension)
                        <dt class="col-6">{{ $dimension['label'] }}</dt><dd class="col-6">{{ $dimension['max'] }} 分</dd>
                    @endforeach
                </dl>
                <form method="post" action="{{ route('manage.task-count', $competition->id) }}">
                    @csrf
                    <label for="required_tasks">每件作品应评分任务数</label>
                    <div class="input-group">
                        <input class="form-control" type="number" id="required_tasks" name="required_tasks" min="1" max="20" value="{{ old('required_tasks', $competition->required_tasks) }}" required>
                        <div class="input-group-append"><button class="btn btn-default">保存</button></div>
                    </div>
                </form>
                <x-slot:footer>
                    <form method="post" action="{{ route('manage.tasks.generate', $competition->id) }}">
                        @csrf
                        <button class="btn btn-default" name="preview" value="1">预览</button>
                        <button class="btn btn-primary" name="preview" value="0">生成评分子任务</button>
                    </form>
                </x-slot:footer>
            </x-panel>
            <form method="post" action="{{ route('manage.entries.store', $competition->id) }}">
                @csrf
                <x-panel title="登记作品">
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="code">作品编号</label>
                        <div class="col-sm-8"><input class="form-control" id="code" name="code" value="{{ old('code') }}" maxlength="40" required></div>
                    </div>
                    <div class="form-group row mb-0">
                        <label class="col-sm-4 col-form-label" for="title">作品名称</label>
                        <div class="col-sm-8"><input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required></div>
                    </div>
                    <x-slot:footer><button class="btn btn-primary">登记作品</button></x-slot:footer>
                </x-panel>
            </form>
        </div>
    </div>
    <section class="card" id="entries">
        <div class="card-header"><h3 class="card-title">作品（{{ $entries->total() }}）</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped">
                <thead><tr><th>作品编号</th><th>作品名称</th><th>评分进度</th><th>操作</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->current_code }}</td><td>{{ $entry->title }}</td>
                            <td>{{ $entry->completed }} / {{ $competition->required_tasks }}</td>
                            <td><a class="btn btn-default btn-sm" href="{{ route('manage.entry', $entry->id) }}">查看作品</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">还没有登记作品。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-clyra-pages :items="$entries" />
    </section>
</x-clyra-layout>
