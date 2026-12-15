<nav class="main-header navbar navbar-expand navbar-cyan navbar-dark">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a href="#" class="nav-link" data-widget="pushmenu" role="button" aria-label="切换导航"><i class="fas fa-bars"></i></a>
        </li>
    </ul>
    <ul class="navbar-nav ml-auto">
        <li class="nav-item">
            <a href="#" class="nav-link" role="button" id="toggle-dark-mode" aria-label="深色模式" title="深色模式"><i class="fas fa-sun"></i></a>
        </li>
        @if($workspaceOptions->isNotEmpty())
            <li class="nav-item dropdown">
                <a href="#" class="nav-link" data-toggle="dropdown" aria-expanded="false" aria-label="切换工作区" title="切换工作区"><i class="fas fa-building"></i></a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <span class="dropdown-header">切换工作区</span>
                    <div class="dropdown-divider"></div>
                    @foreach($workspaceOptions as $option)
                        <a class="dropdown-item text-wrap text-break" href="{{ route('workspace.unit', $option->id) }}">
                            {{ $option->competition }} · {{ $option->unit }}（{{ $option->kind === 'school' ? '参赛' : '评审' }}）
                        </a>
                    @endforeach
                </div>
            </li>
        @endif
        <li class="nav-item dropdown user-menu">
            <a href="#" class="nav-link d-flex align-items-center" data-toggle="dropdown" aria-expanded="false" aria-label="账户菜单">
                <x-avatar :user="auth()->user()" class="mr-2" />
                <span class="d-none d-sm-block text-truncate">{{ auth()->user()->name }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                <a class="dropdown-item" href="{{ route('profile') }}">个人资料</a>
                <a class="dropdown-item" href="{{ route('workspaces') }}">工作台</a>
                <div class="dropdown-divider"></div>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item">退出登录</button></form>
            </div>
        </li>
    </ul>
</nav>
