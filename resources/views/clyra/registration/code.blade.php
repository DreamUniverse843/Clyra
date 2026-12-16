@if($registration['available'] || ($registration['scope'] && !$school) || $registration['code'])
    <x-panel :title="($eventName ? $eventName.' · ' : '').($school ? __('集体报名口令') : __('个人报名口令'))" class="card-outline card-info">
        @if($registration['available'])
            <p>{{ $school ? __('请发给本单位选手。确认后，作品由本单位老师审核。') : __('请发给个人参赛选手。集体参赛请向所在单位领取口令。') }}</p>
        @else
            <p>{{ __('比赛当前不接受此类报名。') }}</p>
        @endif
        @php($target = route('registration.code', ['competition' => $eventId, 'school' => $school]))
        <div class="d-flex flex-wrap align-items-center">
            @if($registration['code'])
                <strong class="h4 mr-3 text-monospace" data-registration-code>{{ $registration['code'] }}</strong>
            @endif
            @if($registration['available'])
                <form method="post" action="{{ $target }}">
                    @csrf
                    <button class="btn btn-primary btn-sm mr-2 mb-2">{{ $registration['code'] ? __('更换口令') : __('生成报名口令') }}</button>
                </form>
            @endif
            @if($registration['code'])
                <form method="post" action="{{ $target }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-outline-danger btn-sm mb-2">{{ __('停用口令') }}</button>
                </form>
            @endif
        </div>
        @if($registration['code'])
            <small class="text-muted">{{ __('更换或停用后，原口令立即失效，已报名的选手不受影响。') }}</small>
        @endif
        @if(!$school && $registration['scope'])
            <x-slot:footer><a href="{{ route('workspace.unit', $registration['scope']) }}">{{ __('查看个人报名与作品') }} <i class="fas fa-arrow-circle-right"></i></a></x-slot:footer>
        @endif
    </x-panel>
@endif
