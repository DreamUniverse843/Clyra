<x-clyra-layout :title="'评审任务 #'.$assignment['id']">
    <a class="d-inline-block mb-3" href="{{ route('review.assignments') }}">← 我的评审</a>
    <div class="d-flex align-items-center justify-content-between mb-3">
        <span class="badge {{ $assignment['submitted'] ? 'badge-success' : 'badge-secondary' }}">{{ $assignment['submitted'] ? '已提交' : '待评分' }}</span>
    </div>
    <div class="card-deck">
        <section class="card card-body">
            <h2>评审文件</h2>
            <a class="btn btn-default" href="{{ route('review.material', $assignment['id']) }}">下载评审文件</a>
        </section>
        <section class="card card-body">
            <h2>评分</h2>
            @if ($assignment['submitted'])
                <p class="lead">综合成绩 <strong>{{ $assignment['total'] }}</strong></p>
            @else
                <form method="POST" action="{{ route('review.score', $assignment['id']) }}" >
                    @csrf
                    @foreach ($assignment['rubric'] as $dimension)
                        <label class="form-group d-block">{{ $dimension['label'] }} <small>满分 {{ $dimension['max'] }}</small>
                            <input class="form-control" type="number" name="dimensions[{{ $dimension['key'] }}]" min="0" max="{{ $dimension['max'] }}" step="1" value="{{ old('dimensions.'.$dimension['key']) }}" required>
                        </label>
                    @endforeach
                    <button class="btn btn-primary">提交评分</button>
                </form>
            @endif
        </section>
    </div>
</x-clyra-layout>
