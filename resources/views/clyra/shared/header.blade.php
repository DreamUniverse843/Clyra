<nav class="main-header navbar navbar-expand navbar-{{ config('site.navbar') }} navbar-{{ in_array(config('site.navbar'), \App\Http\Middleware\InstallationState::LIGHT_NAVBARS, true) ? 'light' : 'dark' }}">
    <ul class="navbar-nav">
        <li class="nav-item">
            <a href="#" class="nav-link" data-widget="pushmenu" role="button" aria-label="{{ __('切换导航') }}"><i class="fas fa-bars"></i></a>
        </li>
    </ul>
    <ul class="navbar-nav ml-auto">
        <li class="nav-item dropdown">
            <a href="#" class="nav-link" data-toggle="dropdown" aria-expanded="false" aria-label="{{ __('站内信') }}">
                <i class="fas fa-bell"></i>
                @if($unreadCount)<span class="badge badge-warning navbar-badge">{{ $unreadCount }}</span>@endif
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                <span class="dropdown-header">{{ $unreadCount ? __(':count 封未读站内信', ['count' => $unreadCount]) : __('暂无未读站内信。') }}</span>
                @foreach($recentMessages as $recent)
                    <div class="dropdown-divider"></div>
                    <a class="dropdown-item text-truncate" href="{{ route('inbox.message', $recent->id) }}">
                        <i class="fas fa-envelope text-info mr-2"></i>{{ \App\Services\Communications::title($recent) }}
                    </a>
                @endforeach
                <div class="dropdown-divider"></div>
                <a class="dropdown-item dropdown-footer" href="{{ route('inbox') }}">{{ __('查看全部站内信') }}</a>
            </div>
        </li>
        <li class="nav-item dropdown">
            <button class="btn nav-link dropdown-toggle" data-toggle="dropdown" type="button" aria-expanded="false"><i class="fas fa-language mr-1"></i>{{ \App\Http\Middleware\SetLocale::LANGUAGES[app()->getLocale()] }}</button>
            <div class="dropdown-menu dropdown-menu-right">
                @foreach(\App\Http\Middleware\SetLocale::LANGUAGES as $locale => $label)
                    <a lang="{{ str_replace('_', '-', $locale) }}" @class(['dropdown-item', 'active' => app()->getLocale() === $locale])
                       href="{{ request()->isMethod('GET') ? request()->fullUrlWithQuery(['lang' => $locale]) : route('workspaces', ['lang' => $locale]) }}">{{ $label }}</a>
                @endforeach
            </div>
        </li>
        <li class="nav-item">
            <a href="#" class="nav-link" role="button" id="toggle-dark-mode" aria-label="{{ __('深色模式') }}" title="{{ __('深色模式') }}"><i class="fas fa-sun"></i></a>
        </li>
        @if($workspaceOptions->isNotEmpty())
            <li class="nav-item dropdown">
                <a href="#" class="nav-link" data-toggle="dropdown" aria-expanded="false" aria-label="{{ __('切换工作区') }}" title="{{ __('切换工作区') }}"><i class="fas fa-building"></i></a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                    <span class="dropdown-header">{{ __('切换工作区') }}</span>
                    <div class="dropdown-divider"></div>
                    @foreach($workspaceOptions as $option)
                        <a class="dropdown-item text-wrap text-break" href="{{ route('workspace.unit', $option->id) }}">
                            {{ $option->competition }} · {{ $option->unit }}（{{ $option->kind === 'school' ? __('参赛') : __('评审') }}）
                        </a>
                    @endforeach
                </div>
            </li>
        @endif
        <li class="nav-item dropdown user-menu">
            <a href="#" class="nav-link d-flex align-items-center" data-toggle="dropdown" aria-expanded="false" aria-label="{{ __('账户菜单') }}">
                <x-avatar :user="auth()->user()" class="mr-2" />
                <span class="d-none d-sm-block text-truncate">{{ auth()->user()->name }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                <a class="dropdown-item" href="{{ route('profile') }}">{{ __('个人资料') }}</a>
                <a class="dropdown-item" href="{{ route('workspaces') }}">{{ __('工作台') }}</a>
                <div class="dropdown-divider"></div>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="dropdown-item">{{ __('退出登录') }}</button></form>
            </div>
        </li>
    </ul>
</nav>
