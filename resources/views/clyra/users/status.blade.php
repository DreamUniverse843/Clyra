<span @class(['text-danger' => $user->disabled_at])>{{ $user->disabled_at ? __('已停用') : __('可登录') }}</span>
