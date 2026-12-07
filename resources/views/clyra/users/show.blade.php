<x-clyra-layout :title="$user->name">
    <a class="d-inline-block mb-3" href="{{ route('system.users') }}">← 用户管理</a>
    <section class="card" id="profile">
        <div class="card-header"><h2 class="card-title">账户资料</h2></div>
        <div class="card-body">
            <dl class="row"><dt class="col-sm-3">UID</dt><dd class="col-sm-9">{{ $user->id }}</dd>
                <dt class="col-sm-3">账户状态</dt><dd class="col-sm-9">@include('clyra.users.status')</dd></dl>
            <form method="post" action="{{ route('system.users.update', $user) }}">
                @csrf @method('PATCH')
                <label class="form-group d-block">姓名<input class="form-control" name="name" value="{{ old('name', $user->name) }}" required></label>
                <label class="form-group d-block">邮箱<input class="form-control" name="email" type="email" value="{{ old('email', $user->email) }}" required></label>
                <button class="btn btn-primary">保存资料</button>
            </form>
        </div>
    </section>
    <section class="card card-body" id="grants">
        <h2>当前授权</h2>
        <div class="table-responsive"><table class="table table-striped">
            <thead><tr><th>角色</th><th>赛事与单位</th><th>授予来源</th><th>授予时间</th><th>操作</th></tr></thead>
            <tbody>
                @forelse($grants->whereNull('revoked_at') as $grant)
                    @php($scope=$scopes->get($grant->participation_id))
                    <tr><td>{{ \App\Services\Delegation::LABELS[$grant->role] }}</td>
                        <td>{{ $scope ? $scope->competition.' · '.$scope->unit : ($grant->role === 'ALL' ? '全系统' : '待归属') }}</td>
                        <td>{{ $grant->granted_by ? 'UID '.$grant->granted_by : '系统' }}{{ $grant->parent_id ? '（委托）' : '' }}</td><td>{{ $grant->created_at }}</td>
                        <td><form method="post" action="{{ url('grants/'.$grant->id.'/revoke') }}">@csrf<button class="btn btn-default">撤销</button></form></td>
                    </tr>
                @empty<tr><td colspan="5" class="text-muted">暂无授权。</td></tr>@endforelse
            </tbody>
        </table></div>
    </section>
    <div class="card-deck">
        <section class="card card-body">
            <h2>添加授权</h2>
            <form method="post"  action="{{ url('grants') }}">
                @csrf
                <input type="hidden" name="email" value="{{ $user->email }}">
                @include('clyra.users.role-fields')
                <button class="btn btn-primary">授予角色</button>
            </form>
        </section>
        <section class="card card-body">
            <h2 id="password">账户操作</h2>
            <button class="btn btn-default mr-auto mb-2" type="button" data-toggle="collapse" data-target="#reset-password" aria-controls="reset-password" aria-expanded="false">重置密码</button>
            <div id="reset-password" class="collapse">
                <p>提交后旧密码失效，系统显示一次新密码。</p>
                <form method="post" action="{{ route('system.users.reset', $user) }}">@csrf<button class="btn btn-warning mb-3">生成新密码</button></form>
            </div>
            @unless(auth()->user()->is($user))
                <form method="post" action="{{ route('system.users.status', $user) }}">@csrf
                    <button class="btn {{ $user->disabled_at ? 'btn-success' : 'btn-outline-danger' }}" name="disabled" value="{{ $user->disabled_at ? 0 : 1 }}">{{ $user->disabled_at ? '启用账户' : '停用账户' }}</button>
                </form>
            @endunless
        </section>
    </div>
    @if($grants->whereNotNull('revoked_at')->isNotEmpty())
        <section class="card card-body"><button class="btn btn-default mr-auto" type="button" data-toggle="collapse" data-target="#revoked-grants" aria-controls="revoked-grants" aria-expanded="false">已撤销的授权</button><div class="collapse pt-2" id="revoked-grants">
            @foreach($grants->whereNotNull('revoked_at') as $grant)
                @php($scope=$scopes->get($grant->participation_id))
                <div class="list-group-item d-flex justify-content-between flex-wrap"><span>{{ \App\Services\Delegation::LABELS[$grant->role] }} · {{ $scope ? $scope->competition.' · '.$scope->unit : ($grant->role === 'ALL' ? '全系统' : '待归属') }}</span><time>{{ $grant->revoked_at }}</time></div>
            @endforeach
        </div></section>
    @endif
</x-clyra-layout>
