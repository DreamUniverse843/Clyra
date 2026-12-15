@php
    $parents = ['竞赛管理' => route('manage.competitions')];
    if ($competition) {
        $parents[$competition->name] = route('manage.competition', $competition->id);
    }
@endphp
<x-clyra-layout :title="$competition ? '编辑竞赛' : '创建比赛'" :parents="$parents">
    <form method="post" action="{{ $competition ? route('manage.competitions.update', $competition->id) : route('manage.competitions.store') }}">
        @csrf
        @if($competition) @method('PATCH') @endif
        <div class="row">
            <div class="col-md-6">
                <x-panel title="基本信息" class="card-primary">
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="name">比赛名称</label>
                        <div class="col-sm-8"><input class="form-control" id="name" name="name" value="{{ old('name', $competition?->name) }}" maxlength="255" required></div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="edition">届次</label>
                        <div class="col-sm-8"><input class="form-control" id="edition" name="edition" maxlength="100" value="{{ old('edition', $competition?->edition) }}"></div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="phase">赛事状态</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="phase" name="phase">
                                @foreach(\App\Services\CompetitionSchedule::PHASES as $code => $label)
                                    <option value="{{ $code }}" @selected(old('phase', $competition?->phase ?? 'draft') === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    @foreach(['starts_at' => '起始时间', 'ends_at' => '结束时间'] as $field => $label)
                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label" for="{{ $field }}">{{ $label }}</label>
                            <div class="col-sm-8">
                                <input class="form-control" id="{{ $field }}" type="datetime-local" name="{{ $field }}" value="{{ old($field, \App\Services\CompetitionSchedule::display($competition?->$field, 'Y-m-d\TH:i')) }}">
                            </div>
                        </div>
                    @endforeach
                    <small class="text-muted">时区 {{ config('app.timezone') }}。起止时间可一起留空，填写时结束时间须晚于起始时间。</small>
                    @if($competition)
                        <x-slot:footer><button class="btn btn-primary">保存竞赛</button></x-slot:footer>
                    @endif
                </x-panel>
            </div>
            @unless($competition)
                <div class="col-md-6">
                    <x-panel title="评分设置" class="card-info">
                        <div class="form-group">
                            <label for="required_tasks">每件作品应评分任务数</label>
                            <input class="form-control" type="number" id="required_tasks" name="required_tasks" value="{{ old('required_tasks', 2) }}" min="1" max="20" required>
                        </div>
                        <div id="rubric-rows">
                            @foreach(old('rubric', [['label' => '内容', 'max' => 60], ['label' => '形式', 'max' => 40]]) as $index => $dimension)
                                @include('clyra.rubric-row')
                            @endforeach
                        </div>
                        <button id="add-dimension" class="btn btn-default" type="button"><i class="fas fa-plus mr-1"></i>添加维度</button>
                        <x-slot:footer><button class="btn btn-primary">创建比赛</button></x-slot:footer>
                    </x-panel>
                </div>
            @endunless
        </div>
    </form>
    @unless($competition)
        <template id="rubric-template">@include('clyra.rubric-row', ['index' => 0, 'dimension' => []])</template>
        <script src="{{ asset('clyra-rubric.js') }}" defer></script>
    @endunless
</x-clyra-layout>
