<x-clyra-layout title="{{ __('用户管理') }}">
    <section class="card">
        <div class="card-header">
            <div class="d-flex flex-wrap flex-sm-nowrap">
                <form method="get" class="input-group flex-nowrap mr-sm-1 mb-2 mb-sm-0">
                    @if($mode)<input type="hidden" name="view" value="{{ $mode }}">@endif
                    <input class="form-control" type="search" name="q" maxlength="100" value="{{ $search }}" placeholder="{{ __('搜索 UID、姓名或邮箱') }}" aria-label="{{ __('搜索 UID、姓名或邮箱') }}">
                    <div class="input-group-append"><button class="btn btn-primary">{{ __('搜索') }}</button></div>
                </form>
                <div class="btn-group mr-1" role="group" aria-label="{{ __('显示方式') }}">
                    @foreach(['table' => ['list', __('表格')], 'cards' => ['grip-vertical', __('卡片')]] as $view => [$icon, $label])
                        <a class="btn btn-secondary {{ $mode === $view ? 'active' : '' }}" data-user-view="{{ $view }}" href="{{ request()->fullUrlWithQuery(['view' => $view]) }}" title="{{ $label }}" aria-label="{{ $label }}"><i class="fas fa-{{ $icon }}"></i></a>
                    @endforeach
                </div>
                <div class="btn-group text-nowrap">
                    <a class="btn btn-primary" href="{{ route('system.users.new') }}">{{ __('新建用户') }}</a>
                    <button class="btn btn-primary dropdown-toggle dropdown-toggle-split" type="button" data-toggle="dropdown" aria-expanded="false" aria-label="{{ __('批量操作') }}"></button>
                    <div class="dropdown-menu dropdown-menu-right">
                        <a class="dropdown-item" href="{{ route('system.users.batch') }}">{{ __('批量开户') }}</a>
                        <a class="dropdown-item" href="{{ route('system.users.batch') }}#reset">{{ __('批量重置密码') }}</a>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="{{ route('accounts.template') }}" download>{{ __('下载 CSV 模板') }}</a>
                    </div>
                </div>
            </div>
        </div>
        @if($users->isEmpty())
            <div class="card-body text-center">{{ __('没有找到用户。') }}</div>
        @else
            @if($mode !== 'cards')
                <div class="card-body table-responsive p-0 {{ $mode ? '' : 'd-none d-lg-block' }}">
                    <table class="table table-striped">
                        <thead><tr><th>UID</th><th>{{ __('邮箱') }}</th><th>{{ __('姓名') }}</th><th>{{ __('角色') }}</th><th>{{ __('账户状态') }}</th><th>{{ __('注册时间') }}</th><th>{{ __('操作') }}</th></tr></thead>
                        <tbody>
                            @foreach($users as $user)
                                <tr>
                                    <td><a href="{{ route('system.users.show', $user) }}">{{ $user->id }}</a></td>
                                    @foreach(['email' => __('邮箱'), 'name' => __('姓名')] as $field => $label)
                                        <td class="text-break">{{ $user->$field }}
                                            <a class="ml-1" href="#edit-{{ $user->id }}" data-toggle="modal" data-edit-field="{{ $field }}" title="{{ $field === 'name' ? __('修改姓名') : __('修改邮箱') }}" aria-label="{{ $field === 'name' ? __('修改姓名') : __('修改邮箱') }}"><i class="fas fa-edit"></i></a>
                                        </td>
                                    @endforeach
                                    <td>@include('clyra.users.roles')
                                        <a class="ml-1" href="{{ route('system.users.show', $user) }}#grants" title="{{ __('管理授权') }}" aria-label="{{ __('管理授权') }}"><i class="fas fa-edit"></i></a>
                                    </td>
                                    <td>@include('clyra.users.status')</td>
                                    <td>{{ $user->created_at?->format('Y-m-d H:i') }}</td>
                                    <td class="text-nowrap">
                                        <button class="btn btn-default mr-1" data-toggle="modal" data-target="#password-{{ $user->id }}">{{ __('重置密码') }}</button>
                                        <button class="btn {{ $user->disabled_at ? 'btn-success' : 'btn-danger' }}" data-toggle="modal" data-target="#status-{{ $user->id }}" @disabled(auth()->user()->is($user))>{{ $user->disabled_at ? __('启用') : __('停用') }}</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if($mode !== 'table')
                <div class="card-body {{ $mode ? '' : 'd-lg-none' }}">
                    <div class="row">
                        @foreach($users as $user)
                            <div class="col-lg-6">
                                <div class="info-box">
                                    <div class="pt-3 px-2"><x-avatar :user="$user" class="text-secondary" /></div>
                                    <div class="info-box-content user-details text-break">
                                        <div>
                                            <div class="float-right dropdown">
                                                <a href="#" class="text-gray" data-toggle="dropdown" aria-expanded="false" aria-label="{{ __('账户操作') }}"><i class="fas fa-cog"></i></a>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <a class="dropdown-item" href="#edit-{{ $user->id }}" data-toggle="modal" data-edit-field="email"><i class="fas fa-at fa-fw mr-2"></i>{{ __('修改邮箱') }}</a>
                                                    <a class="dropdown-item" href="#edit-{{ $user->id }}" data-toggle="modal" data-edit-field="name"><i class="fas fa-signature fa-fw mr-2"></i>{{ __('修改姓名') }}</a>
                                                    <a class="dropdown-item" href="#password-{{ $user->id }}" data-toggle="modal"><i class="fas fa-asterisk fa-fw mr-2"></i>{{ __('重置密码') }}</a>
                                                    <div class="dropdown-divider"></div>
                                                    <a class="dropdown-item" href="{{ route('system.users.show', $user) }}#grants"><i class="fas fa-user-shield fa-fw mr-2"></i>{{ __('管理授权') }}</a>
                                                    @unless(auth()->user()->is($user))
                                                        <a class="dropdown-item" href="#status-{{ $user->id }}" data-toggle="modal"><i class="fas fa-power-off fa-fw mr-2"></i>{{ $user->disabled_at ? __('启用账户') : __('停用账户') }}</a>
                                                    @endunless
                                                </div>
                                            </div>
                                            <b><a class="text-reset" href="{{ route('system.users.show', $user) }}">{{ $user->name }}</a></b>
                                        </div>
                                        <div>UID: {{ $user->id }}</div>
                                        <div>{{ __('邮箱：') }}{{ $user->email }}</div>
                                        <div class="row my-2 mx-0 border-top border-bottom text-center">
                                            <div class="col-6 py-1 border-right"><b class="d-block">{{ __('角色') }}</b>@include('clyra.users.roles')</div>
                                            <div class="col-6 py-1"><b class="d-block">{{ __('账户状态') }}</b>@include('clyra.users.status')</div>
                                        </div>
                                        <small class="text-gray">{{ __('注册时间：') }}{{ $user->created_at?->format('Y-m-d H:i') }}</small>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
        <x-clyra-pages :items="$users" />
    </section>
    @foreach($users as $user)
        @include('clyra.users.actions')
    @endforeach
    <script defer src="{{ asset('clyra-users.js') }}"></script>
</x-clyra-layout>
