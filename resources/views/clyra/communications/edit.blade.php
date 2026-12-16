@php
    $published = $item?->status === 'published';
    $withdrawn = $item?->status === 'withdrawn';
    $locked = $published || $withdrawn;
    $kind = $locked ? $item->kind : old('kind', $item->kind ?? 'message');
    $receiver = $locked ? $item->receiver : old('receiver', $item->receiver ?? 'uid');
@endphp
<x-clyra-layout :title="$item ? __('通知详情') : __('新建通知')" :parents="[__('通知与公告') => route('communications.index')]">
    <form method="post" action="{{ route('communications.save', $item->id ?? []) }}">
        @csrf
        <input type="hidden" name="token" value="{{ $item->token ?? old('token', $token) }}">
        <input type="hidden" name="version" value="{{ old('version', $item->version ?? 0) }}">
        <div class="row">
            <div class="col-lg-8">
                <x-panel :title="__('通知内容')" class="card-primary">
                    <label class="form-group d-block">{{ __('标题') }}
                        <input class="form-control" name="title" value="{{ old('title', $item->title ?? '') }}" maxlength="120" required @readonly($withdrawn)>
                    </label>
                    <label class="d-block">{{ __('正文') }}
                        <textarea class="form-control" name="content" rows="9" maxlength="20000" required @readonly($withdrawn)>{{ old('content', $item->content ?? '') }}</textarea>
                    </label>
                    <small class="form-text text-muted">{{ __('支持 Markdown 格式，可使用标题、列表和链接。') }}</small>
                </x-panel>
                <x-panel :title="__('英文版本（可选）')" class="card-outline card-info">
                    <label class="form-group d-block">{{ __('英文标题') }}
                        <input class="form-control" name="title_en" value="{{ old('title_en', $item->title_en ?? '') }}" maxlength="120" @readonly($withdrawn)>
                    </label>
                    <label class="d-block">{{ __('英文正文') }}
                        <textarea class="form-control" name="content_en" rows="4" maxlength="20000" @readonly($withdrawn)>{{ old('content_en', $item->content_en ?? '') }}</textarea>
                    </label>
                </x-panel>
            </div>
            <div class="col-lg-4">
                <x-panel :title="__('发布设置')" class="card-info">
                    <fieldset @disabled($locked)>
                        <label class="form-group d-block">{{ __('发布方式') }}
                            <select class="form-control" name="kind" id="kind">
                                @foreach(\App\Services\Communications::KINDS as $code => $label)
                                    <option value="{{ $code }}" @selected($kind === $code)>{{ __($label) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <div id="audience">
                            <label class="form-group d-block">{{ __('收件人') }}
                                <select class="form-control" name="receiver" id="receiver">
                                    @foreach(\App\Services\Communications::RECEIVERS as $code => $label)
                                        <option value="{{ $code }}" @selected($receiver === $code)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            @foreach(['uid' => 'UID', 'email' => __('邮箱')] as $field => $label)
                                <label class="form-group" data-recipient="{{ $field }}">{{ $label }}
                                    <input type="{{ $field === 'uid' ? 'number' : 'email' }}" class="form-control" name="{{ $field }}"
                                           value="{{ old($field, ($item->receiver ?? null) === $field ? $item->target : '') }}">
                                </label>
                            @endforeach
                            <label class="form-group" data-recipient="role">{{ __('角色') }}
                                <select class="form-control" name="role">
                                    <option value="">{{ __('选择角色') }}</option>
                                    @foreach(\App\Services\Delegation::LABELS as $code => $label)
                                        <option value="{{ $code }}" @selected(old('role', $item->target ?? '') === $code)>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <small class="form-text text-muted">{{ __('群发范围覆盖所有赛事的启用账户。普通用户指未获系统管理员授权的账户。') }}</small>
                        </div>
                    </fieldset>
                    <p class="callout callout-warning mb-0" id="public-notice">{{ __('公告将公开显示在登录页和工作台。请勿填写个人信息。') }}</p>
                    @if($locked)
                        <p class="mt-3 mb-0">{{ $published ? __('修改已发布内容会同步更新原收件箱，保留已读状态。') : __('内容已撤回。') }}</p>
                    @endif
                    <x-slot:footer>
                        @unless($locked)
                            <button class="btn btn-default" name="operation" value="draft">{{ __('保存草稿') }}</button>
                        @endunless
                        @unless($withdrawn)
                            <button class="btn btn-primary" name="operation" value="publish">{{ $published ? __('保存修改') : __('立即发布') }}</button>
                        @endunless
                        <a class="btn btn-link" href="{{ route('communications.index') }}">{{ __('返回列表') }}</a>
                    </x-slot:footer>
                </x-panel>
                @if($published)
                    <button type="button" class="btn btn-outline-danger" data-toggle="modal" data-target="#withdraw">{{ __('撤回发布') }}</button>
                @endif
            </div>
        </div>
    </form>
    @if($published)
        <x-account-modal id="withdraw" :title="__('撤回发布')" :action="route('communications.withdraw', $item->id)" :submit="__('撤回发布')" color="danger">
            {{ __('确认撤回此内容？用户将无法继续查看。') }}
        </x-account-modal>
    @endif
    <script src="{{ asset('clyra-communications.js') }}" defer></script>
</x-clyra-layout>
