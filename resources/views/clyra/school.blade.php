<x-panel title="{{ $record->kind === 'individual' ? __('个人作品') : __('本单位作品') }}" class="card-primary" flush>
    <table class="table table-striped">
        <thead><tr><th>{{ __('选手') }}</th><th>{{ __('作品') }}</th><th>{{ __('状态') }}</th><th>{{ __('成绩与反馈') }}</th><th>{{ __('操作') }}</th></tr></thead>
        <tbody>
            @forelse($entries as $entry)
                <tr>
                    <td>{{ $entry->contestant ?? '—' }} @if($entry->contestant_id)<br>UID {{ $entry->contestant_id }}@endif</td>
                    <td>{{ $entry->title }}<br><small>{{ $entry->current_code }}</small></td>
                    <td>{{ $entry->status }}<br>{{ $entry->reason }}</td>
                    <td>{{ $entry->published_average ?? '—' }} {{ $entry->feedback }}</td>
                    <td>
                        @if($entry->material_id)
                            <a class="btn btn-sm btn-default" href="{{ route('submissions.material', [$record->id, $entry->id, $entry->material_id]) }}">{{ __('下载作品') }}</a>
                        @endif
                        @if($entry->state === 'pending' && $entry->contestant_id !== auth()->id())
                            <form class="mt-2" method="post" action="{{ route('submissions.check', [$record->id, $entry->id, $entry->material_id]) }}">
                                @csrf
                                <p class="small text-muted">{{ __('请检查文件内容、署名和元数据，确认匿名后通过。') }}</p>
                                <input class="form-control form-control-sm mb-2" name="reason" maxlength="255" placeholder="{{ __('退回时请填写原因') }}">
                                <button class="btn btn-success btn-sm" name="state" value="approved">{{ __('通过') }}</button>
                                <button class="btn btn-warning btn-sm" name="state" value="returned">{{ __('退回修改') }}</button>
                            </form>
                        @elseif(! $entry->contestant_id)
                            <form class="mt-2" enctype="multipart/form-data" method="post" action="{{ url('units/'.$record->id.'/entries/'.$entry->id.'/materials') }}">
                                @csrf
                                <input class="form-control-file mb-2" aria-label="{{ __('评审文件') }}" type="file" name="material" required>
                                <button class="btn btn-sm btn-primary">{{ __('提交材料') }}</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center">{{ __('暂无作品。') }}</td></tr>
            @endforelse
        </tbody>
    </table>
</x-panel>
<div class="row">
    <div class="{{ $record->kind === 'individual' ? 'col-12' : 'col-md-6' }}">
        <x-panel title="{{ $record->kind === 'individual' ? __('个人报名选手') : __('本单位选手') }}" flush>
            <table class="table table-striped">
                <thead><tr><th>UID</th><th>{{ __('姓名') }}</th><th>{{ __('邮箱') }}</th><th>{{ __('操作') }}</th></tr></thead>
                <tbody>
                    @forelse($contestants as $person)
                        <tr>
                            <td>{{ $person->user_id }}</td><td>{{ $person->name }}</td><td>{{ $person->email }}</td>
                            <td>
                                @if(\App\Services\Delegation::has(auth()->user(), 'ALL') || \App\Services\Delegation::grants(auth()->user())->where('id', $person->parent_id)->exists())
                                    <form method="post" action="{{ url('grants/'.$person->id.'/revoke') }}">
                                        @csrf<button class="btn btn-danger btn-sm">{{ __('撤销委托') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">{{ __('暂无选手。') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-panel>
    </div>
    @if($record->kind === 'school')
        <div class="col-md-6">
            <form method="post" action="{{ url('grants') }}">
                @csrf
                <input type="hidden" name="role" value="CONTESTANT">
                <input type="hidden" name="participation_id" value="{{ $record->id }}">
                <x-panel title="{{ __('添加选手') }}" class="card-info">
                    @include('clyra.user-fields')
                    <x-slot:footer><button class="btn btn-primary">{{ __('添加选手') }}</button></x-slot:footer>
                </x-panel>
            </form>
        </div>
    @endif
</div>
