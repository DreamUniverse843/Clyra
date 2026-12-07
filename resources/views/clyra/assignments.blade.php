<x-clyra-layout title="我的评审">
    <h1>我的评审</h1>
    <section class="panel">
        @forelse ($assignments as $assignment)
            <a class="list-row" href="{{ route('review.assignment', $assignment['id']) }}">
                <strong>评审任务 #{{ $assignment['id'] }}</strong>
                <span class="tag {{ $assignment['submitted'] ? 'complete' : '' }}">{{ $assignment['submitted'] ? '已提交 · '.$assignment['total'].' 分' : '待评分' }}</span>
            </a>
        @empty
            <p class="muted">目前没有分配给你的任务。</p>
        @endforelse
    </section>
</x-clyra-layout>
