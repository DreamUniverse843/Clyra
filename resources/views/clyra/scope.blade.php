<x-clyra-layout :title="$record->unit" :parents="['单位工作区' => route('workspaces').'#units']">
    <p>{{ $record->competition }} · {{ $record->kind === 'school' ? '参赛单位' : '评审单位' }}</p>
    @if($record->kind === 'school')
        <div class="row">
            <div class="col-md-6">
                <form method="post" action="{{ url('units/'.$record->id.'/entries') }}">
                    @csrf
                    <x-panel title="登记作品" class="card-primary">
                        <div class="form-group">
                            <label for="entry-title">作品名称</label>
                            <input class="form-control" id="entry-title" name="title" value="{{ old('title') }}" maxlength="255" required>
                        </div>
                        <div class="form-group">
                            <label for="code">匿名编号</label>
                            <input class="form-control" id="code" name="code" value="{{ old('code') }}" maxlength="40" required>
                        </div>
                        <x-slot:footer><button class="btn btn-primary">登记作品</button></x-slot:footer>
                    </x-panel>
                </form>
            </div>
            <div class="col-md-6">
                <x-panel title="材料提交记录" flush>
                    <table class="table table-striped">
                        <thead><tr><th>匿名编号</th><th>文件版本</th><th>提交时间</th></tr></thead>
                        <tbody>
                            @forelse($submissions as $submission)
                                <tr><td>{{ $submission->current_code }}</td><td>#{{ $submission->id }}</td><td>{{ $submission->created_at }}</td></tr>
                            @empty
                                <tr><td colspan="3" class="text-center">暂无提交记录。</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </x-panel>
            </div>
        </div>
        <x-panel title="作品与材料" flush>
            <ul class="list-group list-group-flush">
                @forelse($entries as $entry)
                    <li class="list-group-item">
                        <form class="row align-items-center" enctype="multipart/form-data" method="post" action="{{ url('units/'.$record->id.'/entries/'.$entry->id.'/materials') }}">
                            @csrf
                            <div class="col-md-5">
                                <strong>{{ $entry->title }}</strong>
                                <div class="text-muted">{{ $entry->current_code }} · {{ $entry->files ? '已交 '.$entry->files.' 版' : '待补材料' }}</div>
                            </div>
                            <div class="col-md-5 my-2"><input class="form-control-file" aria-label="{{ $entry->current_code }} 的评审材料" type="file" name="material" required></div>
                            <div class="col-md-2"><button class="btn btn-primary">提交材料</button></div>
                        </form>
                    </li>
                @empty
                    <li class="list-group-item text-center">暂无作品。</li>
                @endforelse
            </ul>
        </x-panel>
    @else
        <div class="row">
            <div class="col-md-6">
                <x-panel title="任务分派" class="card-primary" flush>
                    <ul class="list-group list-group-flush">
                        @forelse($tasks as $task)
                            <li class="list-group-item">
                                <button class="btn btn-link text-left p-0" type="button" data-toggle="collapse" data-target="#task-{{ $task->id }}" aria-controls="task-{{ $task->id }}" aria-expanded="false">
                                    <i class="fas fa-angle-down mr-1"></i>{{ $task->current_code }} · 子任务 {{ $task->number }}
                                </button>
                                <span class="float-right">{{ $task->total !== null ? '已评分' : ($task->assignment ? '待评分' : '待分派') }}</span>
                                <div class="collapse" id="task-{{ $task->id }}">
                                    <form class="pt-3" method="post" action="{{ url('units/'.$record->id.'/tasks/'.$task->id.'/assign') }}">
                                        @csrf
                                        <input type="hidden" name="material_id" value="{{ $task->material }}">
                                        <div class="form-group">
                                            <label for="reviewer-{{ $task->id }}">本单位评审员</label>
                                            <select class="form-control" id="reviewer-{{ $task->id }}" name="reviewer_id" required>
                                                <option value="">选择评审员</option>
                                                @foreach($reviewers->whereNull('disabled_at')->unique('user_id') as $reviewer)
                                                    <option value="{{ $reviewer->user_id }}">{{ $reviewer->name }} · UID {{ $reviewer->user_id }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <label class="form-group d-block">批次<input class="form-control" name="batch" value="01" required></label>
                                        @if($task->assignment)
                                            <input type="hidden" name="replaces_assignment_id" value="{{ $task->assignment }}">
                                            <label class="form-group d-block">改派原因<input class="form-control" name="replacement_reason" required></label>
                                        @endif
                                        <button class="btn btn-primary">{{ $task->assignment ? '改派' : '发放' }}</button>
                                    </form>
                                </div>
                            </li>
                        @empty
                            <li class="list-group-item text-center">暂无分配到本单位的任务。</li>
                        @endforelse
                    </ul>
                </x-panel>
                <x-panel title="本单位评审员" flush>
                    <table class="table table-striped">
                        <thead><tr><th>UID</th><th>姓名</th><th>邮箱</th><th>操作</th></tr></thead>
                        <tbody>
                            @forelse($reviewers as $reviewer)
                                <tr>
                                    <td>{{ $reviewer->user_id }}</td><td>{{ $reviewer->name }}</td><td>{{ $reviewer->email }}</td>
                                    <td>
                                        @if(\App\Services\Delegation::has(auth()->user(), 'ALL') || \App\Services\Delegation::grants(auth()->user())->where('id', $reviewer->parent_id)->exists())
                                            <form method="post" action="{{ url('grants/'.$reviewer->id.'/revoke') }}">
                                                @csrf<button class="btn btn-danger btn-sm text-nowrap">撤销委托</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center">暂无评审员。</td></tr>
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
                    <x-panel title="委托评审员" class="card-info">
                        @include('clyra.user-fields')
                        <x-slot:footer><button class="btn btn-primary">委托评审员</button></x-slot:footer>
                    </x-panel>
                </form>
            </div>
        </div>
    @endif
</x-clyra-layout>
