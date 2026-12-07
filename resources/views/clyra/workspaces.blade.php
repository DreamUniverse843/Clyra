<x-clyra-layout title="工作台">
    @if($overview)
        <div class="row">
            @foreach($overview as $label => $value)
                <div class="col-sm-4"><div class="small-box {{ ['bg-info','bg-primary','bg-success'][$loop->index] }}">
                    <div class="inner"><h3>{{ $value }}</h3><p>{{ $label }}</p></div>
                </div></div>
            @endforeach
        </div>
    @endif
    <div class="row">
        @if($all)
            <div class="col-md-6"><section class="card">
                <div class="card-header"><h2 class="card-title">赛事管理</h2></div>
                <div class="list-group list-group-flush">
                    <a class="list-group-item list-group-item-action" href="{{ route('manage.competitions') }}">竞赛管理</a>
                    <a class="list-group-item list-group-item-action" href="{{ route('system',['section'=>'allocate']) }}">评审调度</a>
                    <a class="list-group-item list-group-item-action" href="{{ route('system.results') }}">成绩汇总</a>
                </div>
            </section></div>
            <div class="col-md-6"><section class="card">
                <div class="card-header"><h2 class="card-title">系统管理</h2></div>
                <div class="list-group list-group-flush">
                    <a class="list-group-item list-group-item-action" href="{{ route('system',['section'=>'units']) }}">单位管理</a>
                    <a class="list-group-item list-group-item-action" href="{{ route('system.users') }}">用户管理</a>
                    <a class="list-group-item list-group-item-action" href="{{ route('system',['section'=>'settings']) }}">系统设置</a>
                </div>
            </section></div>
        @endif
        @if($grants->contains('role','SCORE'))
            <div class="col-md-6"><section class="card">
                <div class="card-header"><h2 class="card-title">个人评审</h2></div>
                <div class="card-body"><a class="btn btn-primary" href="{{ route('review.assignments') }}">我的匿名任务</a></div>
            </section></div>
        @endif
        @foreach($scopes as $scope)
            <div class="col-md-6"><section class="card">
                <div class="card-header"><h2 class="card-title">{{ $scope->unit }}</h2></div>
                <div class="card-body"><p>{{ $scope->competition }} · {{ $scope->kind==='school'?'参赛单位':'评审单位' }}</p>
                    <a class="btn btn-default" href="{{ url('units/'.$scope->id) }}">{{ $scope->kind==='school'?'管理作品与材料':'管理评审与分派' }}</a>
                </div>
            </section></div>
        @endforeach
        @if($grants->isEmpty())<div class="col"><p class="alert alert-info">当前账户暂无授权，请联系管理员。</p></div>@endif
    </div>
</x-clyra-layout>
