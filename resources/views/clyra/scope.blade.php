<x-clyra-layout :title="$record->unit ?? __('个人报名')" :parents="[__('单位工作区') => route('workspaces').'#units']">
    <p>{{ $record->competition }} · {{ $record->kind === 'individual' ? __('个人报名') : ($record->kind === 'school' ? __('参赛单位') : __('评审单位')) }}</p>
    @if($record->kind === 'individual')
        @include('clyra.school')
    @elseif($record->kind === 'school')
        @if($registration)
            @include('clyra.registration.code', ['eventId' => $record->competition_id, 'school' => $record->id, 'eventName' => $record->unit])
        @endif
        @include('clyra.school')
        <div class="row">
            <div class="col-md-6">
                <form method="post" action="{{ url('units/'.$record->id.'/entries') }}">
                    @csrf
                    <x-panel title="{{ __('登记作品') }}" class="card-primary">
                        <div class="form-group">
                            <label for="entry-title">{{ __('作品名称') }}</label>
                            <input class="form-control" id="entry-title" name="title" value="{{ old('title') }}" maxlength="255" required>
                        </div>
                        <div class="form-group">
                            <label for="code">{{ __('匿名编号') }}</label>
                            <input class="form-control" id="code" name="code" value="{{ old('code') }}" maxlength="40" required>
                        </div>
                        <x-slot:footer><button class="btn btn-primary">{{ __('登记作品') }}</button></x-slot:footer>
                    </x-panel>
                </form>
            </div>
            <div class="col-md-6">
                <x-panel title="{{ __('材料提交记录') }}" flush>
                    <table class="table table-striped">
                        <thead><tr><th>{{ __('匿名编号') }}</th><th>{{ __('文件版本') }}</th><th>{{ __('提交时间') }}</th></tr></thead>
                        <tbody>
                            @forelse($submissions as $submission)
                                <tr><td>{{ $submission->current_code }}</td><td><a href="{{ route('submissions.material', [$record->id, $submission->entry_id, $submission->id]) }}">#{{ $submission->id }}</a> {{ $submission->reason }}</td><td>{{ $submission->created_at }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center">{{ __('暂无提交记录。') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-panel>
            </div>
        </div>
    @else
        <div class="row">
            <div class="col-md-6">
                <x-panel title="{{ __('任务分派') }}" class="card-primary" flush>
                    <ul class="list-group list-group-flush">
                        @forelse($tasks as $task)
                            <li class="list-group-item">
                                <button class="btn btn-link text-left p-0" type="button" data-toggle="collapse" data-target="#task-{{ $task->id }}" aria-controls="task-{{ $task->id }}" aria-expanded="false">
                                    <i class="fas fa-angle-down mr-1"></i>{{ $task->current_code }} {{ __('· 子任务') }} {{ $task->number }}
                                </button>
                                <span class="float-right">{{ $task->total !== null ? __('已评分') : ($task->assignment ? __('待评分') : __('待分派')) }}</span>
                                <div class="collapse" id="task-{{ $task->id }}">
                                    <form class="pt-3" method="post" action="{{ url('units/'.$record->id.'/tasks/'.$task->id.'/assign') }}">
                                        @csrf
                                        <input type="hidden" name="material_id" value="{{ $task->material }}">
                                        <div class="form-group">
                                            <label for="reviewer-{{ $task->id }}">{{ __('本单位评审员') }}</label>
                                            <select class="form-control" id="reviewer-{{ $task->id }}" name="reviewer_id" required>
                                                <option value="">{{ __('选择评审员') }}</option>
                                                @foreach($reviewers->whereNull('disabled_at')->unique('user_id') as $reviewer)
                                                    <option value="{{ $reviewer->user_id }}">{{ $reviewer->name }} · UID {{ $reviewer->user_id }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <label class="form-group d-block">{{ __('批次') }}<input class="form-control" name="batch" value="01" required></label>
                                        @if($task->assignment)
                                            <input type="hidden" name="replaces_assignment_id" value="{{ $task->assignment }}">
                                            <label class="form-group d-block">{{ __('改派原因') }}<input class="form-control" name="replacement_reason" required></label>
                                        @endif
                                        <button class="btn btn-primary">{{ $task->assignment ? __('改派') : __('发放') }}</button>
                                    </form>
                                </div>
                            </li>
                        @empty
                            <li class="list-group-item text-center">{{ __('暂无分配到本单位的任务。') }}</li>
                        @endforelse
                    </ul>
                </x-panel>
                <x-panel title="{{ __('本单位评审员') }}" flush>
                    <table class="table table-striped">
                        <thead><tr><th>UID</th><th>{{ __('姓名') }}</th><th>{{ __('邮箱') }}</th><th>{{ __('操作') }}</th></tr></thead>
                        <tbody>
                            @forelse($reviewers as $reviewer)
                                <tr>
                                    <td>{{ $reviewer->user_id }}</td><td>{{ $reviewer->name }}</td><td>{{ $reviewer->email }}</td>
                                    <td>
                                        @if(\App\Services\Delegation::has(auth()->user(), 'ALL') || \App\Services\Delegation::grants(auth()->user())->where('id', $reviewer->parent_id)->exists())
                                            <form method="post" action="{{ url('grants/'.$reviewer->id.'/revoke') }}">
                                                @csrf<button class="btn btn-danger btn-sm text-nowrap">{{ __('撤销委托') }}</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center">{{ __('暂无评审员。') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-panel>
            </div>
            <div class="col-md-6">
                <form method="post" action="{{ url('grants') }}">
                    @csrf
                    <input type="hidden" name="role" value="SCORE">
                    <input type="hidden" name="participation_id" value="{{ $record->id }}">
                    <x-panel title="{{ __('委托评审员') }}" class="card-info">
                        @include('clyra.user-fields')
                        <x-slot:footer><button class="btn btn-primary">{{ __('委托评审员') }}</button></x-slot:footer>
                    </x-panel>
                </form>
            </div>
        </div>
    @endif
</x-clyra-layout>
