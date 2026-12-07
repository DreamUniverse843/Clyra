<x-clyra-layout title="首次初始化">
    <section class="card card-outline card-primary">
        <div class="card-header"><h1 class="card-title">{{ [1=>'检查运行环境',2=>'设置站点',3=>'创建系统管理员'][$step] }}</h1></div>
        <div class="card-body">
            <ol class="list-inline" aria-label="初始化步骤">
                @foreach(['环境','站点','管理员','完成'] as $stage)
                    <li class="list-inline-item badge {{ $loop->iteration === $step ? 'badge-primary' : 'badge-light' }}" @if($loop->iteration === $step) aria-current="step" @endif>{{ $loop->iteration }}. {{ $stage }}</li>
                @endforeach
            </ol>
            <form method="post">
                @csrf
                @if($step===1)
                    <ul class="list-group mb-3">
                        @foreach($checks as $label=>$ok)
                            <li class="list-group-item d-flex justify-content-between">{{ $label }} <span class="badge {{ $ok ? 'badge-success' : 'badge-danger' }}">{{ $ok ? '就绪' : '需修复' }}</span></li>
                        @endforeach
                    </ul>
                    <label class="form-group d-block">初始化凭据<input class="form-control" type="password" name="token" required></label>
                    <p>在部署服务器运行 <code>php artisan clyra:setup-token</code> 获取凭据。</p>
                @elseif($step===2)
                    <label class="form-group d-block">系统名称<input class="form-control" name="name" value="{{ old('name','Clyra') }}" required></label>
                    <label class="form-group d-block">系统时区<input class="form-control" name="timezone" value="{{ old('timezone','Asia/Shanghai') }}" required></label>
                @else
                    <label class="form-group d-block">管理员姓名<input class="form-control" name="name" value="{{ old('name') }}" required></label>
                    <label class="form-group d-block">登录邮箱<input class="form-control" type="email" name="email" value="{{ old('email') }}" required></label>
                    <button type="button" class="btn btn-default mb-2" id="use-generated" data-password="{{ $suggestion }}">使用随机生成的密码</button>
                    <output id="generated-value" class="alert alert-info" aria-live="polite" hidden></output>
                    <script defer src="{{ asset('clyra-setup.js') }}"></script>
                    <label class="form-group d-block">密码（至少 12 个字符）<input class="form-control" type="password" name="password" autocomplete="new-password" required minlength="12"></label>
                    <label class="form-group d-block">确认密码<input class="form-control" type="password" name="password_confirmation" autocomplete="new-password" required minlength="12"></label>
                @endif
                <button class="btn btn-primary btn-block">{{ $step===3 ? '完成初始化并进入工作台' : '下一步' }}</button>
            </form>
        </div>
    </section>
</x-clyra-layout>
