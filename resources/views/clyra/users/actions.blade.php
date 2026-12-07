<div class="btn-group">
    <a class="btn btn-default btn-sm" href="{{ route('system.users.show', $user) }}">管理</a>
    <button type="button" class="btn btn-default btn-sm dropdown-toggle dropdown-toggle-split" data-toggle="dropdown" aria-expanded="false"><span class="sr-only">账户操作</span></button>
    <div class="dropdown-menu dropdown-menu-right">
        <a class="dropdown-item" href="{{ route('system.users.show', $user) }}#profile">编辑资料</a>
        <a class="dropdown-item" href="{{ route('system.users.show', $user) }}#grants">管理授权</a>
        <a class="dropdown-item" href="{{ route('system.users.show', $user) }}#password">重置密码</a>
    </div>
</div>
