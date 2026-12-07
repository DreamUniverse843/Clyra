<x-clyra-layout title="新建用户">
    <a class="d-inline-block mb-3" href="{{ route('system.users') }}">← 用户管理</a>
    <section class="card card-body">
        <form method="post"  action="{{ url('grants') }}">
            @csrf
            <input type="hidden" name="new_user" value="1">
            @include('clyra.user-fields')
            @include('clyra.users.role-fields')
            <button class="btn btn-primary">创建用户</button>
        </form>
    </section>
</x-clyra-layout>
