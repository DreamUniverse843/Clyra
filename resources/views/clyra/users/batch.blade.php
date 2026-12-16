<x-clyra-layout title="{{ __('批量账户操作') }}" :parents="[__('用户管理') => route('system.users')]">
    <div class="callout callout-info">
        {{ __('请上传 UTF-8 编码的 CSV 文件，表头为') }} <code>email,name</code> {{ __('或') }} <code>email</code>
        <a href="{{ route('accounts.template') }}" download>{{ __('下载 CSV 模板') }}</a>
    </div>
    <div class="row">
        @foreach(['provision' => __('批量生成密码'), 'reset' => __('重置已有账户的密码')] as $operation => $title)
            <div class="col-md-6">
                <form method="post" enctype="multipart/form-data" action="{{ route('accounts.passwords') }}" id="{{ $operation }}">
                    @csrf
                    <input type="hidden" name="operation" value="{{ $operation }}">
                    <x-panel :title="$title" :class="$operation === 'provision' ? 'card-primary' : 'card-danger'">
                        <div class="form-group">
                            <label for="{{ $operation }}-file">{{ __('账户名单') }}</label>
                            <input class="form-control-file" id="{{ $operation }}-file" type="file" name="file" accept=".csv,text/csv" required>
                        </div>
                        <div class="form-group">
                            <label for="{{ $operation }}-length">{{ __('密码长度') }}</label>
                            <input class="form-control" id="{{ $operation }}-length" type="number" min="12" max="32" name="length" value="16" required>
                            <small class="form-text text-muted">{{ __('使用大小写字母和数字，排除容易混淆的字符。') }}</small>
                        </div>
                        @if($operation === 'provision')
                            @include('clyra.users.role-fields')
                            <p class="mb-0">{{ __('已有账户仅追加授权，保留当前密码。') }}</p>
                        @else
                            <p class="mb-0">{{ __('提交后，名单中所有账户的旧密码立即失效。') }}</p>
                        @endif
                        <x-slot:footer>
                            <button class="btn {{ $operation === 'provision' ? 'btn-primary' : 'btn-danger' }}">{{ $operation === 'provision' ? __('开户并下载 CSV') : __('重置密码并下载 CSV') }}</button>
                        </x-slot:footer>
                    </x-panel>
                </form>
            </div>
        @endforeach
    </div>
</x-clyra-layout>
