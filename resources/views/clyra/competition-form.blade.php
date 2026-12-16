@php
    $parents = [__('竞赛管理') => route('manage.competitions')];
    if ($competition) {
        $parents[$competition->name] = route('manage.competition', $competition->id);
    }
@endphp
<x-clyra-layout :title="$competition ? __('编辑竞赛') : __('创建比赛')" :parents="$parents">
    <form method="post" action="{{ $competition ? route('manage.competitions.update', $competition->id) : route('manage.competitions.store') }}">
        @csrf
        @if($competition) @method('PATCH') @endif
        <div class="row">
            <div class="col-md-6">
                <x-panel title="{{ __('基本信息') }}" class="card-primary">
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="name">{{ __('比赛名称') }}</label>
                        <div class="col-sm-8"><input class="form-control" id="name" name="name" value="{{ old('name', $competition?->name) }}" maxlength="255" required></div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="edition">{{ __('届次') }}</label>
                        <div class="col-sm-8"><input class="form-control" id="edition" name="edition" maxlength="100" value="{{ old('edition', $competition?->edition) }}"></div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="phase">{{ __('赛事状态') }}</label>
                        <div class="col-sm-8">
                            <select class="form-control" id="phase" name="phase">
                                @foreach(\App\Services\CompetitionSchedule::PHASES as $code => $label)
                                    <option value="{{ $code }}" @selected(old('phase', $competition?->phase ?? 'draft') === $code)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="registration_mode">{{ __('报名方式') }}</label>
                        <div class="col-sm-8">
                            <select class="custom-select" name="registration_mode" id="registration_mode">
                                @foreach(\App\Services\Registration::MODES as $value => $label)
                                    <option value="{{ $value }}" @selected(old('registration_mode', $competition?->registration_mode ?? 'both') === $value)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="manager_id">{{ __('竞赛管理员 UID') }}</label>
                        <div class="col-sm-8">
                            <input class="form-control" type="number" min="1" name="manager_id" id="manager_id" value="{{ old('manager_id', $competition?->manager_id) }}">
                            <small class="form-text text-muted">{{ __('选填。该用户可在工作台管理本场个人报名口令并审核个人作品。') }}</small>
                        </div>
                    </div>
                    @foreach(['starts_at' => __('起始时间'), 'ends_at' => __('结束时间')] as $field => $label)
                        <div class="form-group row">
                            <label class="col-sm-4 col-form-label" for="{{ $field }}">{{ $label }}</label>
                            <div class="col-sm-8">
                                <input class="form-control" id="{{ $field }}" type="datetime-local" name="{{ $field }}" value="{{ old($field, \App\Services\CompetitionSchedule::display($competition?->$field, 'Y-m-d\TH:i')) }}">
                            </div>
                        </div>
                    @endforeach
                    <small class="text-muted">{{ __('时区') }} {{ config('app.timezone') }}{{ __('。起止时间可一起留空，填写时结束时间须晚于起始时间。') }}
                        {{ __('选手仅能在报名中且符合起止时间时投稿或重交。') }}</small>
                    @if($competition)
                        <x-slot:footer><button class="btn btn-primary">{{ __('保存竞赛') }}</button></x-slot:footer>
                    @endif
                </x-panel>
            </div>
            @unless($competition)
                <div class="col-md-6">
                    <x-panel title="{{ __('评分设置') }}" class="card-info">
                        <div class="form-group">
                            <label for="required_tasks">{{ __('每件作品应评分任务数') }}</label>
                            <input class="form-control" type="number" id="required_tasks" name="required_tasks" value="{{ old('required_tasks', 2) }}" min="1" max="20" required>
                        </div>
                        <div id="rubric-rows">
                            @foreach(old('rubric', [['label' => __('内容'), 'max' => 60], ['label' => __('形式'), 'max' => 40]]) as $index => $dimension)
                                @include('clyra.rubric-row')
                            @endforeach
                        </div>
                        <button id="add-dimension" class="btn btn-default" type="button"><i class="fas fa-plus mr-1"></i>{{ __('添加维度') }}</button>
                        <x-slot:footer><button class="btn btn-primary">{{ __('创建比赛') }}</button></x-slot:footer>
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
