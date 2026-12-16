@php
    $sections = ['units' => __('单位管理'), 'allocate' => __('评审调度'), 'activity' => __('操作日志'), 'settings' => __('系统设置')];
    $section = request()->query('section', 'units');
    abort_unless(is_string($section) && isset($sections[$section]), 404);
@endphp
<x-clyra-layout :title="$sections[$section]">
    @if($section === 'units')
        <div class="row">
            <div class="col-md-6">
                <x-panel title="{{ __('单位名册') }}" class="card-primary" id="units" flush>
                    <ul class="list-group list-group-flush">
                        @forelse($units as $unit)
                            <li class="list-group-item">{{ $unit->name }}</li>
                        @empty
                            <li class="list-group-item text-center">{{ __('暂无单位。') }}</li>
                        @endforelse
                    </ul>
                    <x-slot:footer>
                        <form method="post" action="{{ url('system/units') }}" class="input-group">
                            @csrf
                            <input class="form-control" aria-label="{{ __('新单位名称') }}" placeholder="{{ __('新单位名称') }}" name="name" value="{{ old('name') }}" required>
                            <div class="input-group-append"><button class="btn btn-primary">{{ __('创建单位') }}</button></div>
                        </form>
                    </x-slot:footer>
                </x-panel>
            </div>
            <div class="col-md-6">
                <form method="post" action="{{ url('system/participations') }}">
                    @csrf
                    <x-panel title="{{ __('赛事参与单位') }}" class="card-info">
                        <div class="form-group">
                            <label for="competition">{{ __('赛事') }}</label>
                            <select class="form-control" name="competition_id" id="competition" required>
                                @foreach($competitions as $competition)
                                    <option value="{{ $competition->id }}" @selected(request()->integer('competition') === $competition->id)>{{ $competition->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="unit">{{ __('单位') }}</label>
                            <select class="form-control" name="unit_id" id="unit" required>
                                @foreach($units as $unit)<option value="{{ $unit->id }}">{{ $unit->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="kind">{{ __('身份') }}</label>
                            <select class="form-control" id="kind" name="kind"><option value="school">{{ __('参赛单位') }}</option><option value="score">{{ __('评审单位') }}</option></select>
                        </div>
                        <x-slot:footer><button class="btn btn-primary" @disabled($units->isEmpty() || $competitions->isEmpty())>{{ __('加入赛事') }}</button></x-slot:footer>
                    </x-panel>
                </form>
            </div>
        </div>
    @elseif($section === 'allocate')
        <x-panel title="{{ __('作品归属与评审调度') }}" id="allocate" flush>
            <table class="table table-striped">
                <thead><tr><th>{{ __('竞赛') }}</th><th>{{ __('匿名编号') }}</th><th>{{ __('作品 / 任务') }}</th><th>{{ __('承办单位') }}</th></tr></thead>
                <tbody>
                    @forelse($entries->concat($tasks) as $item)
                        @php
                            $school = isset($item->title);
                            $options = $scopes->where('competition_id', $item->competition_id)->where('kind', $school ? 'school' : 'score');
                        @endphp
                        <tr>
                            <td>{{ $competitions->firstWhere('id', $item->competition_id)?->name }}</td>
                            <td>{{ $item->current_code }}</td>
                            <td>{{ $school ? $item->title : __('子任务 ').$item->number }}</td>
                            <td>
                                @if($options->isEmpty())
                                    <a href="{{ route('system', ['section' => 'units', 'competition' => $item->competition_id]) }}">{{ $school ? __('添加参赛单位') : __('添加评审单位') }}</a>
                                @else
                                    <form class="input-group flex-nowrap" method="post" action="{{ url('system/allocate') }}">
                                        @csrf
                                        <input type="hidden" name="{{ $school ? 'entry' : 'task' }}" value="{{ $item->id }}">
                                        <select class="form-control" name="participation_id" aria-label="{{ __('承办单位') }}" required>
                                            @foreach($options as $scope)<option value="{{ $scope->id }}">{{ $scope->unit }}</option>@endforeach
                                        </select>
                                        <div class="input-group-append"><button class="btn btn-primary text-nowrap">{{ __('确认归属') }}</button></div>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">{{ __('暂无待归属作品或任务。') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-panel>
    @elseif($section === 'settings')
        @include('clyra.settings')
    @else
        <section class="card" id="activity">
            <div class="card-body table-responsive p-0">
                <table class="table table-striped">
                    <thead><tr><th>{{ __('操作者') }}</th><th>{{ __('操作') }}</th><th>{{ __('时间') }}</th></tr></thead>
                    <tbody>
                        @forelse($activity as $log)
                            <tr><td>{{ $log->email }}</td><td class="text-break">{{ str_replace('重置网页密码 · 账户 #', __('重置网页密码 · 账户 #'), $log->action) }}</td><td>{{ $log->created_at }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="text-center">{{ __('暂无记录。') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <x-clyra-pages :items="$activity" />
        </section>
    @endif
</x-clyra-layout>
