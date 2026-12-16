<x-clyra-layout :title="$entry->current_code.' · '.$entry->title" :parents="[__('竞赛管理') => route('manage.competitions'), __('比赛作品') => route('manage.competition', $entry->competition_id).'#entries']">
    <div class="row">
        <div class="col-md-6">
            <x-panel title="{{ __('评审文件') }}" class="card-primary" flush>
                <ul class="list-group list-group-flush">
                    @forelse($materials as $material)
                        <li class="list-group-item">
                            <span class="float-right text-muted">{{ $material->created_at }}</span>
                            {{ __('版本 #') }}{{ $material->id }} · {{ $material->mime }}
                        </li>
                    @empty
                        <li class="list-group-item text-center">{{ __('还没有评审文件。') }}</li>
                    @endforelse
                </ul>
                <x-slot:footer>
                    <form method="post" action="{{ route('manage.entry.materials', $entry->id) }}" enctype="multipart/form-data">
                        @csrf
                        <div class="form-group">
                            <label for="material">{{ __('上传已匿名化的评审文件') }}</label>
                            <input class="form-control-file" id="material" type="file" name="material" accept=".pdf,.jpg,.jpeg,.png,.mp3,.mp4,.webm,.txt" required>
                        </div>
                        <button class="btn btn-primary">{{ __('上传新版本') }}</button>
                    </form>
                </x-slot:footer>
            </x-panel>
        </div>
        <div class="col-md-6">
            <x-panel title="{{ __('更正编号') }}" class="card-info">
                <form method="post" action="{{ route('manage.entry.code', $entry->id) }}">
                    @csrf
                    <label for="code">{{ __('作品编号') }}</label>
                    <div class="input-group">
                        <input class="form-control" id="code" name="code" value="{{ old('code', $entry->current_code) }}" maxlength="40" required>
                        <div class="input-group-append"><button class="btn btn-primary">{{ __('保存编号') }}</button></div>
                    </div>
                </form>
            </x-panel>
        </div>
    </div>
    @if($status['complete'])
        <form method="post" action="{{ route('manage.publication', $entry->id) }}">
            @csrf
            <x-panel title="{{ __('成绩发布') }}" class="card-success">
                @if($entry->published_at)
                    @method('DELETE')
                    <p>{{ __('已发布') }} {{ $entry->published_average }} · {{ $entry->feedback }}</p>
                    <x-slot:footer><button class="btn btn-warning">{{ __('撤回发布') }}</button></x-slot:footer>
                @else
                    @foreach($scores as $score)
                        @if($score->comment)<p>{{ $score->total }} {{ __('分 ·') }} {{ $score->comment }}</p>@endif
                    @endforeach
                    <label class="d-block">{{ __('匿名反馈') }}
                        <textarea class="form-control" name="feedback" maxlength="2000" placeholder="{{ __('选手和老师只会看到平均分与此处填写的反馈。请移除姓名和单位。') }}"></textarea>
                    </label>
                    <x-slot:footer><button class="btn btn-success">{{ __('发布成绩') }}</button></x-slot:footer>
                @endif
            </x-panel>
        </form>
    @endif
    <x-panel title="{{ __('评分子任务') }}">
        <x-slot:tools>
            @if($status['complete']){{ __('平均成绩') }} <strong>{{ round($status['average'], 2) }}</strong>@endif
            <span class="badge {{ $status['complete'] ? 'badge-success' : 'badge-secondary' }}">{{ __('已评分') }} {{ $status['completed'] }} / {{ $status['required'] }}</span>
        </x-slot:tools>
        @if($reviewers->isEmpty())
            <p>{{ __('请先在') }}<a href="{{ route('system.users') }}">{{ __('用户管理') }}</a>{{ __('中授予评审员角色。') }}</p>
        @endif
        <ul class="list-group list-group-flush">
            @forelse($status['tasks'] as $task)
                <li class="list-group-item px-0">
                    <button class="btn btn-link p-0" type="button" data-toggle="collapse" data-target="#task-{{ $task['id'] }}" aria-controls="task-{{ $task['id'] }}" aria-expanded="false">
                        <i class="fas fa-angle-down mr-1"></i>{{ __('第 :number 个任务', ['number' => $task['number']]) }}
                    </button>
                    <span class="float-right">
                        {{ $task['total'] !== null ? $task['total'].' '.__('分') : ($task['assignment_id'] ? __('已发放，待评分') : __('待分配')) }}
                    </span>
                    <div class="collapse" id="task-{{ $task['id'] }}">
                        @if($entry->published_at)
                            <p>{{ __('成绩已发布，请先撤回发布。') }}</p>
                        @elseif($materials->isNotEmpty() && $reviewers->isNotEmpty())
                            <form method="post" action="{{ route('manage.assign', [$entry->id, $task['id']]) }}" class="pt-3">
                                @csrf
                                @if($task['assignment_id'])
                                    @php($current = collect($status['assignment_history'])->firstWhere('id', $task['assignment_id']))
                                    <p>{{ __('当前评审员') }} {{ $reviewers->firstWhere('id', $current['user_id'])?->name ?? __('账户 #').$current['user_id'] }} {{ __('· 文件版本 #') }}{{ $current['material_id'] }}</p>
                                    @if($task['total'] !== null)<p class="text-muted">{{ __('改派后，此次评分转入历史记录，等待重新评分。') }}</p>@endif
                                    <input type="hidden" name="replaces_assignment_id" value="{{ $task['assignment_id'] }}">
                                    <label class="form-group d-block">{{ __('改派原因') }}<input class="form-control" name="replacement_reason" maxlength="255" required></label>
                                @endif
                                <div class="form-row">
                                    <label class="form-group col-md-6">{{ __('评审员') }}
                                        <select class="form-control" name="reviewer_id" required>
                                            <option value="">{{ __('选择评审员') }}</option>
                                            @foreach($reviewers as $reviewer)
                                                <option value="{{ $reviewer->id }}">{{ $reviewer->name }} · {{ $reviewer->email }}</option>
                                            @endforeach
                                        </select>
                                    </label>
                                    <label class="form-group col-md-3">{{ __('文件版本') }}
                                        <select class="form-control" name="material_id" required>
                                            @foreach($entry->contestant_id ? $materials->take(1) : $materials as $material)<option value="{{ $material->id }}">{{ __('版本 #') }}{{ $material->id }}</option>@endforeach
                                        </select>
                                    </label>
                                    <label class="form-group col-md-3">{{ __('发放批次') }}<input class="form-control" name="batch" maxlength="40" value="01" required></label>
                                </div>
                                <button class="btn btn-primary">{{ $task['assignment_id'] ? __('改派并发放') : __('分配并发放') }}</button>
                            </form>
                        @else
                            <p class="my-2 text-muted">{{ __('发放任务需要评审文件和可用评审员。') }}</p>
                        @endif
                    </div>
                </li>
            @empty
                <li class="list-group-item px-0">{{ __('请上传评审文件，然后在') }}<a href="{{ route('manage.competition', $entry->competition_id) }}#rules">{{ __('评分设置') }}</a>{{ __('中生成子任务。') }}</li>
            @endforelse
        </ul>
    </x-panel>
    @if($status['assignment_history'])
        <x-panel title="{{ __('分配历史') }}" flush>
            <table class="table table-striped">
                <thead><tr><th>{{ __('任务') }}</th><th>{{ __('发放时编号') }}</th><th>{{ __('批次') }}</th><th>{{ __('评审员') }}</th><th>{{ __('文件版本') }}</th><th>{{ __('成绩') }}</th><th>{{ __('状态') }}</th></tr></thead>
                <tbody>
                    @foreach($status['assignment_history'] as $item)
                        <tr>
                            <td>{{ $item['number'] }}</td><td>{{ $item['entry_code'] }}</td><td>{{ $item['batch'] }}</td>
                            <td>{{ $reviewers->firstWhere('id', $item['user_id'])?->name ?? __('账户 #').$item['user_id'] }}</td>
                            <td>#{{ $item['material_id'] }}</td><td>{{ $item['total'] ?? __('待评分') }}</td>
                            <td>{{ $item['revoked_at'] ? __('已改派 · ').$item['replacement_reason'] : __('当前分配') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-panel>
    @endif
    @foreach($scores as $score)
        @continue($entry->published_at)
        <form method="post" action="{{ url('system/scores/'.$score->assignment_id) }}">
            @csrf
            <input type="hidden" name="previous" value="{{ hash('sha256', $score->dimensions) }}">
            <x-panel :title="__('更正评分 #').$score->id" class="card-outline card-warning collapsed-card">
                <x-slot:tools><button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="{{ __('展开评分更正') }}"><i class="fas fa-plus"></i></button></x-slot:tools>
                @php($values = json_decode($score->dimensions, true))
                <div class="form-row">
                    @foreach(json_decode($score->rubric, true) as $dimension)
                        <label class="form-group col-md-4">{{ $dimension['label'] }}
                            <input class="form-control" required type="number" name="dimensions[{{ $dimension['key'] }}]" min="0" max="{{ $dimension['max'] }}" value="{{ $values[$dimension['key']] }}">
                        </label>
                    @endforeach
                </div>
                <label class="form-group d-block">{{ __('更正原因') }}<input class="form-control" name="reason" required maxlength="255"></label>
                <x-slot:footer><button class="btn btn-primary">{{ __('保存更正') }}</button></x-slot:footer>
            </x-panel>
        </form>
    @endforeach
    @if($revisions->isNotEmpty())
        <x-panel title="{{ __('成绩更正记录') }}" flush>
            <table class="table table-striped">
                <thead><tr><th>{{ __('评分') }}</th><th>{{ __('更正人') }}</th><th>{{ __('时间') }}</th><th>{{ __('原因') }}</th><th>{{ __('分项变化') }}</th></tr></thead>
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
