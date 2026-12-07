<x-clyra-layout title="登录">
    <section class="panel login">
        <h1>登录评审系统</h1>
        <form method="POST" action="{{ route('login') }}" class="stack">
            @csrf
            <label>邮箱<input type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus></label>
            <label>密码<input type="password" name="password" autocomplete="current-password" required></label>
            <button>登录</button>
        </form>
    </section>
</x-clyra-layout>
