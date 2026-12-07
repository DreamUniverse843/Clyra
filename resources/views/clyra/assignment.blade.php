<x-clyra-layout :title="'评审任务 #'.$assignment['id']">
    <a class="back" href="{{ route('review.assignments') }}">← 我的评审</a>
    <div class="heading entry-heading">
        <h1>评审任务 #{{ $assignment['id'] }}</h1>
        <span class="tag {{ $assignment['submitted'] ? 'complete' : '' }}">{{ $assignment['submitted'] ? '已提交' : '待评分' }}</span>
    </div>
    <div class="columns">
        <section class="panel">
            <h2>评审文件</h2>
            <a class="button secondary" href="{{ route('review.material', $assignment['id']) }}">下载评审文件</a>
        </section>
        <section class="panel">
            <h2>评分</h2>
            @if ($assignment['submitted'])
                <p class="total">综合成绩 <strong>{{ $assignment['total'] }}</strong></p>
            @else
                <form method="POST" action="{{ route('review.score', $assignment['id']) }}" class="stack">
                    @csrf
                    @foreach ($assignment['rubric'] as $dimension)
                        <label>{{ $dimension['label'] }} <small>满分 {{ $dimension['max'] }}</small>
                            <input type="number" name="dimensions[{{ $dimension['key'] }}]" min="0" max="{{ $dimension['max'] }}" step="1" value="{{ old('dimensions.'.$dimension['key']) }}" required>
                        </label>
                    @endforeach
                    <button>提交评分</button>
                </form>
            @endif
        </section>
    </div>
</x-clyra-layout>
