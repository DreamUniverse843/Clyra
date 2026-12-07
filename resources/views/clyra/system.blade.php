@php
    $sections = ['units'=>'单位管理','allocate'=>'评审调度','activity'=>'操作日志','settings'=>'系统设置'];
    $section = request()->query('section','units');
    abort_unless(is_string($section) && isset($sections[$section]),404);
@endphp
<x-clyra-layout :title="$sections[$section]">
@if($section==='units')
<div class="card-deck"><section id="units" class="card card-body"><h2>单位名册</h2>
@foreach($units as $u)<div>{{ $u->name }}</div>@endforeach
<form  method="post" action="{{ url('system/units') }}">@csrf<label class="form-group d-block">新单位名称<input class="form-control" name="name" required></label><button class="btn btn-primary">创建单位</button></form></section>
<section class="card card-body"><h2>赛事参与单位</h2><form  method="post" action="{{ url('system/participations') }}">@csrf
<label class="form-group d-block">赛事<select class="custom-select" name="competition_id">@foreach($competitions as $c)<option value="{{ $c->id }}" @selected(request()->integer('competition') === $c->id)>{{ $c->name }}</option>@endforeach</select></label>
<label class="form-group d-block">单位<select class="custom-select" name="unit_id">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
<label class="form-group d-block">身份<select class="custom-select" name="kind"><option value="school">参赛单位</option><option value="score">评审单位</option></select></label><button class="btn btn-primary">加入赛事</button></form></section></div>
@elseif($section==='allocate')
<section class="card card-body" id="allocate"><h2>作品归属与评审调度</h2>
@forelse($entries->concat($tasks) as $item)
@php($school=isset($item->title))
<form class="list-group-item d-flex justify-content-between flex-wrap" method="post" action="{{ url('system/allocate') }}">@csrf
<input type="hidden" name="{{ $school?'entry':'task' }}" value="{{ $item->id }}"><span>{{ $item->current_code }} · {{ $school?$item->title:'子任务 '.$item->number }}</span>
<label class="form-group d-block">承办单位<select class="custom-select" name="participation_id" required>@foreach($scopes->where('competition_id',$item->competition_id)->where('kind',$school?'school':'score') as $s)<option value="{{ $s->id }}">{{ $s->unit }}</option>@endforeach</select></label><button class="btn btn-primary">确认归属</button></form>
@empty<p>暂无待归属作品或任务。</p>@endforelse</section>
@elseif($section==='settings')
<section class="card card-body" id="settings"><h2>站点信息</h2><form  method="post" action="{{ url('system/settings') }}">@csrf<label class="form-group d-block">系统名称<input class="form-control" name="name" value="{{ $settings->name }}" required></label><label class="form-group d-block">系统时区<input class="form-control" name="timezone" value="{{ $settings->timezone }}" required></label><button class="btn btn-primary">保存设置</button></form></section>
@elseif($section==='activity')
<section class="card card-body" id="activity"><h2>最近操作</h2>@forelse($activity as $log)<div class="list-group-item d-flex justify-content-between flex-wrap"><span>{{ $log->email }} · {{ $log->action }}</span><time>{{ $log->created_at }}</time></div>@empty<p>暂无记录。</p>@endforelse<x-clyra-pages :items="$activity"/></section>
@endif
</x-clyra-layout>
