<x-clyra-layout title="工作台">
    <h1>工作台</h1>
    @if($overview)
        <div class="metric-row">
            @foreach($overview as $label=>$value)
                <section class="small-box metric-{{ ['blue','teal','slate'][$loop->index] }}">
                    <div class="inner"><h2>{{ $label }}</h2><strong>{{ $value }}</strong></div>
                    <span class="metric-icon"><x-ui-icon :name="['file','allocate','check'][$loop->index]"/></span>
                </section>
            @endforeach
        </div>
    @endif
    <div class="columns">
        @if($all)
            <section class="card"><div class="card-header"><h2 class="card-title">赛事工作</h2></div><div class="card-body">
                @foreach([['cup','管理赛事',route('manage.competitions')],['allocate','评审调度',route('system',['section'=>'allocate'])],['chart','成绩汇总',route('system.results')]] as [$icon,$label,$url])
                    <a class="launch" href="{{ $url }}"><span class="icon-tile"><x-ui-icon :name="$icon"/></span>{{ $label }}<x-ui-icon name="arrow"/></a>
                @endforeach
            </div></section>
            <section class="card"><div class="card-header"><h2 class="card-title">系统管理</h2></div><div class="card-body">
                @foreach([['units','单位管理','units'],['users','用户与授权','grants'],['settings','系统设置','settings']] as [$icon,$label,$section])
                    <a class="launch" href="{{ route('system',['section'=>$section]) }}"><span class="icon-tile"><x-ui-icon :name="$icon"/></span>{{ $label }}<x-ui-icon name="arrow"/></a>
                @endforeach
            </div></section>
        @endif
        @if($grants->contains('role','SCORE'))
            <section class="card"><div class="card-header"><h2 class="card-title">评审工作台</h2></div><div class="card-body"><a class="launch" href="{{ route('review.assignments') }}"><span class="icon-tile"><x-ui-icon name="check"/></span>我的匿名任务<x-ui-icon name="arrow"/></a></div></section>
        @endif
        @foreach($scopes as $scope)
            <section class="card"><div class="card-header"><h2 class="card-title">{{ $scope->unit }}</h2></div><div class="card-body"><p class="muted">{{ $scope->competition }} · {{ $scope->kind==='school'?'参赛单位':'评审单位' }}</p><a href="{{ url('units/'.$scope->id) }}">{{ $scope->kind==='school'?'管理作品与材料':'管理评审与分派' }} →</a></div></section>
        @endforeach
        @if($grants->isEmpty())<p>当前账户暂无授权，请联系管理员。</p>@endif
    </div>
</x-clyra-layout>
