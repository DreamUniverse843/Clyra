<span @class(['text-danger' => $user->disabled_at])>{{ $user->disabled_at ? '已停用' : '可登录' }}</span>
