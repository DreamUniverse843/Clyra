<x-clyra-layout title="系统管理"><h1>系统管理</h1>
<div class="columns"><section id="units" class="panel"><h2>单位名册</h2>
@foreach($units as $u)<div>{{ $u->name }}</div>@endforeach
<form class="stack" method="post" action="{{ url('system/units') }}">@csrf<label>新单位名称<input name="name" required></label><button>创建单位</button></form></section>
<section class="panel"><h2>赛事参与单位</h2><form class="stack" method="post" action="{{ url('system/participations') }}">@csrf
<label>赛事<select name="competition_id">@foreach($competitions as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label>单位<select name="unit_id">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
<label>身份<select name="kind"><option value="school">参赛单位</option><option value="score">评审单位</option></select></label><button>加入赛事</button></form></section></div>
<section class="panel" id="grants"><h2>用户与授权</h2><form class="stack" method="post" action="{{ url('grants') }}">@csrf
@include('clyra.user-fields')
<label>角色<select name="role">@foreach(\App\Services\Delegation::LABELS as $code=>$name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</select></label>
<label>授权范围<select name="participation_id"><option value="">全系统</option>@foreach($scopes as $s)<option value="{{ $s->id }}">{{ $s->competition }} · {{ $s->unit }} · {{ $s->kind==='school'?'参赛':'评审' }}</option>@endforeach</select></label>
<button>授予角色</button></form></section>
<section class="panel" id="history"><h2>授权记录</h2>@foreach($grants as $g)<div class="list-row"><span>{{ $g->email }} · {{ \App\Services\Delegation::LABELS[$g->role] }} · {{ $scopes->firstWhere('id',$g->participation_id)?->unit ?? ($g->role==='ALL'?'全系统':'待归属') }} · {{ $g->created_at }}</span>
@if($g->revoked_at)<span>已撤销 {{ $g->revoked_at }}</span>@else<form method="post" action="{{ url('grants/'.$g->id.'/revoke') }}">@csrf<button class="secondary">撤销</button></form>@endif</div>@endforeach<x-clyra-pages :items="$grants"/></section>
<section class="panel" id="allocate"><h2>作品归属与评审调度</h2>
@forelse($entries->concat($tasks) as $item)
@php($school=isset($item->title))
<form class="list-row" method="post" action="{{ url('system/allocate') }}">@csrf
<input type="hidden" name="{{ $school?'entry':'task' }}" value="{{ $item->id }}"><span>{{ $item->current_code }} · {{ $school?$item->title:'子任务 '.$item->number }}</span>
<label>承办单位<select name="participation_id" required>@foreach($scopes->where('competition_id',$item->competition_id)->where('kind',$school?'school':'score') as $s)<option value="{{ $s->id }}">{{ $s->unit }}</option>@endforeach</select></label><button>确认归属</button></form>
@empty<p>暂无待归属作品或任务。</p>@endforelse</section>
<section class="panel" id="settings"><h2>系统设置</h2><form class="stack" method="post" action="{{ url('system/settings') }}">@csrf<label>系统名称<input name="name" value="{{ $settings->name }}" required></label><label>系统时区<input name="timezone" value="{{ $settings->timezone }}" required></label><button>保存设置</button></form></section>
<section class="panel" id="activity"><h2>操作日志</h2>@forelse($activity as $log)<div class="list-row"><span>{{ $log->email }} · {{ $log->action }}</span><time>{{ $log->created_at }}</time></div>@empty<p>暂无记录。</p>@endforelse<x-clyra-pages :items="$activity"/></section></x-clyra-layout>
