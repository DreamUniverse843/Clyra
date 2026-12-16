<div class="form-group">
    <label for="email">{{ __('登录邮箱') }}</label>
    <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="off" required>
</div>
<div class="form-group">
    <label for="name">{{ __('新账户姓名') }}</label>
    <input class="form-control" id="name" name="name" maxlength="100" value="{{ old('name') }}">
</div>
<div class="form-group">
    <label for="password">{{ __('初始密码') }}</label>
    <input class="form-control" id="password" type="password" name="password" placeholder="{{ __('留空自动生成 16 位随机密码') }}" minlength="12" maxlength="72" autocomplete="new-password">
</div>
