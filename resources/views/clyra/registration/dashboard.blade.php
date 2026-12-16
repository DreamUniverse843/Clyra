<div class="row">
    @foreach([
        [__('已报名比赛'), $contestant['competitions'], 'info', 'trophy', '#my-competitions'],
        [__('已提交作品'), $contestant['entries'], 'success', 'file-alt', route('submissions')],
        [__('站内信'), $contestant['messages'], 'purple', 'envelope', route('inbox')],
    ] as [$label, $count, $color, $icon, $url])
        <div class="col-md-4">
            <a href="{{ $url }}" class="info-box text-reset">
                <span class="info-box-icon bg-{{ $color }}"><i class="fas fa-{{ $icon }}"></i></span>
                <div class="info-box-content">
                    <span class="info-box-text">{{ $label }}</span>
                    <span class="info-box-number">{{ $count }}</span>
                </div>
            </a>
        </div>
    @endforeach
</div>
<x-panel :title="__('我的比赛')" id="my-competitions" class="card-primary card-outline" flush>
    <x-slot:tools>
        <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#registration-modal">
            <i class="fas fa-plus mr-1"></i>{{ __('填写报名口令') }}
        </button>
    </x-slot:tools>
    @if($contestant['events']->isEmpty())
        <p class="text-center text-muted my-4">{{ __('还没有报名比赛。请向竞赛管理员或所在单位领取报名口令。') }}</p>
    @else
        <table class="table table-striped table-valign-middle">
            <thead><tr>
                <th>{{ __('比赛名称') }}</th><th>{{ __('报名身份') }}</th><th>{{ __('赛事状态') }}</th>
                <th>{{ __('结束时间') }}</th><th>{{ __('作品数') }}</th><th>{{ __('操作') }}</th>
            </tr></thead>
            <tbody>
                @foreach($contestant['events'] as $event)
                    @php($open = \App\Services\CompetitionSchedule::acceptsSubmissions($event))
                    <tr>
                        <td>{{ $event->competition }} @if($event->edition)<div class="small text-muted">{{ $event->edition }}</div>@endif</td>
                        <td>
                            @if($event->kind === 'school')
                                <span class="badge badge-info">{{ __('集体报名') }}</span> {{ $event->unit }}
                            @else
                                <span class="badge badge-secondary">{{ __('个人报名') }}</span>
                            @endif
                        </td>
                        <td>{{ \App\Services\CompetitionSchedule::status($event) }}</td>
                        <td>{{ \App\Services\CompetitionSchedule::display($event->ends_at) ?: __('不限') }}</td>
                        <td>{{ $contestant['counts']->get($event->id, 0) }}</td>
                        <td><a class="btn btn-sm btn-default text-nowrap" href="{{ route('submissions', ['scope' => $event->id]) }}">{{ $open ? __('提交作品') : __('我的作品') }}</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
    <x-slot:footer><a href="{{ route('submissions') }}">{{ __('我的作品') }} <i class="fas fa-arrow-circle-right"></i></a></x-slot:footer>
</x-panel>
@include('clyra.registration.modal')
