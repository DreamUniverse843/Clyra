<x-setup-layout title="{{ __('初始化完成') }}">
    <p>{{ config('app.name') }} {{ __('已就绪。') }}</p>
    <p>{{ __('系统管理员') }} {{ auth()->user()->email }}</p>
    <p><a class="btn btn-primary" href="{{ route('workspaces') }}">{{ __('进入工作台') }}</a></p>
</x-setup-layout>
