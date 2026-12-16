<x-clyra-layout :title="$competition->name" :parents="[__('竞赛管理') => route('manage.competitions')]">
    @if($summary = session('task_summary'))
        <div class="callout callout-info" role="status">
            <strong>{{ session('preview_only') ? __('预览结果') : __('生成结果') }}</strong>
            {{ __('可送审') }} {{ $summary['eligible_entries'] }} {{ __('· 应有') }} {{ $summary['required'] }} {{ __('· 原有') }} {{ $summary['existing'] }} · {{ session('preview_only') ? __('待生成 ').$summary['to_generate'] : __('已生成 ').$summary['generated'] }}
            @if($summary['blocked_entries'])
                <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#blocked-entries" aria-controls="blocked-entries" aria-expanded="false">{{ __('缺文件或未通过审核 ·') }} {{ count($summary['blocked_entries']) }}</button>
                <div id="blocked-entries" class="collapse pt-2">{{ implode(__('、'), $summary['blocked_entries']) }}</div>
            @endif
        </div>
    @endif
    <div class="row">
        <div class="col-md-6">
            <x-panel title="{{ __('竞赛概览') }}" class="card-primary">
                <x-slot:tools><a class="btn btn-tool" href="{{ route('manage.competitions.edit', $competition->id) }}" aria-label="{{ __('编辑竞赛') }}" title="{{ __('编辑竞赛') }}"><i class="fas fa-edit"></i></a></x-slot:tools>
                <dl class="row mb-0">
                    @if($competition->edition)<dt class="col-4">{{ __('届次') }}</dt><dd class="col-8">{{ $competition->edition }}</dd>@endif
                    <dt class="col-4">{{ __('赛事状态') }}</dt><dd class="col-8">{{ __(\App\Services\CompetitionSchedule::PHASES[$competition->phase]) }}</dd>
                    <dt class="col-4">{{ __('报名方式') }}</dt><dd class="col-8">{{ __(\App\Services\Registration::MODES[$competition->registration_mode]) }}</dd>
                    @if($competition->manager_id)<dt class="col-4">{{ __('竞赛管理员 UID') }}</dt><dd class="col-8">{{ $competition->manager_id }}</dd>@endif
                    <dt class="col-4">{{ __('起始时间') }}</dt><dd class="col-8">{{ \App\Services\CompetitionSchedule::display($competition->starts_at) ?: __('待安排') }}</dd>
                    <dt class="col-4">{{ __('结束时间') }}</dt><dd class="col-8">{{ \App\Services\CompetitionSchedule::display($competition->ends_at) ?: __('待安排') }}</dd>
                </dl>
                <x-slot:footer>
                    <a class="btn btn-default" href="{{ route('system', ['section' => 'allocate', 'competition' => $competition->id]) }}">{{ __('评审调度') }}</a>
                    <a class="btn btn-default" href="{{ route('system.results', ['competition' => $competition->id]) }}">{{ __('成绩汇总') }}</a>
                </x-slot:footer>
            </x-panel>
            @include('clyra.registration.code', ['eventId' => $competition->id, 'school' => null, 'eventName' => null])
            <x-panel title="{{ __('参与单位') }}" id="units" flush>
                <div class="list-group list-group-flush">
                    @forelse($units as $unit)
                        <a class="list-group-item list-group-item-action" href="{{ route('workspace.unit', $unit->id) }}">
                            <span class="float-right text-muted">{{ $unit->kind === 'school' ? __('参赛单位') : __('评审单位') }}</span>{{ $unit->unit }}
                        </a>
                    @empty
                        <p class="text-center my-3">{{ __('尚未添加参与单位。') }}</p>
                    @endforelse
                </div>
                <x-slot:footer><a class="btn btn-primary" href="{{ route('system', ['section' => 'units', 'competition' => $competition->id]) }}">{{ __('添加参与单位') }}</a></x-slot:footer>
            </x-panel>
        </div>
        <div class="col-md-6">
            <x-panel title="{{ __('评分设置') }}" class="card-info" id="rules">
                <dl class="row">
                    @foreach($rubric as $dimension)
                        <dt class="col-6">{{ $dimension['label'] }}</dt><dd class="col-6">{{ $dimension['max'] }} {{ __('分') }}</dd>
                    @endforeach
                </dl>
                <form method="post" action="{{ route('manage.task-count', $competition->id) }}">
                    @csrf
                    <label for="required_tasks">{{ __('每件作品应评分任务数') }}</label>
                    <div class="input-group">
                        <input class="form-control" type="number" id="required_tasks" name="required_tasks" min="1" max="20" value="{{ old('required_tasks', $competition->required_tasks) }}" required>
                        <div class="input-group-append"><button class="btn btn-default">{{ __('保存') }}</button></div>
                    </div>
                </form>
                <x-slot:footer>
                    <form method="post" action="{{ route('manage.tasks.generate', $competition->id) }}">
                        @csrf
                        <button class="btn btn-default" name="preview" value="1">{{ __('预览') }}</button>
                        <button class="btn btn-primary" name="preview" value="0">{{ __('生成评分子任务') }}</button>
                    </form>
                </x-slot:footer>
            </x-panel>
            <form method="post" action="{{ route('manage.entries.store', $competition->id) }}">
                @csrf
                <x-panel title="{{ __('登记作品') }}">
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="code">{{ __('作品编号') }}</label>
                        <div class="col-sm-8"><input class="form-control" id="code" name="code" value="{{ old('code') }}" maxlength="40" required></div>
                    </div>
                    <div class="form-group row mb-0">
                        <label class="col-sm-4 col-form-label" for="title">{{ __('作品名称') }}</label>
                        <div class="col-sm-8"><input class="form-control" id="title" name="title" value="{{ old('title') }}" maxlength="255" required></div>
                    </div>
                    <x-slot:footer><button class="btn btn-primary">{{ __('登记作品') }}</button></x-slot:footer>
                </x-panel>
            </form>
        </div>
    </div>
    <section class="card" id="entries">
        <div class="card-header"><h3 class="card-title">{{ __('作品（:count）', ['count' => $entries->total()]) }}</h3></div>
        <div class="card-body table-responsive p-0">
            <table class="table table-striped">
                <thead><tr><th>{{ __('作品编号') }}</th><th>{{ __('作品名称') }}</th><th>{{ __('评分进度') }}</th><th>{{ __('操作') }}</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->current_code }}</td><td>{{ $entry->title }}</td>
                            <td>{{ $entry->completed }} / {{ $competition->required_tasks }}</td>
                            <td><a class="btn btn-default btn-sm" href="{{ route('manage.entry', $entry->id) }}">{{ __('查看作品') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">{{ __('还没有登记作品。') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <x-clyra-pages :items="$entries" />
    </section>
</x-clyra-layout>
