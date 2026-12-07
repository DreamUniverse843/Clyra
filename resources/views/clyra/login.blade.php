<x-clyra-layout title="登录">
    <div class="card">
        <div class="card-body login-card-body">
            <p class="login-box-msg">登录评审系统</p>
            <form method="POST" action="{{ route('login') }}">
                @csrf
                <label class="form-group d-block">邮箱<input class="form-control" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
                <label class="form-group d-block">密码<input class="form-control" type="password" name="password" autocomplete="current-password" required></label>
                <button class="btn btn-primary btn-block">登录</button>
            </form>
        </div>
    </div>
</x-clyra-layout>
