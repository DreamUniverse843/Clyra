@php
    $sections = ['units'=>'单位管理','grants'=>'用户与授权','allocate'=>'评审调度','activity'=>'操作日志','settings'=>'系统设置'];
    $section = request()->query('section','units');
    abort_unless(is_string($section) && isset($sections[$section]),404);
@endphp
<x-clyra-layout :title="$sections[$section]"><h1>{{ $sections[$section] }}</h1>
@if($section==='units')
<div class="columns"><section id="units" class="panel"><h2>单位名册</h2>
@foreach($units as $u)<div>{{ $u->name }}</div>@endforeach
<form class="stack" method="post" action="{{ url('system/units') }}">@csrf<label>新单位名称<input name="name" required></label><button>创建单位</button></form></section>
<section class="panel"><h2>赛事参与单位</h2><form class="stack" method="post" action="{{ url('system/participations') }}">@csrf
<label>赛事<select name="competition_id">@foreach($competitions as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
<label>单位<select name="unit_id">@foreach($units as $u)<option value="{{ $u->id }}">{{ $u->name }}</option>@endforeach</select></label>
<label>身份<select name="kind"><option value="school">参赛单位</option><option value="score">评审单位</option></select></label><button>加入赛事</button></form></section></div>
@elseif($section==='grants')
<section class="panel" id="grants"><h2>授予角色</h2><form class="stack" method="post" action="{{ url('grants') }}">@csrf
@include('clyra.user-fields')
<label>角色<select name="role" required><option value="">选择角色</option>@foreach(\App\Services\Delegation::LABELS as $code=>$name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</select></label>
<label>授权范围<select name="participation_id"><option value="">全系统</option>@foreach($scopes as $s)<option value="{{ $s->id }}">{{ $s->competition }} · {{ $s->unit }} · {{ $s->kind==='school'?'参赛':'评审' }}</option>@endforeach</select></label>
<button>授予角色</button></form></section>
<section class="panel"><h2>批量生成密码</h2>
<p>上传 UTF-8 CSV，表头为 <code>email,name</code>，每行一个账户。生成后下载含密码的结果表。</p>
<a href="{{ route('accounts.template') }}" download>下载 CSV 模板</a>
<form class="stack mt-3" method="post" enctype="multipart/form-data" action="{{ route('accounts.passwords') }}">@csrf
<label>账户名单<input type="file" name="file" accept=".csv,text/csv" required></label>
<label>生成长度<input type="number" min="12" max="32" name="length" value="16" required></label>
<small>使用大写字母、小写字母和数字，排除容易混淆的字符。</small>
<label>新账户角色<select name="role" required><option value="">选择角色</option>@foreach(\App\Services\Delegation::LABELS as $code=>$name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</select></label>
<label>授权范围<select name="participation_id"><option value="">全系统</option>@foreach($scopes as $s)<option value="{{ $s->id }}">{{ $s->competition }} · {{ $s->unit }} · {{ $s->kind==='school'?'参赛':'评审' }}</option>@endforeach</select></label>
<button name="operation" value="provision">开户并下载 CSV</button><small>已有账户仅追加选定授权，保留当前密码。</small>
</form>
<details class="task mt-3"><summary>重置已有账户的密码</summary>
<form class="stack mt-3" method="post" enctype="multipart/form-data" action="{{ route('accounts.passwords') }}">@csrf
<label>待重置账户名单<input type="file" name="file" accept=".csv,text/csv" required></label>
<label>生成长度<input type="number" min="12" max="32" name="length" value="16" required></label>
<p>提交后，名单中所有账户的旧密码立即失效。</p><button name="operation" value="reset">重置密码并下载 CSV</button>
</form></details></section>
<section class="panel" id="history"><h2>授权记录</h2>@foreach($grants as $g)<div class="list-row"><span>{{ $g->email }} · {{ \App\Services\Delegation::LABELS[$g->role] }} · {{ $scopes->firstWhere('id',$g->participation_id)?->unit ?? ($g->role==='ALL'?'全系统':'待归属') }} · {{ $g->created_at }}</span>
@if($g->revoked_at)<span>已撤销 {{ $g->revoked_at }}</span>@else<form method="post" action="{{ url('grants/'.$g->id.'/revoke') }}">@csrf<button class="secondary">撤销</button></form>@endif</div>@endforeach<x-clyra-pages :items="$grants"/></section>
@elseif($section==='allocate')
<section class="panel" id="allocate"><h2>作品归属与评审调度</h2>
@forelse($entries->concat($tasks) as $item)
@php($school=isset($item->title))
<form class="list-row" method="post" action="{{ url('system/allocate') }}">@csrf
<input type="hidden" name="{{ $school?'entry':'task' }}" value="{{ $item->id }}"><span>{{ $item->current_code }} · {{ $school?$item->title:'子任务 '.$item->number }}</span>
<label>承办单位<select name="participation_id" required>@foreach($scopes->where('competition_id',$item->competition_id)->where('kind',$school?'school':'score') as $s)<option value="{{ $s->id }}">{{ $s->unit }}</option>@endforeach</select></label><button>确认归属</button></form>
@empty<p>暂无待归属作品或任务。</p>@endforelse</section>
@elseif($section==='settings')
<section class="panel" id="settings"><h2>站点信息</h2><form class="stack" method="post" action="{{ url('system/settings') }}">@csrf<label>系统名称<input name="name" value="{{ $settings->name }}" required></label><label>系统时区<input name="timezone" value="{{ $settings->timezone }}" required></label><button>保存设置</button></form></section>
@elseif($section==='activity')
<section class="panel" id="activity"><h2>最近操作</h2>@forelse($activity as $log)<div class="list-row"><span>{{ $log->email }} · {{ $log->action }}</span><time>{{ $log->created_at }}</time></div>@empty<p>暂无记录。</p>@endforelse<x-clyra-pages :items="$activity"/></section>
@endif
</x-clyra-layout>
