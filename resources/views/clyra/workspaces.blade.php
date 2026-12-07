<x-clyra-layout title="工作台">
<h1>工作台</h1>@if($overview)<div class="metric-row">@foreach($overview as $label=>$value)<div class="panel"><span>{{ $label }}</span><strong>{{ $value }}</strong></div>@endforeach</div>@endif<div class="columns">
@if($all)<section class="panel"><h2>系统管理</h2><a class="button" href="{{ route('system') }}">单位与授权</a> <a class="button secondary" href="{{ route('manage.competitions') }}">管理赛事</a></section>@endif
@if($grants->contains('role','SCORE'))<section class="panel"><h2>评审工作台</h2><a href="{{ route('review.assignments') }}">打开我的匿名任务</a></section>@endif
@foreach($scopes as $scope)<section class="panel"><p class="muted">{{ $scope->competition }} · {{ $scope->kind==='school'?'参赛单位':'评审单位' }}</p><h2>{{ $scope->unit }}</h2><a href="{{ url('units/'.$scope->id) }}">{{ $scope->kind==='school'?'管理作品与材料':'管理评审与分派' }}</a></section>@endforeach
@if($grants->isEmpty())<p>当前账户暂无授权，请联系管理员。</p>@endif
</div></x-clyra-layout>
