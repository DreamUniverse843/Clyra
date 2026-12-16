<x-clyra-layout :title="__('邮箱设置')" :parents="[__('系统设置') => route('system', ['section' => 'settings'])]">
    <form action="{{ route('mailbox.save') }}" method="post">
        @csrf
        <x-panel :title="__('系统邮箱')" class="card-primary card-outline">
            @if($account)
                <x-slot:tools><a href="{{ route('mailbox') }}" class="btn btn-default btn-sm">{{ __('收件箱') }}</a></x-slot:tools>
            @endif
            <div class="form-group">
                <label for="address">{{ __('邮箱地址') }}</label>
                <input class="form-control" name="address" id="address" type="email" required value="{{ old('address', $account->address ?? '') }}" placeholder="contest@example.org">
            </div>
            <div class="custom-control custom-switch">
                <input class="custom-control-input" type="checkbox" value="1" id="enabled" name="enabled" @checked(old('enabled', $account->enabled ?? false))>
                <label class="custom-control-label" for="enabled">{{ __('启用收发信') }}</label>
            </div>
            <small class="form-text text-muted">{{ __('用户名留空时使用邮箱地址。连接信息不变时，密码留空可沿用已保存的授权码。') }}</small>
        </x-panel>
        <div class="row">
            @foreach(['smtp' => __('发信服务器'), 'pop3' => __('收信服务器')] as $protocol => $title)
                <div class="col-lg-6">
                    <x-panel :title="$title.' · '.strtoupper($protocol)" class="card-info card-outline">
                        <div class="form-row">
                            <div class="form-group col-md-8">
                                <label for="{{ $protocol }}_host">{{ __('服务器地址') }}</label>
                                <input class="form-control" id="{{ $protocol }}_host" name="{{ $protocol }}_host" required value="{{ old($protocol.'_host', $account->{$protocol.'_host'} ?? '') }}" placeholder="{{ $protocol }}.example.org">
                            </div>
                            <div class="form-group col-md-4">
                                <label for="{{ $protocol }}_port">{{ __('端口') }}</label>
                                <input class="form-control" type="number" min="1" max="65535" required name="{{ $protocol }}_port" id="{{ $protocol }}_port" value="{{ old($protocol.'_port', $account->{$protocol.'_port'} ?? ($protocol === 'smtp' ? 465 : 995)) }}">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="{{ $protocol }}_security">{{ __('加密方式') }}</label>
                            <select class="custom-select" name="{{ $protocol }}_security" id="{{ $protocol }}_security">
                                <option value="tls">TLS</option>
                                <option value="starttls" @selected(old($protocol.'_security', $account->{$protocol.'_security'} ?? '') === 'starttls')>{{ $protocol === 'smtp' ? 'STARTTLS' : 'STLS' }}</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="{{ $protocol }}_username">{{ __('用户名') }}</label>
                            <input class="form-control" name="{{ $protocol }}_username" id="{{ $protocol }}_username" value="{{ old($protocol.'_username', $account->{$protocol.'_username'} ?? '') }}" autocomplete="off">
                        </div>
                        <div class="form-group mb-0">
                            <label for="{{ $protocol }}_password">{{ __('密码或授权码') }}</label>
                            <input class="form-control" type="password" id="{{ $protocol }}_password" name="{{ $protocol }}_password" autocomplete="new-password" @required(!$account)>
                        </div>
                    </x-panel>
                </div>
            @endforeach
        </div>
        <x-panel :title="__('自动回复')" class="card-outline card-secondary">
            <div class="custom-control custom-switch mb-3">
                <input class="custom-control-input" type="checkbox" value="1" id="auto_reply" name="auto_reply" @checked(old('auto_reply', $account->auto_reply ?? false))>
                <label class="custom-control-label" for="auto_reply">{{ __('收到新邮件时发送回执') }}</label>
            </div>
            <label for="receipt">{{ __('回执正文') }}</label>
            <textarea class="form-control" rows="3" name="receipt" id="receipt" maxlength="3000">{{ old('receipt', $account->receipt ?? __('来信已收到。赛务组会尽快处理，请保留此邮件以便后续联系。')) }}</textarea>
            <small class="form-text text-muted">{{ __('启用后首次同步会导入历史邮件，从下次同步开始回复。同一发件人每 24 小时最多收到一封回执。') }}</small>
            <small class="form-text text-muted">{{ __('在服务器运行 Laravel 任务调度器后，系统每 5 分钟收信一次。') }}</small>
        </x-panel>
        <button class="btn btn-primary mb-3">{{ __('保存设置') }}</button>
    </form>
</x-clyra-layout>
