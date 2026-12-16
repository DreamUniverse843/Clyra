@if($showEdit ?? true)
<x-account-modal :id="'edit-'.$user->id" title="{{ __('编辑资料') }}" :action="route('system.users.update', $user)" submit="{{ __('保存资料') }}">
    @method('PATCH')
    <div class="form-group">
        <label for="email-{{ $user->id }}">{{ __('登录邮箱') }}</label>
        <input class="form-control" id="email-{{ $user->id }}" type="email" name="email" value="{{ $user->email }}" maxlength="254" required>
    </div>
    <div class="form-group">
        <label for="name-{{ $user->id }}">{{ __('姓名') }}</label>
        <input class="form-control" id="name-{{ $user->id }}" name="name" value="{{ $user->name }}" maxlength="100" required>
    </div>
</x-account-modal>
@endif
<x-account-modal :id="'password-'.$user->id" title="{{ __('重置密码') }}" :action="route('system.users.reset', $user)" submit="{{ __('生成新密码') }}" color="warning">
    {{ __('为 :name（UID :id）生成新密码？旧密码将立即失效，新密码只显示一次。', ['name' => $user->name, 'id' => $user->id]) }}
</x-account-modal>
@unless(auth()->user()->is($user))
    @php($operation = $user->disabled_at ? __('启用账户') : __('停用账户'))
    <x-account-modal :id="'status-'.$user->id" :title="$operation" :action="route('system.users.status', $user)" :submit="$operation" :color="$user->disabled_at ? 'success' : 'danger'">
        <input type="hidden" name="disabled" value="{{ $user->disabled_at ? 0 : 1 }}">
        {{ __('确认对 :name（UID :id）执行此操作？', ['name' => $user->name, 'id' => $user->id]) }}
    </x-account-modal>
@endunless
