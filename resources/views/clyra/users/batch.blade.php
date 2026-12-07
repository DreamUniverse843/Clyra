<x-clyra-layout title="批量账户操作">
<a class="d-inline-block mb-3" href="{{ route('system.users') }}">← 用户管理</a>
<section class="card card-body"><h2>批量生成密码</h2>
<p>上传 UTF-8 CSV，表头为 <code>email,name</code>，每行一个账户。生成后下载含密码的结果表。</p>
<a href="{{ route('accounts.template') }}" download>下载 CSV 模板</a>
<form class="mt-3" method="post" enctype="multipart/form-data" action="{{ route('accounts.passwords') }}">@csrf
<label class="form-group d-block">账户名单<input class="form-control-file" type="file" name="file" accept=".csv,text/csv" required></label>
<label class="form-group d-block">生成长度<input class="form-control" type="number" min="12" max="32" name="length" value="16" required></label>
<small>使用大写字母、小写字母和数字，排除容易混淆的字符。</small>
<label class="form-group d-block">新账户角色<select class="custom-select" name="role" required><option value="">选择角色</option>@foreach(\App\Services\Delegation::LABELS as $code=>$name)<option value="{{ $code }}">{{ $name }}</option>@endforeach</select></label>
<label class="form-group d-block">授权范围<select class="custom-select" name="participation_id"><option value="">全系统</option>@foreach($scopes as $s)<option value="{{ $s->id }}">{{ $s->competition }} · {{ $s->unit }} · {{ $s->kind==='school'?'参赛':'评审' }}</option>@endforeach</select></label>
<button class="btn btn-primary" name="operation" value="provision">开户并下载 CSV</button><small>已有账户仅追加选定授权，保留当前密码。</small>
</form>
<hr><section id="reset"><h2>重置已有账户的密码</h2>
<form class="mt-3" method="post" enctype="multipart/form-data" action="{{ route('accounts.passwords') }}">@csrf
<label class="form-group d-block">待重置账户名单<input class="form-control-file" type="file" name="file" accept=".csv,text/csv" required></label>
<label class="form-group d-block">生成长度<input class="form-control" type="number" min="12" max="32" name="length" value="16" required></label>
<p>提交后，名单中所有账户的旧密码立即失效。</p><button class="btn btn-primary" name="operation" value="reset">重置密码并下载 CSV</button>
</form></section></section>
</x-clyra-layout>
