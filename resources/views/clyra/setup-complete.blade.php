<x-clyra-layout title="初始化完成" :standalone="true">
    <section class="card card-outline card-success">
        <div class="card-header"><h1 class="card-title">初始化完成</h1></div>
        <div class="card-body">
            <p>{{ config('app.name') }} 已就绪。</p>
            <p>系统管理员 {{ auth()->user()->email }}</p>
            <a class="btn btn-primary btn-block" href="{{ route('workspaces') }}">进入工作台</a>
        </div>
    </section>
</x-clyra-layout>
