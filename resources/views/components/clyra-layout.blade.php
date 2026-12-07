@props(['title', 'standalone' => false])
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.light.min.css') }}">
    @foreach (['jquery/jquery.min.js', 'bootstrap/bootstrap.bundle.min.js', 'adminlte/adminlte.js'] as $asset)
        <script defer src="{{ asset('vendor/'.$asset) }}"></script>
    @endforeach
</head>
<body class="{{ auth()->check() && !$standalone ? 'hold-transition sidebar-mini layout-fixed' : 'login-page' }}">
@if(auth()->check() && !$standalone)
<div class="wrapper">
    <header class="main-header navbar navbar-expand navbar-white navbar-light">
        <ul class="navbar-nav">
            <li class="nav-item"><button type="button" class="btn nav-link" data-widget="pushmenu" aria-label="切换导航"><x-ui-icon name="menu"/></button></li>
        </ul>
        <ul class="navbar-nav ml-auto">
            @if($workspaceOptions->isNotEmpty())
                <li class="nav-item dropdown">
                    <button type="button" class="btn nav-link dropdown-toggle" data-toggle="dropdown" aria-expanded="false">{{ $workspaceOptions->firstWhere('id', request()->route('scope'))?->competition ?? '切换工作区' }}</button>
                    <div class="dropdown-menu dropdown-menu-right">
                        @foreach($workspaceOptions as $option)
                            <a class="dropdown-item" href="{{ url('units/'.$option->id) }}">{{ $option->competition }} · {{ $option->unit }} · {{ $option->kind==='school'?'参赛':'评审' }}</a>
                        @endforeach
                    </div>
                </li>
            @endif
            <li class="nav-item">
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn nav-link">退出</button></form>
            </li>
        </ul>
    </header>
    <aside id="main-sidebar" class="main-sidebar sidebar-dark-primary elevation-2">
        <a class="brand-link" href="{{ route('workspaces') }}"><span class="brand-text font-weight-light">{{ config('app.name') }}</span></a>
        <div class="sidebar">
            <div class="user-panel mt-3 pb-3 mb-3 d-flex"><div class="info text-light">{{ auth()->user()->name }}</div></div>
            <nav aria-label="工作区导航"><ul class="nav nav-pills nav-sidebar flex-column">
                <li class="nav-item"><a class="nav-link {{ request()->routeIs('workspaces')?'active':'' }}" href="{{ route('workspaces') }}"><x-ui-icon name="home"/>工作台</a></li>
                @if(\App\Services\Delegation::has(auth()->user(),'ALL'))
                    <li class="nav-header">赛事管理</li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('manage.*')?'active':'' }}" href="{{ route('manage.competitions') }}"><x-ui-icon name="cup"/>竞赛管理</a></li>
                    @foreach(['allocate'=>['allocate','评审调度'],'results'=>['chart','成绩汇总'],'units'=>['units','单位管理'],'grants'=>['users','用户管理'],'activity'=>['log','操作日志'],'settings'=>['settings','系统设置']] as $section=>[$icon,$label])
                        @if($section==='units')<li class="nav-header">系统管理</li>@endif
                        @php($active=$section==='grants'?request()->routeIs('system.users','system.users.*'):($section==='results'?request()->routeIs('system.results'):(request()->routeIs('system') && request('section','units')===$section)))
                        <li class="nav-item"><a class="nav-link {{ $active?'active':'' }}" @if($active) aria-current="page" @endif href="{{ match($section){'results'=>route('system.results'),'grants'=>route('system.users'),default=>route('system',['section'=>$section])} }}"><x-ui-icon :name="$icon"/>{{ $label }}</a></li>
                    @endforeach
                @endif
                @if(\App\Services\Delegation::has(auth()->user(),'SCORE'))
                    <li class="nav-header">个人评审</li><li class="nav-item"><a class="nav-link {{ request()->routeIs('review.*')?'active':'' }}" href="{{ route('review.assignments') }}"><x-ui-icon name="check"/>我的任务</a></li>
                @endif
                @if($workspaceOptions->isNotEmpty())
                    <li class="nav-header">单位工作区</li>
                    @foreach($workspaceOptions as $option)
                        @php($active = request()->routeIs('workspace.unit') && (int) request()->route('scope') === (int) $option->id)
                        <li class="nav-item"><a @class(['nav-link', 'active' => $active]) href="{{ route('workspace.unit', $option->id) }}" @if($active) aria-current="page" @endif>
                            <x-ui-icon name="units"/><p>{{ $option->unit }} · {{ $option->kind === 'school' ? '参赛' : '评审' }}</p>
                        </a></li>
                    @endforeach
                @endif
            </ul></nav>
        </div>
    </aside>
    <main class="content-wrapper">
        <div class="content-header"><div class="container-fluid"><div class="row mb-2">
            <div class="col-sm-6"><h1 class="m-0">{{ $title }}</h1></div>
            <div class="col-sm-6"><ol class="breadcrumb float-sm-right">
                @unless(request()->routeIs('workspaces'))<li class="breadcrumb-item"><a href="{{ route('workspaces') }}">工作台</a></li>@endunless
                <li class="breadcrumb-item active" aria-current="page">{{ $title }}</li>
            </ol></div>
        </div></div></div>
        <section class="content"><div class="container-fluid">
@else
<main class="{{ request()->routeIs('setup*') ? 'register-box' : 'login-box' }}"><div class="login-logo">{{ config('app.name') }}</div>
@endif
    @if(session('message'))<div class="alert alert-success" role="status">{{ session('message') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    {{ $slot }}
@if(auth()->check() && !$standalone)
    </div></section></main>
</div>
@else
</main>
@endif
</body></html>
