<x-clyra-layout :title="$competition ? '编辑竞赛' : '创建比赛'">
    <a class="d-inline-block mb-3" href="{{ $competition ? route('manage.competition', $competition->id) : route('manage.competitions') }}">← 返回</a>
    <section class="card card-body" >
            <form method="POST" action="{{ $competition ? route('manage.competitions.update', $competition->id) : route('manage.competitions.store') }}" >
                @csrf
                @if($competition) @method('PATCH') @endif
                <label class="form-group d-block">比赛名称<input class="form-control" name="name" value="{{ old('name', $competition?->name) }}" maxlength="255" required></label>
                <label class="form-group d-block">届次<input class="form-control" name="edition" maxlength="100" value="{{ old('edition', $competition?->edition) }}"></label>
                <label class="form-group d-block">赛事状态<select class="custom-select" name="phase">@foreach(\App\Services\CompetitionSchedule::PHASES as $code => $label)<option value="{{ $code }}" @selected(old('phase', $competition?->phase ?? 'draft') === $code)>{{ $label }}</option>@endforeach</select></label>
                <div>
                    <label class="form-group d-block">起始时间<input class="form-control" type="datetime-local" name="starts_at" value="{{ old('starts_at', \App\Services\CompetitionSchedule::display($competition?->starts_at, 'Y-m-d\TH:i')) }}"></label>
                    <label class="form-group d-block">结束时间<input class="form-control" type="datetime-local" name="ends_at" value="{{ old('ends_at', \App\Services\CompetitionSchedule::display($competition?->ends_at, 'Y-m-d\TH:i')) }}"></label>
                </div>
                <small>时区 {{ config('app.timezone') }}。起止时间可一起留空，填写时结束时间须晚于起始时间。</small>
                @unless($competition)
                <label class="form-group d-block">每件作品应评分任务数<input class="form-control" type="number" name="required_tasks" value="{{ old('required_tasks', 2) }}" min="1" max="20" required></label>
                <fieldset>
                    <legend>评分维度</legend>
                    <div id="rubric-rows" >
                        @foreach (old('rubric', [
                            ['key' => 'content', 'label' => '内容', 'max' => 60],
                            ['key' => 'form', 'label' => '形式', 'max' => 40],
                        ]) as $index => $dimension)
                            <div class="form-row align-items-end" data-rubric-row>
                                <label class="form-group col">名称<input class="form-control" name="rubric[{{ $index }}][label]" value="{{ $dimension['label'] ?? '' }}" maxlength="100" required></label>
                                <label class="form-group col">满分<input class="form-control" type="number" name="rubric[{{ $index }}][max]" value="{{ $dimension['max'] ?? '' }}" min="1" max="10000" required></label>
                                <button class="btn btn-default mb-3" type="button" data-remove>删除</button>
                            </div>
                        @endforeach
                    </div>
                    <button id="add-dimension" class="btn btn-default" type="button">添加维度</button>
                </fieldset>
                @endunless
                <button class="btn btn-primary">{{ $competition ? '保存竞赛' : '创建比赛' }}</button>
            </form>
    </section>
    @unless($competition)
    <template id="rubric-template">
        <div class="form-row align-items-end" data-rubric-row>
            <label class="form-group col">名称<input class="form-control" data-field="label" maxlength="100" required></label>
            <label class="form-group col">满分<input class="form-control" data-field="max" type="number" min="1" max="10000" required></label>
            <button class="btn btn-default mb-3" type="button" data-remove>删除</button>
        </div>
    </template>
    <script src="{{ asset('clyra-rubric.js') }}" defer></script>
    @endunless
</x-clyra-layout>
