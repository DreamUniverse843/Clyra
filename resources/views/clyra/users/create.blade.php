<x-clyra-layout title="{{ __('新建用户') }}" :parents="[__('用户管理') => route('system.users')]">
    <form method="post" action="{{ url('grants') }}">
        @csrf
        <input type="hidden" name="new_user" value="1">
        <div class="row">
            <div class="col-md-6"><x-panel title="{{ __('账户资料') }}" class="card-primary">@include('clyra.user-fields')</x-panel></div>
            <div class="col-md-6">
                <x-panel title="{{ __('角色与授权') }}" class="card-info">
                    @include('clyra.users.role-fields')
                    <x-slot:footer><button class="btn btn-primary">{{ __('创建用户') }}</button></x-slot:footer>
                </x-panel>
            </div>
        </div>
    </form>
</x-clyra-layout>
