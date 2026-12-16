<x-clyra-layout :title="isset($reset) ? __('新密码') : __('初始密码')">
    <div class="row">
        <div class="col-md-6">
            <x-panel title="{{ __('登录凭据') }}" class="card-primary">
                <dl class="row">
                    <dt class="col-sm-4">{{ __('邮箱') }}</dt><dd class="col-sm-8 text-break">{{ $email }}</dd>
                    <dt class="col-sm-4">{{ isset($reset) ? __('新密码') : __('初始密码') }}</dt><dd class="col-sm-8"><code>{{ $password }}</code></dd>
                </dl>
                <p class="mb-0">{{ __('此密码只显示一次，请保存后交给该用户。') }}</p>
                <x-slot:footer><a class="btn btn-primary" href="{{ $returnUrl ?? route('workspaces') }}">{{ isset($returnUrl) ? __('返回用户详情') : __('返回工作台') }}</a></x-slot:footer>
            </x-panel>
        </div>
    </div>
</x-clyra-layout>
