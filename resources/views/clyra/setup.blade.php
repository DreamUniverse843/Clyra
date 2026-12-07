<x-clyra-layout title="首次初始化">
<section class="panel setup"><p class="muted">首次初始化 · 第 {{ $step }} / 3 步</p>
<h1>{{ [1=>'检查运行环境',2=>'设置站点',3=>'创建系统管理员'][$step] }}</h1>
<form class="stack" method="POST">@csrf
@if($step===1)
@foreach($checks as $label=>$ok)<div class="list-row"><span>{{ $label }}</span><strong>{{ $ok ? '就绪' : '需修复' }}</strong></div>@endforeach
<label>初始化凭据<input type="password" name="token" required></label><p>在部署服务器运行 <code>php artisan clyra:setup-token</code> 获取凭据。</p>
@elseif($step===2)
<label>系统名称<input name="name" value="{{ old('name','Clyra') }}" required></label>
<label>系统时区<input name="timezone" value="{{ old('timezone','Asia/Shanghai') }}" required></label>
@else
<label>管理员姓名<input name="name" value="{{ old('name') }}" required></label><label>登录邮箱<input type="email" name="email" value="{{ old('email') }}" required></label>
<label>密码（至少 12 个字符）<input type="password" name="password" autocomplete="new-password" required minlength="12"></label><label>确认密码<input type="password" name="password_confirmation" autocomplete="new-password" required></label>
@endif
<button>{{ $step===3 ? '完成初始化并进入工作台' : '下一步' }}</button></form></section></x-clyra-layout>
