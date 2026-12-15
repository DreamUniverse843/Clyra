<x-clyra-layout title="工作台">
    @if($all)
        <div class="row">
            <div class="col-md-6">
                <div class="row">
                    <div class="col-md-6">
                        <div class="small-box bg-info">
                            <div class="inner"><h3>{{ $overview['用户总数'] }}</h3><p>用户总数</p></div>
                            <div class="icon"><i class="fas fa-users"></i></div>
                            <a class="small-box-footer" href="{{ route('system.users') }}">用户管理 <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-green">
                            <div class="inner"><h3>{{ $overview['竞赛总数'] }}</h3><p>竞赛总数</p></div>
                            <div class="icon"><i class="fas fa-trophy"></i></div>
                            <a class="small-box-footer" href="{{ route('manage.competitions') }}">竞赛管理 <i class="fas fa-arrow-circle-right"></i></a>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-purple">
                            <div class="inner"><h3>{{ $overview['待补材料'] }}</h3><p>待补材料</p></div>
                            <div class="icon"><i class="fas fa-file"></i></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="small-box bg-yellow">
                            <div class="inner"><h3>{{ $overview['待分派子任务'] }}</h3><p>待分派子任务</p></div>
                            <div class="icon"><i class="fas fa-tasks"></i></div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <x-panel title="竞赛概览" class="card-primary" flush>
                    @if($recentCompetitions->isEmpty())
                        <div class="p-3 text-center"><a class="btn btn-primary" href="{{ route('manage.competitions.new') }}">创建比赛</a></div>
                    @else
                        <table class="table table-striped">
                            <thead><tr><th>竞赛</th><th>状态</th><th>结束时间</th></tr></thead>
                            <tbody>
                                @foreach($recentCompetitions as $competition)
                                    <tr>
                                        <td><a href="{{ route('manage.competition', $competition->id) }}">{{ $competition->name }}</a></td>
                                        <td>{{ \App\Services\CompetitionSchedule::PHASES[$competition->phase] }}</td>
                                        <td>{{ \App\Services\CompetitionSchedule::display($competition->ends_at) ?: '待安排' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                    <x-slot:footer>
                        已完成评分 {{ $overview['已完成评分'] }} 次
                        <a class="float-right" href="{{ route('system.results') }}">成绩汇总 <i class="fas fa-arrow-circle-right"></i></a>
                    </x-slot:footer>
                </x-panel>
            </div>
        </div>
    @endif
    @if($grants->contains('role', 'SCORE'))
        <x-panel title="个人评审" class="card-primary">
            <a class="btn btn-primary" href="{{ route('review.assignments') }}">我的匿名任务</a>
        </x-panel>
    @endif
    @if($scopes->isNotEmpty())
        <x-panel title="单位工作区" id="units" flush>
            <table class="table table-striped">
                <thead><tr><th>赛事</th><th>单位</th><th>身份</th><th>操作</th></tr></thead>
                <tbody>
                    @foreach($scopes as $scope)
                        <tr>
                            <td>{{ $scope->competition }}</td><td>{{ $scope->unit }}</td>
                            <td>{{ $scope->kind === 'school' ? '参赛单位' : '评审单位' }}</td>
                            <td><a class="btn btn-default btn-sm text-nowrap" href="{{ route('workspace.unit', $scope->id) }}">{{ $scope->kind === 'school' ? '管理作品与材料' : '管理评审与分派' }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-panel>
    @endif
    @if($grants->isEmpty())<div class="alert alert-info">当前账户暂无授权，请联系管理员。</div>@endif
</x-clyra-layout>
