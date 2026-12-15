<x-setup-layout :title="[1 => '检查运行环境', 2 => '设置站点', 3 => '创建系统管理员'][$step]">
    <form method="post" class="form-horizontal">
        @csrf
        @if($step === 1)
            <table class="table mb-2">
                <tbody>
                    @foreach($checks as $label => $ok)
                        <tr><td>{{ $label }}</td><td class="text-right {{ $ok ? 'text-success' : 'text-error' }}">{{ $ok ? '就绪' : '需修复' }}</td></tr>
                    @endforeach
                </tbody>
            </table>
            <div class="form-group">
                <label class="form-label col-4" for="token">初始化凭据</label>
                <div class="col-8"><input class="form-input" type="password" id="token" name="token" required></div>
            </div>
            <p><small>在服务器运行 <code>php artisan clyra:setup-token</code> 获取凭据。</small></p>
        @elseif($step === 2)
            <div class="form-group">
                <label class="form-label col-4" for="name">系统名称</label>
                <div class="col-8"><input class="form-input" id="name" name="name" value="{{ old('name', 'Clyra') }}" required></div>
            </div>
            <div class="form-group">
                <label class="form-label col-4" for="timezone">系统时区</label>
                <div class="col-8"><input class="form-input" id="timezone" name="timezone" value="{{ old('timezone', 'Asia/Shanghai') }}" required></div>
            </div>
        @else
            <div class="form-group">
                <label class="form-label col-4" for="name">管理员姓名</label>
                <div class="col-8"><input class="form-input" id="name" name="name" value="{{ old('name') }}" required></div>
            </div>
            <div class="form-group">
                <label class="form-label col-4" for="email">登录邮箱</label>
                <div class="col-8"><input class="form-input" id="email" type="email" name="email" value="{{ old('email') }}" required></div>
            </div>
            <div class="form-group">
                <label class="form-label col-4" for="password">密码</label>
                <div class="col-8">
                    <input class="form-input" id="password" type="password" name="password" autocomplete="new-password" placeholder="至少 12 个字符" required minlength="12" maxlength="72">
                    <button type="button" class="btn btn-link" id="use-generated" data-password="{{ $suggestion }}">使用随机生成的密码</button>
                </div>
            </div>
            <output id="generated-value" class="toast toast-primary" aria-live="polite" hidden></output>
            <script defer src="{{ asset('clyra-setup.js') }}"></script>
            <div class="form-group">
                <label class="form-label col-4" for="confirm">确认密码</label>
                <div class="col-8"><input class="form-input" id="confirm" type="password" name="password_confirmation" autocomplete="new-password" required minlength="12" maxlength="72"></div>
            </div>
        @endif
        <p class="step"><button class="btn btn-primary">{{ $step === 3 ? '完成初始化' : '下一步' }}</button></p>
    </form>
</x-setup-layout>
