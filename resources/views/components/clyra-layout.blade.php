@props(['title'])
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.light.min.css') }}">
    <link rel="stylesheet" href="{{ asset('clyra.css') }}">
    <script defer src="{{ asset('clyra-nav.js') }}"></script>
</head>
<body class="{{ auth()->check() ? 'hold-transition sidebar-mini layout-fixed' : 'login-page' }}">
@auth
<div class="wrapper">
    <header class="main-header navbar navbar-expand navbar-white navbar-light">
        <button type="button" id="nav-toggle" class="chrome-button" aria-label="切换导航" aria-controls="main-sidebar"><x-ui-icon name="menu"/></button>
        <nav class="crumb" aria-label="当前位置"><a href="{{ route('workspaces') }}">工作台</a>@if($title!=='工作台')<span>/</span>{{ $title }}@endif</nav>
        <div class="nav-account">
            @if($workspaceOptions->isNotEmpty())
            <details class="switcher"><summary>{{ $workspaceOptions->firstWhere('id',request()->route('scope'))?->competition ?? '切换工作区' }}</summary><nav>@foreach($workspaceOptions as $option)<a href="{{ url('units/'.$option->id) }}">{{ $option->competition }} · {{ $option->unit }} · {{ $option->kind==='school'?'参赛':'评审' }}</a>@endforeach</nav></details>
            @endif
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="chrome-button" title="退出登录"><x-ui-icon name="logout"/>退出</button></form>
        </div>
    </header>
    <aside id="main-sidebar" class="main-sidebar sidebar-dark-primary elevation-2">
        <a class="brand-link" href="{{ route('workspaces') }}"><span class="brand-symbol" aria-hidden="true">C</span><span class="brand-text">{{ config('app.name') }}</span></a>
        <div class="sidebar">
            <div class="user-panel d-flex align-items-center"><span class="avatar">{{ mb_substr(auth()->user()->name,0,1) }}</span><span>{{ auth()->user()->name }}</span></div>
            <nav aria-label="工作区导航"><ul class="nav nav-pills nav-sidebar flex-column">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('workspaces')?'active':'' }}" href="{{ route('workspaces') }}"><x-ui-icon name="home"/>工作台</a></li>
                @if(\App\Services\Delegation::has(auth()->user(),'ALL'))
                    <li class="nav-header">赛事管理</li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('manage.*')?'active':'' }}" href="{{ route('manage.competitions') }}"><x-ui-icon name="cup"/>竞赛管理</a></li>
                    @foreach(['allocate'=>['allocate','评审调度'],'results'=>['chart','成绩汇总'],'units'=>['units','单位管理'],'grants'=>['users','用户与授权'],'activity'=>['log','操作日志'],'settings'=>['settings','系统设置']] as $section=>[$icon,$label])
                        @if($section==='units')<li class="nav-header">系统管理</li>@endif
                        @php($active=$section==='results'?request()->routeIs('system.results'):(request()->routeIs('system') && request('section','units')===$section))
                        <li class="nav-item"><a class="nav-link {{ $active?'active':'' }}" @if($active) aria-current="page" @endif href="{{ $section==='results'?route('system.results'):route('system',['section'=>$section]) }}"><x-ui-icon :name="$icon"/>{{ $label }}</a></li>
                    @endforeach
                @endif
                @if(\App\Services\Delegation::has(auth()->user(),'SCORE'))
                    <li class="nav-header">个人评审</li><li class="nav-item"><a class="nav-link {{ request()->routeIs('review.*')?'active':'' }}" href="{{ route('review.assignments') }}"><x-ui-icon name="check"/>我的任务</a></li>
                @endif
            </ul></nav>
        </div>
    </aside>
    <button class="nav-scrim" id="nav-dismiss" aria-label="关闭导航"></button>
    <main class="content-wrapper"><div class="page-inner">
@else
<main class="guest-wrap"><div class="login-logo"><span class="brand-symbol" aria-hidden="true">C</span> {{ config('app.name') }}</div>
@endauth
    @if(session('message'))<div class="alert alert-success" role="status">{{ session('message') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    {{ $slot }}
@auth
    </div></main>
</div>
@else
</main>
@endauth
</body></html>
