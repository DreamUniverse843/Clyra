<x-clyra-layout :title="$entry->current_code.' · '.$entry->title" :parents="['竞赛管理' => route('manage.competitions'), '比赛作品' => route('manage.competition', $entry->competition_id).'#entries']">
    <div class="row">
        <div class="col-md-6">
            <x-panel title="评审文件" class="card-primary" flush>
                <ul class="list-group list-group-flush">
                    @forelse($materials as $material)
                        <li class="list-group-item">
                            <span class="float-right text-muted">{{ $material->created_at }}</span>
                            版本 #{{ $material->id }} · {{ $material->mime }}
                        </li>
                    @empty
                        <li class="list-group-item text-center">还没有评审文件。</li>
                    @endforelse
                </ul>
                <x-slot:footer>
                    <form method="post" action="{{ route('manage.entry.materials', $entry->id) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label for="material">上传已匿名化的评审文件</label>
                            <input class="form-control-file" id="material" type="file" name="material" accept=".pdf,.jpg,.jpeg,.png,.mp3,.mp4,.webm,.txt" required>
                        </div>
                        <button class="btn btn-primary">上传新版本</button>
                    </form>
                </x-slot:footer>
            </x-panel>
        </div>
        <div class="col-md-6">
            <x-panel title="更正编号" class="card-info">
                <form method="post" action="{{ route('manage.entry.code', $entry->id) }}">
                    @csrf
                    <label for="code">作品编号</label>
                    <div class="input-group">
                        <input class="form-control" id="code" name="code" value="{{ old('code', $entry->current_code) }}" maxlength="40" required>
                        <div class="input-group-append"><button class="btn btn-primary">保存编号</button></div>
                    </div>
                </form>
            </x-panel>
        </div>
    </div>
    <x-panel title="评分子任务">
        <x-slot:tools>
            @if($status['complete'])平均成绩 <strong>{{ round($status['average'], 2) }}</strong>@endif
            <span class="badge {{ $status['complete'] ? 'badge-success' : 'badge-secondary' }}">已评分 {{ $status['completed'] }} / {{ $status['required'] }}</span>
        </x-slot:tools>
        @if($reviewers->isEmpty())
            <p>请先在<a href="{{ route('system.users') }}">用户管理</a>中授予评审员角色。</p>
        @endif
        <ul class="list-group list-group-flush">
            @forelse($status['tasks'] as $task)
                <li class="list-group-item px-0">
                    <button class="btn btn-link p-0" type="button" data-toggle="collapse" data-target="#task-{{ $task['id'] }}" aria-controls="task-{{ $task['id'] }}" aria-expanded="false">
                        <i class="fas fa-angle-down mr-1"></i>第 {{ $task['number'] }} 个任务
                    </button>
                    <span class="float-right">
                        {{ $task['total'] !== null ? $task['total'].' 分' : ($task['assignment_id'] ? '已发放，待评分' : '待分配') }}
                    </span>
                    <div class="collapse" id="task-{{ $task['id'] }}">
                        @if($materials->isNotEmpty() && $reviewers->isNotEmpty())
                            <form method="post" action="{{ route('manage.assign', [$entry->id, $task['id']]) }}" class="pt-3">
                                @csrf
                                @if($task['assignment_id'])
                                    @php($current = collect($status['assignment_history'])->firstWhere('id', $task['assignment_id']))
                                    <p>当前评审员 {{ $reviewers->firstWhere('id', $current['user_id'])?->name ?? '账户 #'.$current['user_id'] }} · 文件版本 #{{ $current['material_id'] }}</p>
                                    @if($task['total'] !== null)<p class="text-muted">改派后，此次评分转入历史记录，等待重新评分。</p>@endif
                                    <input type="hidden" name="replaces_assignment_id" value="{{ $task['assignment_id'] }}">
                                    <label class="form-group d-block">改派原因<input class="form-control" name="replacement_reason" maxlength="255" required></label>
                                @endif
                                <div class="form-row">
                                    <label class="form-group col-md-6">评审员
                                        <select class="form-control" name="reviewer_id" required>
                                            <option value="">选择评审员</option>
                                            @foreach($reviewers as $reviewer)
                                                <option value="{{ $reviewer->id }}">{{ $reviewer->name }} · {{ $reviewer->email }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="form-group col-md-3">文件版本
                                        <select class="form-control" name="material_id" required>
                                            @foreach($materials as $material)<option value="{{ $material->id }}">版本 #{{ $material->id }}</option>@endforeach
                                        </select>
                                    </label>
                                    <label class="form-group col-md-3">发放批次<input class="form-control" name="batch" maxlength="40" value="01" required></label>
                                </div>
                                <button class="btn btn-primary">{{ $task['assignment_id'] ? '改派并发放' : '分配并发放' }}</button>
                            </form>
                        @else
                            <p class="my-2 text-muted">发放任务需要评审文件和可用评审员。</p>
                        @endif
                    </div>
                </li>
            @empty
                <li class="list-group-item px-0">请上传评审文件，然后在<a href="{{ route('manage.competition', $entry->competition_id) }}#rules">评分设置</a>中生成子任务。</li>
            @endforelse
        </ul>
    </x-panel>
    @if($status['assignment_history'])
        <x-panel title="分配历史" flush>
            <table class="table table-striped">
                <thead><tr><th>任务</th><th>发放时编号</th><th>批次</th><th>评审员</th><th>文件版本</th><th>成绩</th><th>状态</th></tr></thead>
                <tbody>
                    @foreach($status['assignment_history'] as $item)
                        <tr>
                            <td>{{ $item['number'] }}</td><td>{{ $item['entry_code'] }}</td><td>{{ $item['batch'] }}</td>
                            <td>{{ $reviewers->firstWhere('id', $item['user_id'])?->name ?? '账户 #'.$item['user_id'] }}</td>
                            <td>#{{ $item['material_id'] }}</td><td>{{ $item['total'] ?? '待评分' }}</td>
                            <td>{{ $item['revoked_at'] ? '已改派 · '.$item['replacement_reason'] : '当前分配' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-panel>
    @endif
    @foreach($scores as $score)
        <form method="post" action="{{ url('system/scores/'.$score->assignment_id) }}">
            @csrf
            <input type="hidden" name="previous" value="{{ hash('sha256', $score->dimensions) }}">
            <x-panel :title="'更正评分 #'.$score->id" class="card-outline card-warning collapsed-card">
                <x-slot:tools><button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="展开评分更正"><i class="fas fa-plus"></i></button></x-slot:tools>
                @php($values = json_decode($score->dimensions, true))
                <div class="form-row">
                    @foreach(json_decode($score->rubric, true) as $dimension)
                        <label class="form-group col-md-4">{{ $dimension['label'] }}
                            <input class="form-control" required type="number" name="dimensions[{{ $dimension['key'] }}]" min="0" max="{{ $dimension['max'] }}" value="{{ $values[$dimension['key']] }}">
                        </label>
                    @endforeach
                </div>
                <label class="form-group d-block">更正原因<input class="form-control" name="reason" required maxlength="255"></label>
                <x-slot:footer><button class="btn btn-primary">保存更正</button></x-slot:footer>
            </x-panel>
        </form>
    @endforeach
    @if($revisions->isNotEmpty())
        <x-panel title="成绩更正记录" flush>
            <table class="table table-striped">
                <thead><tr><th>评分</th><th>更正人</th><th>时间</th><th>原因</th><th>分项变化</th></tr></thead>
                <tbody>
                    @foreach($revisions as $revision)
                        <tr>
                            <td>#{{ $revision->score_id }}</td><td>{{ $revision->name }}</td><td>{{ $revision->created_at }}</td><td>{{ $revision->reason }}</td>
                            <td class="text-break">{{ $revision->previous_dimensions }} → {{ $revision->dimensions }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-panel>
    @endif
</x-clyra-layout>
