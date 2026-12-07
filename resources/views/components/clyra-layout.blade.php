@props(['title'])
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('clyra.css') }}">
</head>
<body>
<header class="top">
    <div class="shell bar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="mark" aria-hidden="true">C</span> {{ config('app.name') }}</a>
        @auth
            @if($workspaceOptions->isNotEmpty())
            <details class="switcher"><summary>{{ $workspaceOptions->firstWhere('id',request()->route('scope'))?->competition ?? '切换工作区' }}</summary>
            <nav>@foreach($workspaceOptions as $option)<a href="{{ url('units/'.$option->id) }}">{{ $option->competition }} · {{ $option->unit }} · {{ $option->kind==='school'?'参赛':'评审' }}</a>@endforeach</nav></details>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="account">
                @csrf
                <span>{{ auth()->user()->name }}</span>
                <button class="quiet">退出</button>
            </form>
        @endauth
    </div>
</header>
<div @auth class="workspace-frame" @endauth>
@auth
<aside class="sidebar"><nav aria-label="工作区导航">
<a href="{{ route('workspaces') }}">工作台</a>
@if(\App\Services\Delegation::has(auth()->user(),'ALL'))
<strong>系统管理</strong><a href="{{ route('manage.competitions') }}">赛事管理</a><a href="{{ route('system') }}#units">单位管理</a><a href="{{ route('system') }}#grants">用户与授权</a><a href="{{ route('system') }}#allocate">评审调度</a><a href="{{ route('system.results') }}">成绩汇总</a><a href="{{ route('system') }}#activity">操作日志</a><a href="{{ route('system') }}#settings">系统设置</a>@endif
@if(\App\Services\Delegation::has(auth()->user(),'SCORE'))<strong>评审工作台</strong><a href="{{ route('review.assignments') }}">我的任务</a>@endif
</nav></aside>@endauth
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
</main></div>
</body>
</html>
