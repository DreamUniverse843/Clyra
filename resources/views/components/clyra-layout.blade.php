@props(['title', 'parents' => []])
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>{{ $title }} - {{ config('app.name') }}</title>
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
<body class="hold-transition {{ auth()->check() ? 'sidebar-mini' : 'login-page' }}">
@auth
    <div class="wrapper">
        @include('clyra.shared.header')
        @include('clyra.shared.sidebar')
        <main class="content-wrapper">
            <div class="content-header">
                <div class="container-fluid">
                    <div class="d-flex justify-content-between flex-wrap">
                        <div class="text-break"><h1 class="m-0">{{ $title }}</h1></div>
                        <nav aria-label="当前位置">
                            <ol class="breadcrumb">
                                @unless(request()->routeIs('workspaces'))
                                    <li class="breadcrumb-item"><a href="{{ route('workspaces') }}">工作台</a></li>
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
            <span class="float-right d-none d-sm-inline">由 <a href="https://github.com/DreamUniverse843/Clyra">Clyra</a> 驱动</span>
            {{ config('app.name') }}
        </footer>
    </div>
@else
    <main class="login-box">
        <div class="login-logo"><a href="{{ url('/') }}">{{ config('app.name') }}</a></div>
        <div class="card">
            <div class="card-body login-card-body">
                @include('clyra.shared.messages')
                {{ $slot }}
            </div>
        </div>
    </main>
@endauth
</body>
</html>
