<x-clyra-layout title="我的评审">
    <section class="card card-body">
        @forelse ($assignments as $assignment)
            <a class="list-group-item d-flex justify-content-between flex-wrap" href="{{ route('review.assignment', $assignment['id']) }}">
                <strong>评审任务 #{{ $assignment['id'] }}</strong>
                <span class="badge {{ $assignment['submitted'] ? 'badge-success' : 'badge-secondary' }}">{{ $assignment['submitted'] ? '已提交 · '.$assignment['total'].' 分' : '待评分' }}</span>
            </a>
        @empty
            <p class="text-muted">目前没有分配给你的任务。</p>
        @endforelse
    </section>
</x-clyra-layout>
