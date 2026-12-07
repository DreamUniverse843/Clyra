<x-clyra-layout :title="$entry->current_code">
    <a class="back" href="{{ route('manage.competition', $entry->competition_id) }}">← 比赛作品</a>
    <div class="heading entry-heading"><h1>{{ $entry->current_code }} · {{ $entry->title }}</h1>
        <span class="tag {{ $status['complete'] ? 'complete' : '' }}">已评分 {{ $status['completed'] }} / {{ $status['required'] }}</span>
    </div>
    @if ($status['complete'])<p class="total">平均成绩 <strong>{{ round($status['average'], 2) }}</strong></p>@endif
    <div class="columns">
        <section class="panel">
            <h2>评审文件</h2>
            <form method="POST" action="{{ route('manage.entry.materials', $entry->id) }}" enctype="multipart/form-data" class="stack">
                @csrf
                <label>上传已匿名化的评审文件<input type="file" name="material" accept=".pdf,.jpg,.jpeg,.png,.mp3,.mp4,.webm,.txt" required></label>
                <button>上传新版本</button>
            </form>
            @forelse ($materials as $material)
                <div class="list-row">
                    <strong>版本 #{{ $material->id }}</strong>
                    <span class="muted">{{ $material->mime }} · {{ $material->created_at }}</span>
                </div>
            @empty
                <p class="muted">还没有评审文件。</p>
            @endforelse
        </section>
        <section class="panel">
            <h2>更正编号</h2>
            <form method="POST" action="{{ route('manage.entry.code', $entry->id) }}" class="stack">
                @csrf
                <label>作品编号<input name="code" value="{{ old('code', $entry->current_code) }}" maxlength="40" required></label>
                <button class="secondary">保存编号</button>
            </form>
        </section>
    </div>
    <section class="panel">
        <h2>评分子任务</h2>
        @if ($reviewers->isEmpty())
            <p class="muted">请先通过 Artisan 命令创建评审员账户。</p>
        @endif
        @forelse ($status['tasks'] as $task)
            <details class="task">
                <summary>
                    <strong>第 {{ $task['number'] }} 个任务</strong>
                    @if ($task['total'] !== null)
                        <span class="tag complete">{{ $task['total'] }} 分</span>
                    @elseif ($task['assignment_id'])
                        <span class="tag">已发放，待评分</span>
                    @else
                        <span class="tag">待分配</span>
                    @endif
                </summary>
                @if ($materials->isNotEmpty() && $reviewers->isNotEmpty())
                    <form method="POST" action="{{ route('manage.assign', [$entry->id, $task['id']]) }}" class="stack task-form">
                        @csrf
                        @if ($task['assignment_id'])
                            @php($current = collect($status['assignment_history'])->firstWhere('id', $task['assignment_id']))
                            <p class="muted">当前评审员 {{ $reviewers->firstWhere('id', $current['user_id'])?->name ?? '账户 #'.$current['user_id'] }} · 文件版本 #{{ $current['material_id'] }}</p>
                            @if ($task['total'] !== null)<p class="muted">改派后，此次评分转入历史记录，等待重新评分。</p>@endif
                            <input type="hidden" name="replaces_assignment_id" value="{{ $task['assignment_id'] }}">
                            <label>改派原因<input name="replacement_reason" maxlength="255" required></label>
                        @endif
                        <div class="assignment-fields">
                            <label>评审员<select name="reviewer_id" required>
                                <option value="">选择评审员</option>
                                @foreach ($reviewers as $reviewer)
                                    <option value="{{ $reviewer->id }}">{{ $reviewer->name }} · {{ $reviewer->email }}</option>
                                @endforeach
                            </select></label>
                            <label>文件版本<select name="material_id" required>
                                @foreach ($materials as $material)
                                    <option value="{{ $material->id }}">版本 #{{ $material->id }}</option>
                                @endforeach
                            </select></label>
                            <label>发放批次<input name="batch" maxlength="40" value="01" required></label>
                        </div>
                        <button>{{ $task['assignment_id'] ? '改派并发放' : '分配并发放' }}</button>
                    </form>
                @endif
            </details>
        @empty
            <p class="muted">请上传评审文件，然后在比赛页面生成子任务。</p>
        @endforelse
    </section>
    @if ($status['assignment_history'])
        <section class="panel">
            <h2>分配历史</h2>
            <div class="table-wrap"><table>
                <thead><tr><th>任务</th><th>发放时编号</th><th>批次</th><th>评审员</th><th>文件版本</th><th>成绩</th><th>状态</th></tr></thead>
                <tbody>
                @foreach ($status['assignment_history'] as $item)
                    <tr>
                        <td>{{ $item['number'] }}</td><td>{{ $item['entry_code'] }}</td><td>{{ $item['batch'] }}</td>
                        <td>{{ $reviewers->firstWhere('id', $item['user_id'])?->name ?? '账户 #'.$item['user_id'] }}</td>
                        <td>#{{ $item['material_id'] }}</td><td>{{ $item['total'] ?? '待评分' }}</td>
                        <td>{{ $item['revoked_at'] ? '已改派 · '.$item['replacement_reason'] : '当前分配' }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        </section>
    @endif
@foreach($scores as $score)<details class="panel"><summary>更正评分 #{{ $score->id }}</summary>
<form class="stack" method="post" action="{{ url('system/scores/'.$score->assignment_id) }}">@csrf<input type="hidden" name="previous" value="{{ hash('sha256',$score->dimensions) }}">
@foreach(json_decode($score->rubric,true) as $d)<label>{{ $d['label'] }}<input required type="number" name="dimensions[{{ $d['key'] }}]" min="0" max="{{ $d['max'] }}" value="{{ json_decode($score->dimensions,true)[$d['key']] }}"></label>@endforeach
<label>更正原因<input name="reason" required maxlength="255"></label><button>保存更正</button></form></details>@endforeach
@if($revisions->isNotEmpty())<section class="panel"><h2>成绩更正记录</h2>@foreach($revisions as $r)<p>#{{ $r->score_id }} · {{ $r->name }} · {{ $r->created_at }} · {{ $r->reason }}<br>{{ $r->previous_dimensions }} → {{ $r->dimensions }}</p>@endforeach</section>@endif
</x-clyra-layout>
