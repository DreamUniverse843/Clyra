<x-clyra-layout title="我的评审">
    <section class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-striped">
                <thead><tr><th>评审任务</th><th>状态</th><th>成绩</th><th>操作</th></tr></thead>
                <tbody>
                    @forelse($assignments as $assignment)
                        <tr>
                            <td>#{{ $assignment['id'] }}</td>
                            <td>{{ $assignment['submitted'] ? '已提交' : '待评分' }}</td>
                            <td>{{ $assignment['submitted'] ? $assignment['total'].' 分' : '—' }}</td>
                            <td><a class="btn btn-sm {{ $assignment['submitted'] ? 'btn-default' : 'btn-primary' }}" href="{{ route('review.assignment', $assignment['id']) }}">{{ $assignment['submitted'] ? '查看' : '评分' }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">目前没有分配给你的任务。</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-clyra-layout>
