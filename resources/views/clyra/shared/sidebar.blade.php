<aside class="main-sidebar sidebar-dark-maroon elevation-3">
    <a href="{{ route('workspaces') }}" class="brand-link text-center text-truncate">
        <span class="brand-text font-weight-light">{{ config('app.name') }}</span>
    </a>
    <div class="sidebar">
        <div class="user-panel mt-3 mb-3 pb-2">
            <div class="d-flex align-items-center">
                <div class="image"><x-avatar :user="auth()->user()" class="text-light" /></div>
                <div class="info"><a class="d-block text-truncate" href="{{ route('profile') }}">{{ auth()->user()->name }}</a></div>
            </div>
            <div class="mt-3 mx-2 d-flex flex-wrap">
                @foreach($currentRoles as $role)
                    <span class="badge bg-primary mb-1 mr-2">{{ \App\Services\Delegation::LABELS[$role] }}</span>
                @endforeach
            </div>
        </div>
        <nav class="mt-2" aria-label="工作区导航">
            <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu">
                <li class="nav-header">{{ $currentRoles->contains('ALL') ? '管理面板' : '用户中心' }}</li>
                <x-menu-item icon="tachometer-alt" :href="route('workspaces')" :active="request()->routeIs('workspaces')">工作台</x-menu-item>
                @if($currentRoles->contains('ALL'))
                    <x-menu-item icon="users" :href="route('system.users')" :active="request()->routeIs('system.users', 'system.users.*', 'accounts.*')">用户管理</x-menu-item>
                    <x-menu-item icon="trophy" :href="route('manage.competitions')" :active="request()->routeIs('manage.*')">竞赛管理</x-menu-item>
                    @php($section = request()->routeIs('system') ? request()->query('section', 'units') : null)
                    <x-menu-item icon="building" :href="route('system', ['section' => 'units'])" :active="$section === 'units'">单位管理</x-menu-item>
                    <x-menu-item icon="sitemap" :href="route('system', ['section' => 'allocate'])" :active="$section === 'allocate'">评审调度</x-menu-item>
                    <x-menu-item icon="chart-bar" :href="route('system.results')" :active="request()->routeIs('system.results')">成绩汇总</x-menu-item>
                    <x-menu-item icon="history" :href="route('system', ['section' => 'activity'])" :active="$section === 'activity'">操作日志</x-menu-item>
                    <x-menu-item icon="cog" :href="route('system', ['section' => 'settings'])" :active="$section === 'settings'">系统设置</x-menu-item>
                    <li class="nav-header">用户中心</li>
                @endif
                <x-menu-item icon="user" :href="route('profile')" :active="request()->routeIs('profile')">个人资料</x-menu-item>
                @if($currentRoles->contains('SCORE'))
                    <x-menu-item icon="tasks" :href="route('review.assignments')" :active="request()->routeIs('review.*')">我的评审</x-menu-item>
                @endif
                @if($workspaceOptions->isNotEmpty())
                    <x-menu-item icon="briefcase" :href="route('workspaces').'#units'" :active="request()->routeIs('workspace.unit')">单位工作区</x-menu-item>
                @endif
            </ul>
        </nav>
    </div>
</aside>
