@props(['title'])
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} · Clyra</title>
    <link rel="stylesheet" href="{{ asset('clyra.css') }}">
</head>
<body>
<header class="top">
    <div class="shell bar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="mark" aria-hidden="true">C</span> Clyra</a>
        @auth
            <nav aria-label="主导航">
                <a href="{{ route(auth()->user()->role === 'admin' ? 'manage.competitions' : 'review.assignments') }}">
                    {{ auth()->user()->role === 'admin' ? '竞赛管理' : '我的评审' }}
                </a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="account">
                @csrf
                <span>{{ auth()->user()->name }}</span>
                <button class="quiet">退出</button>
            </form>
        @endauth
    </div>
</header>
<main class="shell content">
    @if (session('message'))
        <div class="notice" role="status">{{ session('message') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice error" role="alert">
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    {{ $slot }}
</main>
</body>
</html>
