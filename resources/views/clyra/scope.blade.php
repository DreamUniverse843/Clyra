<x-clyra-layout :title="$record->unit"><p class="text-muted">{{ $record->competition }} · {{ $record->kind==='school'?'参赛单位':'评审单位' }}</p>
@if($record->kind==='school')
<section class="card card-body"><h2>登记作品</h2><form  method="post" action="{{ url('units/'.$record->id.'/entries') }}">@csrf
<label class="form-group d-block">作品名称<input class="form-control" name="title" required></label><label class="form-group d-block">匿名编号<input class="form-control" name="code" required></label><button class="btn btn-primary">登记作品</button></form></section>
<section class="card card-body"><h2>作品与材料</h2>@forelse($entries as $e)<div class="list-group-item d-flex justify-content-between flex-wrap"><span>{{ $e->title }} · {{ $e->current_code }} · {{ $e->files?'已交 '.$e->files.' 版':'待补材料' }}</span>
<form enctype="multipart/form-data" method="post" action="{{ url('units/'.$record->id.'/entries/'.$e->id.'/materials') }}">@csrf<input class="form-control" aria-label="评审材料" type="file" name="material" required><button class="btn btn-primary">提交材料</button></form></div>@empty<p>暂无作品。</p>@endforelse</section>
<section class="card card-body"><h2>材料提交记录</h2>@forelse($submissions as $m)<div class="list-group-item d-flex justify-content-between flex-wrap"><span>{{ $m->current_code }} · 文件版本 #{{ $m->id }}</span><time>{{ $m->created_at }}</time></div>@empty<p>暂无提交记录。</p>@endforelse</section>
@else
<section class="card card-body"><h2>任务分派</h2>@forelse($tasks as $t)
<div class="border-top py-2"><button class="btn btn-default" type="button" data-toggle="collapse" data-target="#task-{{ $t->id }}" aria-controls="task-{{ $t->id }}" aria-expanded="false">{{ $t->current_code }} · 子任务 {{ $t->number }} · {{ $t->total!==null?'已评分':($t->assignment?'待评分':'待分派') }}</button><div class="collapse pt-2" id="task-{{ $t->id }}">
<form  method="post" action="{{ url('units/'.$record->id.'/tasks/'.$t->id.'/assign') }}">@csrf
<input type="hidden" name="material_id" value="{{ $t->material }}"><label class="form-group d-block">本单位评审员<select class="custom-select" name="reviewer_id" required>@foreach($reviewers->whereNull('disabled_at')->unique('user_id') as $u)<option value="{{ $u->user_id }}">{{ $u->name }}</option>@endforeach</select></label>
<label class="form-group d-block">批次<input class="form-control" name="batch" value="01" required></label>
@if($t->assignment)<input type="hidden" name="replaces_assignment_id" value="{{ $t->assignment }}"><label class="form-group d-block">改派原因<input class="form-control" name="replacement_reason" required></label>@endif<button class="btn btn-primary">{{ $t->assignment?'改派':'发放' }}</button></form></div></div>
@empty<p>暂无分配到本单位的任务。</p>@endforelse</section>
<section class="card card-body"><h2>本单位评审员</h2>@foreach($reviewers as $u)<div class="list-group-item d-flex justify-content-between flex-wrap">{{ $u->name }} · {{ $u->email }}
@if(\App\Services\Delegation::has(auth()->user(),'ALL') || \App\Services\Delegation::grants(auth()->user())->where('id',$u->parent_id)->exists())
<form method="post" action="{{ url('grants/'.$u->id.'/revoke') }}">@csrf<button class="btn btn-default">撤销委托</button></form>@endif</div>@endforeach
<form  method="post" action="{{ url('grants') }}">@csrf<input type="hidden" name="role" value="SCORE"><input type="hidden" name="participation_id" value="{{ $record->id }}">
@include('clyra.user-fields')<button class="btn btn-primary">委托评审员</button></form></section>@endif
</x-clyra-layout>
