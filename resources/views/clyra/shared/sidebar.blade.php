<aside class="main-sidebar sidebar-{{ config('site.sidebar_mode') }}-{{ config('site.sidebar') }} elevation-3">
    <a href="{{ route('workspaces') }}" class="brand-link text-center text-truncate">
        @if(config('site.logo'))
            <img src="{{ route('appearance.image', ['logo', config('site.logo')]) }}" alt="" class="brand-image img-circle elevation-1">
        @endif
        <span class="brand-text font-weight-light">{{ config('app.name') }}</span>
    </a>
    <div class="sidebar">
        <div class="user-panel mt-3 mb-3 pb-2">
            <div class="d-flex align-items-center">
                <div class="image"><x-avatar :user="auth()->user()" :class="config('site.sidebar_mode') === 'light' ? 'text-secondary' : 'text-light'" /></div>
                <div class="info"><a class="d-block text-truncate" href="{{ route('profile') }}">{{ auth()->user()->name }}</a></div>
            </div>
            <div class="mt-3 mx-2 d-flex flex-wrap">
                @foreach($currentRoles as $role)
                    <span class="badge bg-primary mb-1 mr-2">{{ __(\App\Services\Delegation::LABELS[$role]) }}</span>
                @endforeach
            </div>
        </div>
        <nav class="mt-2" aria-label="{{ __('工作区导航') }}">
            <ul class="nav nav-pills nav-sidebar flex-column nav-child-indent" data-widget="treeview" role="menu">
                <li class="nav-header">{{ $currentRoles->contains('ALL') ? __('管理面板') : __('用户中心') }}</li>
                <x-menu-item icon="tachometer-alt" :href="route('workspaces')" :active="request()->routeIs('workspaces')">{{ __('工作台') }}</x-menu-item>
                @if($currentRoles->contains('ALL'))
                    <x-menu-item icon="users" :href="route('system.users')" :active="request()->routeIs('system.users', 'system.users.*', 'accounts.*')">{{ __('用户管理') }}</x-menu-item>
                    <x-menu-item icon="trophy" :href="route('manage.competitions')" :active="request()->routeIs('manage.*')">{{ __('竞赛管理') }}</x-menu-item>
                    @php($section = request()->routeIs('system') ? request()->query('section', 'units') : null)
                    <x-menu-item icon="building" :href="route('system', ['section' => 'units'])" :active="$section === 'units'">{{ __('单位管理') }}</x-menu-item>
                    <x-menu-item icon="sitemap" :href="route('system', ['section' => 'allocate'])" :active="$section === 'allocate'">{{ __('评审调度') }}</x-menu-item>
                    <x-menu-item icon="chart-bar" :href="route('system.results')" :active="request()->routeIs('system.results')">{{ __('成绩汇总') }}</x-menu-item>
                    <x-menu-item icon="bullhorn" :href="route('communications.index')" :active="request()->routeIs('communications.*')">{{ __('通知与公告') }}</x-menu-item>
                    <x-menu-item icon="history" :href="route('system', ['section' => 'activity'])" :active="$section === 'activity'">{{ __('操作日志') }}</x-menu-item>
                    <x-menu-item icon="envelope-open-text" :href="route('mailbox')" :active="request()->routeIs('mailbox', 'mailbox.*')">{{ __('系统邮箱') }}</x-menu-item>
                    <x-menu-item icon="palette" :href="route('appearance')" :active="request()->routeIs('appearance')">{{ __('个性化') }}</x-menu-item>
                    <x-menu-item icon="cog" :href="route('system', ['section' => 'settings'])" :active="$section === 'settings'">{{ __('系统设置') }}</x-menu-item>
                    <li class="nav-header">{{ __('用户中心') }}</li>
                @endif
                <x-menu-item icon="user" :href="route('profile')" :active="request()->routeIs('profile')">{{ __('个人资料') }}</x-menu-item>
                <x-menu-item icon="envelope" :href="route('inbox')" :active="request()->routeIs('inbox', 'inbox.*')">{{ __('站内信') }}</x-menu-item>
                <x-menu-item icon="book" :href="route('manual')" :active="request()->routeIs('manual')">{{ __('操作手册') }}</x-menu-item>
                @if($currentRoles->contains('CONTESTANT'))
                    <x-menu-item icon="file-alt" :href="route('submissions')" :active="request()->routeIs('submissions')">{{ __('我的作品') }}</x-menu-item>
                @endif
                @if($currentRoles->contains('SCORE'))
                    <x-menu-item icon="tasks" :href="route('review.assignments')" :active="request()->routeIs('review.*')">{{ __('我的评审') }}</x-menu-item>
                @endif
                @if($workspaceOptions->isNotEmpty())
                    <x-menu-item icon="briefcase" :href="route('workspaces').'#units'" :active="request()->routeIs('workspace.unit')">{{ __('单位工作区') }}</x-menu-item>
                @endif
            </ul>
        </nav>
    </div>
</aside>
