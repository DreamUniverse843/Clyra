<x-clyra-layout title="竞赛管理">
    <h1>竞赛管理</h1>
    <div class="columns">
        <section class="panel">
            <h2>比赛</h2>
            @forelse ($competitions as $competition)
                <a class="list-row" href="{{ route('manage.competition', $competition->id) }}">
                    <strong>{{ $competition->name }}</strong>
                    <span class="tag">每件 {{ $competition->required_tasks }} 次评分</span>
                </a>
            @empty
                <p class="muted">还没有比赛。</p>
            @endforelse
            <x-clyra-pages :items="$competitions" />
        </section>

        <section class="panel">
            <h2>创建比赛</h2>
            <form method="POST" action="{{ route('manage.competitions.store') }}" class="stack">
                @csrf
                <label>比赛名称<input name="name" value="{{ old('name') }}" maxlength="255" required></label>
                <label>每件作品应评分任务数<input type="number" name="required_tasks" value="{{ old('required_tasks', 2) }}" min="1" max="20" required></label>
                <fieldset>
                    <legend>评分维度</legend>
                    <div id="rubric-rows" class="stack">
                        @foreach (old('rubric', [
                            ['key' => 'content', 'label' => '内容', 'max' => 60],
                            ['key' => 'form', 'label' => '形式', 'max' => 40],
                        ]) as $index => $dimension)
                            <div class="rubric-row">
                                <label>名称<input name="rubric[{{ $index }}][label]" value="{{ $dimension['label'] ?? '' }}" maxlength="100" required></label>
                                <label>代码<input name="rubric[{{ $index }}][key]" value="{{ $dimension['key'] ?? '' }}" pattern="[a-z][a-z0-9_]{0,39}" required></label>
                                <label>满分<input type="number" name="rubric[{{ $index }}][max]" value="{{ $dimension['max'] ?? '' }}" min="1" max="10000" required></label>
                                <button class="quiet" type="button" data-remove>删除</button>
                            </div>
                        @endforeach
                    </div>
                    <button id="add-dimension" class="secondary" type="button">添加维度</button>
                </fieldset>
                <button>创建比赛</button>
            </form>
        </section>
    </div>
    <template id="rubric-template">
        <div class="rubric-row">
            <label>名称<input data-field="label" maxlength="100" required></label>
            <label>代码<input data-field="key" pattern="[a-z][a-z0-9_]{0,39}" required></label>
            <label>满分<input data-field="max" type="number" min="1" max="10000" required></label>
            <button class="quiet" type="button" data-remove>删除</button>
        </div>
    </template>
    <script src="{{ asset('clyra-rubric.js') }}" defer></script>
</x-clyra-layout>
