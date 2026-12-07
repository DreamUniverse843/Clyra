<x-clyra-layout :title="$record->unit"><p class="muted">{{ $record->competition }} · {{ $record->kind==='school'?'参赛单位':'评审单位' }}</p><h1>{{ $record->unit }}</h1>
@if($record->kind==='school')
<section class="panel"><h2>登记作品</h2><form class="stack" method="post" action="{{ url('units/'.$record->id.'/entries') }}">@csrf
<label>作品名称<input name="title" required></label><label>匿名编号<input name="code" required></label><button>登记作品</button></form></section>
<section class="panel"><h2>作品与材料</h2>@forelse($entries as $e)<div class="list-row"><span>{{ $e->title }} · {{ $e->current_code }} · {{ $e->files?'已交 '.$e->files.' 版':'待补材料' }}</span>
<form enctype="multipart/form-data" method="post" action="{{ url('units/'.$record->id.'/entries/'.$e->id.'/materials') }}">@csrf<input aria-label="评审材料" type="file" name="material" required><button>提交材料</button></form></div>@empty<p>暂无作品。</p>@endforelse</section>
<section class="panel"><h2>材料提交记录</h2>@forelse($submissions as $m)<div class="list-row"><span>{{ $m->current_code }} · 文件版本 #{{ $m->id }}</span><time>{{ $m->created_at }}</time></div>@empty<p>暂无提交记录。</p>@endforelse</section>
@else
<section class="panel"><h2>任务分派</h2>@forelse($tasks as $t)
<details class="task"><summary>{{ $t->current_code }} · 子任务 {{ $t->number }} · {{ $t->total!==null?'已评分':($t->assignment?'待评分':'待分派') }}</summary>
<form class="stack" method="post" action="{{ url('units/'.$record->id.'/tasks/'.$t->id.'/assign') }}">@csrf
<input type="hidden" name="material_id" value="{{ $t->material }}"><label>本单位评审员<select name="reviewer_id" required>@foreach($reviewers->unique('user_id') as $u)<option value="{{ $u->user_id }}">{{ $u->name }}</option>@endforeach</select></label>
<label>批次<input name="batch" value="01" required></label>
@if($t->assignment)<input type="hidden" name="replaces_assignment_id" value="{{ $t->assignment }}"><label>改派原因<input name="replacement_reason" required></label>@endif<button>{{ $t->assignment?'改派':'发放' }}</button></form></details>
@empty<p>暂无分配到本单位的任务。</p>@endforelse</section>
<section class="panel"><h2>本单位评审员</h2>@foreach($reviewers as $u)<div class="list-row">{{ $u->name }} · {{ $u->email }}
@if(\App\Services\Delegation::has(auth()->user(),'ALL') || \App\Services\Delegation::grants(auth()->user())->where('id',$u->parent_id)->exists())
<form method="post" action="{{ url('grants/'.$u->id.'/revoke') }}">@csrf<button class="secondary">撤销委托</button></form>@endif</div>@endforeach
<form class="stack" method="post" action="{{ url('grants') }}">@csrf<input type="hidden" name="role" value="SCORE"><input type="hidden" name="participation_id" value="{{ $record->id }}">
@include('clyra.user-fields')<button>委托评审员</button></form></section>@endif
</x-clyra-layout>
