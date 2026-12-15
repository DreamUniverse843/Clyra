<x-clyra-layout title="登录">
    <p class="login-box-msg">登录评审系统</p>
    <form method="post" action="{{ route('login') }}">
        @csrf
        <div class="input-group mb-3">
            <input class="form-control" type="email" name="email" placeholder="邮箱" aria-label="邮箱" value="{{ old('email') }}" autocomplete="username" required autofocus>
            <div class="input-group-append"><div class="input-group-text"><i class="fas fa-envelope"></i></div></div>
        </div>
        <div class="input-group mb-3">
            <input class="form-control" type="password" name="password" placeholder="密码" aria-label="密码" autocomplete="current-password" required>
            <div class="input-group-append"><div class="input-group-text"><i class="fas fa-lock"></i></div></div>
        </div>
        <button class="btn btn-primary btn-block">登录</button>
    </form>
</x-clyra-layout>
