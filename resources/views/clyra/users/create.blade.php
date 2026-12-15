<x-clyra-layout title="新建用户" :parents="['用户管理' => route('system.users')]">
    <form method="post" action="{{ url('grants') }}">
        @csrf
        <input type="hidden" name="new_user" value="1">
        <div class="row">
            <div class="col-md-6"><x-panel title="账户资料" class="card-primary">@include('clyra.user-fields')</x-panel></div>
            <div class="col-md-6">
                <x-panel title="角色与授权" class="card-info">
                    @include('clyra.users.role-fields')
                    <x-slot:footer><button class="btn btn-primary">创建用户</button></x-slot:footer>
                </x-panel>
            </div>
        </div>
    </form>
</x-clyra-layout>
