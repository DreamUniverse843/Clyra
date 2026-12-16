<x-clyra-layout title="{{ __('工作台') }}">
    @include('clyra.shared.announcement')
    @if($all)
        <div class="row">
            <div class="col-md-6">
                <div class="row">
                    <div class="col-md-6">
                        <div class="small-box bg-info">
                            <div class="inner"><h3>{{ $overview['users'] }}</h3><p>{{ __('用户总数') }}</p></div>
                            <div class="icon"><i class="fas fa-users"></i></div>
                            <a class="small-box-footer" href="{{ route('system.users') }}">{{ __('用户管理') }} <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-green">
                            <div class="inner"><h3>{{ $overview['competitions'] }}</h3><p>{{ __('竞赛总数') }}</p></div>
                            <div class="icon"><i class="fas fa-trophy"></i></div>
                            <a class="small-box-footer" href="{{ route('manage.competitions') }}">{{ __('竞赛管理') }} <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-purple">
                            <div class="inner"><h3>{{ $overview['missing'] }}</h3><p>{{ __('待补材料') }}</p></div>
                            <div class="icon"><i class="fas fa-file"></i></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-yellow">
                            <div class="inner"><h3>{{ $overview['unassigned'] }}</h3><p>{{ __('待分派子任务') }}</p></div>
                            <div class="icon"><i class="fas fa-tasks"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <x-panel title="{{ __('竞赛概览') }}" class="card-primary" flush>
                    @if($recentCompetitions->isEmpty())
                        <div class="p-3 text-center"><a class="btn btn-primary" href="{{ route('manage.competitions.new') }}">{{ __('创建比赛') }}</a></div>
                    @else
                        <table class="table table-striped">
                            <thead><tr><th>{{ __('竞赛') }}</th><th>{{ __('状态') }}</th><th>{{ __('结束时间') }}</th></tr></thead>
                            <tbody>
                                @foreach($recentCompetitions as $competition)
                                    <tr>
                                        <td><a href="{{ route('manage.competition', $competition->id) }}">{{ $competition->name }}</a></td>
                                        <td>{{ __(\App\Services\CompetitionSchedule::PHASES[$competition->phase]) }}</td>
                                        <td>{{ \App\Services\CompetitionSchedule::display($competition->ends_at) ?: __('待安排') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    <x-slot:footer>
                        {{ __('已完成评分') }} {{ $overview['completed'] }}
                        <a class="float-right" href="{{ route('system.results') }}">{{ __('成绩汇总') }} <i class="fas fa-arrow-circle-right"></i></a>
                    </x-slot:footer>
                </x-panel>
            </div>
        </div>
    @endif
    @if($contestant)
        @include('clyra.registration.dashboard')
    @endif
    @foreach($managed as $competition)
        @include('clyra.registration.code', ['registration' => $competition->registration, 'eventId' => $competition->id, 'school' => null, 'eventName' => $competition->name])
    @endforeach
    @if($grants->contains('role', 'SCORE'))
        <x-panel title="{{ __('个人评审') }}" class="card-primary">
            <a class="btn btn-primary" href="{{ route('review.assignments') }}">{{ __('我的匿名任务') }}</a>
        </x-panel>
    @endif
    @if($scopes->isNotEmpty())
        <x-panel title="{{ __('单位工作区') }}" id="units" flush>
            <table class="table table-striped">
                <thead><tr><th>{{ __('赛事') }}</th><th>{{ __('单位') }}</th><th>{{ __('身份') }}</th><th>{{ __('操作') }}</th></tr></thead>
                <tbody>
                    @foreach($scopes as $scope)
                        <tr>
                            <td>{{ $scope->competition }}</td><td>{{ $scope->unit }}</td>
                            <td>{{ $scope->kind === 'school' ? __('参赛单位') : __('评审单位') }}</td>
                            <td><a class="btn btn-default btn-sm text-nowrap" href="{{ route('workspace.unit', $scope->id) }}">{{ $scope->kind === 'school' ? __('管理作品与材料') : __('管理评审与分派') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-panel>
    @endif
</x-clyra-layout>
