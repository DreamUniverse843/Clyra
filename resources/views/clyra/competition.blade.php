<x-clyra-layout :title="$competition->name">
    <a class="back" href="{{ route('manage.competitions') }}">← 竞赛管理</a>
    <h1>{{ $competition->name }}</h1>
    <div class="columns">
        <section class="panel">
            <h2>评分设置</h2>
            <div class="tags">
                @foreach ($rubric as $dimension)
                    <span class="tag">{{ $dimension['label'] }} · {{ $dimension['max'] }} 分</span>
                @endforeach
            </div>
            <form method="POST" action="{{ route('manage.task-count', $competition->id) }}" class="inline">
                @csrf
                <label>每件作品应评分任务数<input type="number" name="required_tasks" min="1" max="20" value="{{ old('required_tasks', $competition->required_tasks) }}" required></label>
                <button class="secondary">保存</button>
            </form>
            <form method="POST" action="{{ route('manage.tasks.generate', $competition->id) }}" class="actions">
                @csrf
                <button class="secondary" name="preview" value="1">预览</button>
                <button name="preview" value="0">生成评分子任务</button>
            </form>
            @if ($summary = session('task_summary'))
                <div class="notice" role="status">
                    <strong>{{ session('preview_only') ? '预览结果' : '生成结果' }}</strong>
                    <p>可送审 {{ $summary['eligible_entries'] }} 件 · 应有 {{ $summary['required'] }} 个 · 原有 {{ $summary['existing'] }} 个 · {{ session('preview_only') ? '待生成 '.$summary['to_generate'] : '已生成 '.$summary['generated'] }} 个</p>
                    @if ($summary['blocked_entries'])
                        <details><summary>缺评审文件 · {{ count($summary['blocked_entries']) }} 件</summary><p>{{ implode('、', $summary['blocked_entries']) }}</p></details>
                    @endif
                </div>
            @endif
        </section>
        <section class="panel">
            <h2>登记作品</h2>
            <form method="POST" action="{{ route('manage.entries.store', $competition->id) }}" class="stack">
                @csrf
                <label>作品编号<input name="code" value="{{ old('code') }}" maxlength="40" required></label>
                <label>作品名称<input name="title" value="{{ old('title') }}" maxlength="255" required></label>
                <button>登记作品</button>
            </form>
        </section>
    </div>
    <section class="panel">
        <div class="heading"><h2>作品</h2><span class="muted">{{ $entries->total() }} 件</span></div>
        <div class="table-wrap"><table>
            <thead><tr><th>作品编号</th><th>作品名称</th><th>评分进度</th><th>操作</th></tr></thead>
            <tbody>
            @forelse ($entries as $entry)
                <tr><td class="number">{{ $entry->current_code }}</td><td>{{ $entry->title }}</td>
                    <td><span class="tag {{ $entry->completed == $competition->required_tasks ? 'complete' : '' }}">{{ $entry->completed }} / {{ $competition->required_tasks }}</span></td>
                    <td><a href="{{ route('manage.entry', $entry->id) }}">查看作品</a></td></tr>
            @empty
                <tr><td colspan="4" class="muted">还没有登记作品。</td></tr>
            @endforelse
            </tbody>
        </table></div>
        <x-clyra-pages :items="$entries" />
    </section>
</x-clyra-layout>
