<x-clyra-layout :title="$user->name" :parents="[__('用户管理') => route('system.users')]">
    <div class="row">
        <div class="col-md-6">
            <x-panel title="{{ __('账户资料') }}" class="card-primary" id="profile">
                <div class="d-flex align-items-center mb-3">
                    <x-avatar :user="$user" class="mr-2" />
                    <strong class="mr-3">UID {{ $user->id }}</strong>
                    @include('clyra.users.status')
                </div>
                <form method="post" id="update-profile" action="{{ route('system.users.update', $user) }}">
                    @csrf @method('PATCH')
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="name">{{ __('姓名') }}</label>
                        <div class="col-sm-8"><input class="form-control" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" required></div>
                    </div>
                    <div class="form-group row">
                        <label class="col-sm-4 col-form-label" for="email">{{ __('邮箱') }}</label>
                        <div class="col-sm-8"><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" maxlength="254" required></div>
                    </div>
                </form>
                <x-slot:footer>
                    <button class="btn btn-primary" form="update-profile">{{ __('保存资料') }}</button>
                    <button id="password" class="btn btn-default" data-toggle="modal" data-target="#password-{{ $user->id }}">{{ __('重置密码') }}</button>
                    @unless(auth()->user()->is($user))
                        <button class="btn {{ $user->disabled_at ? 'btn-success' : 'btn-danger' }}" data-toggle="modal" data-target="#status-{{ $user->id }}">{{ $user->disabled_at ? __('启用账户') : __('停用账户') }}</button>
                    @endunless
                </x-slot:footer>
            </x-panel>
        </div>
        <div class="col-md-6">
            <x-panel title="{{ __('添加授权') }}" class="card-info">
                <form id="grant-role" method="post" action="{{ url('grants') }}">
                    @csrf
                    <input type="hidden" name="email" value="{{ $user->email }}">
                    @include('clyra.users.role-fields')
                </form>
                <x-slot:footer><button class="btn btn-primary" form="grant-role">{{ __('授予角色') }}</button></x-slot:footer>
            </x-panel>
        </div>
    </div>
    <x-panel title="{{ __('当前授权') }}" id="grants" flush>
        <table class="table table-striped">
            <thead><tr><th>{{ __('角色') }}</th><th>{{ __('赛事与单位') }}</th><th>{{ __('授予来源') }}</th><th>{{ __('授予时间') }}</th><th>{{ __('操作') }}</th></tr></thead>
            <tbody>
                @forelse($grants->whereNull('revoked_at') as $grant)
                    @php($scope = $scopes->get($grant->participation_id))
                    <tr>
                        <td>{{ __(\App\Services\Delegation::LABELS[$grant->role]) }}</td>
                        <td>{{ $scope ? $scope->competition.' · '.($scope->unit ?? __('个人报名')) : ($grant->role === 'ALL' ? __('全系统') : ($grant->role === 'CONTESTANT' ? __('自主报名') : __('待归属'))) }}</td>
                        <td>{{ $grant->granted_by ? 'UID '.$grant->granted_by : __('系统') }}{{ $grant->parent_id ? __('（委托）') : '' }}</td>
                        <td>{{ $grant->created_at }}</td>
                        <td><form method="post" action="{{ url('grants/'.$grant->id.'/revoke') }}">@csrf<button class="btn btn-danger btn-sm">{{ __('撤销') }}</button></form></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center">{{ __('暂无授权。') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-panel>
    @if($grants->whereNotNull('revoked_at')->isNotEmpty())
        <x-panel title="{{ __('已撤销的授权') }}" class="collapsed-card" flush>
            <x-slot:tools><button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="{{ __('展开授权历史') }}"><i class="fas fa-plus"></i></button></x-slot:tools>
            <ul class="list-group list-group-flush">
                @foreach($grants->whereNotNull('revoked_at') as $grant)
                    @php($scope = $scopes->get($grant->participation_id))
                    <li class="list-group-item">
                        <time class="float-right text-muted">{{ $grant->revoked_at }}</time>
                        {{ __(\App\Services\Delegation::LABELS[$grant->role]) }} · {{ $scope ? $scope->competition.' · '.($scope->unit ?? __('个人报名')) : ($grant->role === 'ALL' ? __('全系统') : ($grant->role === 'CONTESTANT' ? __('自主报名') : __('待归属'))) }}
                    </li>
                @endforeach
            </ul>
        </x-panel>
    @endif
    @include('clyra.users.actions', ['showEdit' => false])
</x-clyra-layout>
