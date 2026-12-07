<x-clyra-layout title="用户管理">
    <section class="card">
        <div class="card-header">
            <div class="d-flex flex-wrap justify-content-between align-items-center">
                <form method="get" class="mb-2">
                    @if($mode)<input type="hidden" name="view" value="{{ $mode }}">@endif
                    <div class="input-group">
                        <input class="form-control" type="search" name="q" value="{{ $search }}" placeholder="搜索 UID、姓名或邮箱" aria-label="搜索 UID、姓名或邮箱">
                        <div class="input-group-append"><button class="btn btn-primary">搜索</button></div>
                    </div>
                </form>
                <div class="btn-toolbar mb-2">
                    <div class="btn-group mr-2" aria-label="显示方式">
                        <a class="btn btn-default {{ $mode==='table' ? 'active' : '' }}" href="{{ route('system.users', ['q'=>$search,'view'=>'table']) }}">表格</a>
                        <a class="btn btn-default {{ $mode==='cards' ? 'active' : '' }}" href="{{ route('system.users', ['q'=>$search,'view'=>'cards']) }}">卡片</a>
                    </div>
                    <div class="btn-group">
                        <a class="btn btn-primary" href="{{ route('system.users.new') }}">新建用户</a>
                        <button class="btn btn-default dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="false">批量操作</button>
                        <div class="dropdown-menu dropdown-menu-right">
                            <a class="dropdown-item" href="{{ route('system.users.batch') }}">批量开户</a>
                            <a class="dropdown-item" href="{{ route('system.users.batch') }}#reset">批量重置密码</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @if($mode !== 'cards')
            <div class="table-responsive-lg {{ $mode === 'table' ? '' : 'd-none d-md-block' }}">
                <table class="table table-striped mb-0">
                    <thead><tr><th>UID</th><th>邮箱</th><th>姓名</th><th>当前角色</th><th>账户状态</th><th>注册时间</th><th>操作</th></tr></thead>
                    <tbody>
                        @forelse($users as $user)
                            <tr>
                                <td><a href="{{ route('system.users.show', $user) }}">{{ $user->id }}</a></td>
                                <td>{{ $user->email }}</td><td>{{ $user->name }}</td>
                                <td>@include('clyra.users.roles')</td>
                                <td>@include('clyra.users.status')</td>
                                <td class="text-nowrap">{{ $user->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td>@include('clyra.users.actions')</td>
                            </tr>
                        @empty<tr><td colspan="7">未找到用户。</td></tr>@endforelse
                    </tbody>
                </table>
            </div>
        @endif
        @if($mode !== 'table')
            <div class="card-body {{ $mode === 'cards' ? '' : 'd-md-none' }}">
                <div class="row">
                    @forelse($users as $user)
                        <div class="col-md-6 col-xl-4"><article class="card card-outline card-primary">
                            <div class="card-header"><h2 class="card-title">{{ $user->name }}</h2></div>
                            <div class="card-body">
                                <dl class="mb-0"><dt>UID</dt><dd>{{ $user->id }}</dd><dt>邮箱</dt><dd class="text-break">{{ $user->email }}</dd>
                                <dt>账户状态</dt><dd>@include('clyra.users.status')</dd><dt>当前角色</dt><dd>@include('clyra.users.roles')</dd>
                                <dt>注册时间</dt><dd>{{ $user->created_at?->format('Y-m-d H:i') ?? '—' }}</dd></dl>
                            </div>
                            <div class="card-footer">@include('clyra.users.actions')</div>
                        </article></div>
                    @empty<p class="col">未找到用户。</p>@endforelse
                </div>
            </div>
        @endif
        <div class="card-footer"><div class="d-flex flex-wrap justify-content-between"><span>{{ $users->total() }} 位用户</span><x-clyra-pages :items="$users"/></div></div>
    </section>
</x-clyra-layout>
