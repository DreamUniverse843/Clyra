<x-setup-layout :title="[1 => __('检查运行环境'), 2 => __('设置站点'), 3 => __('创建系统管理员')][$step]">
    <form method="post" class="form-horizontal">
        @csrf
        @if($step === 1)
            <table class="table mb-2">
                <tbody>
                    @foreach($checks as $label => $ok)
                        <tr><td>{{ $label }}</td><td class="text-right {{ $ok ? 'text-success' : 'text-error' }}">{{ $ok ? __('就绪') : __('需修复') }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <div class="form-group">
                <label class="form-label col-4" for="token">{{ __('初始化凭据') }}</label>
                <div class="col-8"><input class="form-input" type="password" id="token" name="token" required></div>
            </div>
            <p><small>{{ __('在服务器运行以下命令获取凭据。') }} <code>php artisan clyra:setup-token</code></small></p>
        @elseif($step === 2)
            <div class="form-group">
                <label class="form-label col-4" for="name">{{ __('系统名称') }}</label>
                <div class="col-8"><input class="form-input" id="name" name="name" value="{{ old('name', 'Clyra') }}" required></div>
            </div>
            <div class="form-group">
                <label class="form-label col-4" for="timezone">{{ __('系统时区') }}</label>
                <div class="col-8"><input class="form-input" id="timezone" name="timezone" value="{{ old('timezone', 'Asia/Shanghai') }}" required></div>
            </div>
        @else
            <div class="form-group">
                <label class="form-label col-4" for="name">{{ __('管理员姓名') }}</label>
                <div class="col-8"><input class="form-input" id="name" name="name" value="{{ old('name') }}" required></div>
            </div>
            <div class="form-group">
                <label class="form-label col-4" for="email">{{ __('登录邮箱') }}</label>
                <div class="col-8"><input class="form-input" id="email" type="email" name="email" value="{{ old('email') }}" required></div>
            </div>
            <div class="form-group">
                <label class="form-label col-4" for="password">{{ __('密码') }}</label>
                <div class="col-8">
                    <input class="form-input" id="password" type="password" name="password" autocomplete="new-password" placeholder="{{ __('至少 12 个字符') }}" required minlength="12" maxlength="72">
                    <button type="button" class="btn btn-link" id="use-generated" data-label="{{ __('请保存初始密码：') }}" data-password="{{ $suggestion }}">{{ __('使用随机生成的密码') }}</button>
                </div>
            </div>
            <output id="generated-value" class="toast toast-primary" aria-live="polite" hidden></output>
            <script defer src="{{ asset('clyra-setup.js') }}"></script>
            <div class="form-group">
                <label class="form-label col-4" for="confirm">{{ __('确认密码') }}</label>
                <div class="col-8"><input class="form-input" id="confirm" type="password" name="password_confirmation" autocomplete="new-password" required minlength="12" maxlength="72"></div>
            </div>
        @endif
        <p class="step"><button class="btn btn-primary">{{ $step === 3 ? __('完成初始化') : __('下一步') }}</button></p>
    </form>
</x-setup-layout>
