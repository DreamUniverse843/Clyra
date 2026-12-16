@props(['title'])
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>{{ $title }} - {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/spectre/dist/spectre.min.css') }}">
</head>
<body class="bg-secondary">
    <main class="hero d-flex">
        <div class="hero-body container grid-xs">
            <div class="text-right">
                @include('clyra.shared.language', ['selectClass' => 'form-select select-sm'])
            </div>
            <h1 class="text-center text-primary">{{ config('app.name') }}</h1>
            <div class="divider"></div>
            <h3>{{ $title }}</h3>
            <div class="divider"></div>
            @if($errors->any())
                <div class="toast toast-error" role="alert">{{ $errors->first() }}</div>
            @endif
            {{ $slot }}
        </div>
    </main>
</body>
</html>
