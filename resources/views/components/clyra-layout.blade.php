@props(['title', 'parents' => []])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    @if(config('site.description'))<meta name="description" content="{{ config('site.description') }}">@endif
    <title>{{ $title }} - {{ config('app.name') }}</title>
    @if(config('site.favicon'))
        <link rel="icon" href="{{ route('appearance.image', ['favicon', config('site.favicon')]) }}">
    @endif
    @if(!auth()->check() && config('site.background'))
        <style>
            body.login-page {
                background: linear-gradient(rgba(0,0,0,.4), rgba(0,0,0,.4)), url("{{ route('appearance.image', ['background', config('site.background')], false) }}") center / cover no-repeat {{ config('site.fixed_background') ? 'fixed' : 'scroll' }};
            }
        </style>
    @endif
    <link rel="stylesheet" href="{{ asset('clyra.css') }}">
    @foreach(['components', 'core', 'pages', 'light'] as $part)
        <link rel="stylesheet" href="{{ asset('vendor/adminlte/adminlte.'.$part.'.min.css') }}">
    @endforeach
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/fontawesome/css/solid.min.css') }}">
    @foreach(['jquery/jquery.min.js', 'bootstrap/bootstrap.bundle.min.js', 'adminlte/adminlte.js'] as $asset)
        <script defer src="{{ asset('vendor/'.$asset) }}"></script>
    @endforeach
    <script defer src="{{ asset('clyra.js') }}"></script>
</head>
<body class="hold-transition {{ auth()->check() ? 'sidebar-mini' : 'login-page h-auto min-vh-100' }}">
@auth
    <div class="wrapper">
        @include('clyra.shared.header')
        @include('clyra.shared.sidebar')
        <main class="content-wrapper">
            <div class="content-header">
                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap">
                        <div class="text-break"><h1 class="m-0">{{ $title }}</h1></div>
                        <nav aria-label="{{ __('当前位置') }}">
                            <ol class="breadcrumb">
                                @unless(request()->routeIs('workspaces'))
                                    <li class="breadcrumb-item"><a href="{{ route('workspaces') }}">{{ __('工作台') }}</a></li>
                                @endunless
                                @foreach($parents as $label => $link)
                                    <li class="breadcrumb-item"><a href="{{ $link }}">{{ $label }}</a></li>
                                @endforeach
                                <li class="breadcrumb-item active text-break" aria-current="page">{{ $title }}</li>
                            </ol>
                        </nav>
                    </div>
                </div>
            </div>
            <section class="content">
                <div class="container-fluid">
                    @include('clyra.shared.messages')
                    {{ $slot }}
                </div>
            </section>
        </main>
        <footer class="main-footer">
            @include('clyra.shared.footer')
        </footer>
    </div>
@else
    <main class="container py-4">
        <div class="login-logo text-break">
            <a href="{{ config('site.url') ?: url('/') }}" @class(['text-white' => config('site.background')])>
                @if(config('site.logo'))<img class="img-circle mr-2" width="48" height="48" alt="" src="{{ route('appearance.image', ['logo', config('site.logo')]) }}">@endif
                {{ config('app.name') }}
            </a>
            @if(config('site.description') && !config('site.hide_intro'))<p class="{{ config('site.background') ? 'text-light' : 'text-muted' }} text-base mt-2">{{ config('site.description') }}</p>@endif
        </div>
        {{ $slot }}
        <div class="row justify-content-center">
            <footer @class(['col-md-12 col-lg-10 col-xl-9 small', 'bg-white rounded py-2' => config('site.background'), 'text-muted' => !config('site.background')])>
                @include('clyra.shared.footer')
            </footer>
        </div>
    </main>
@endauth
</body>
</html>
