<x-setup-layout title="初始化完成">
    <p>{{ config('app.name') }} 已就绪。</p>
    <p>系统管理员 {{ auth()->user()->email }}</p>
    <p><a class="btn btn-primary" href="{{ route('workspaces') }}">进入工作台</a></p>
</x-setup-layout>
