<x-clyra-layout title="{{ __('我的评审') }}">
    <section class="card">
        <div class="card-body table-responsive p-0">
            <table class="table table-striped">
                <thead><tr><th>{{ __('评审任务') }}</th><th>{{ __('状态') }}</th><th>{{ __('成绩') }}</th><th>{{ __('操作') }}</th></tr></thead>
                <tbody>
                    @forelse($assignments as $assignment)
                        <tr>
                            <td>#{{ $assignment['id'] }}</td>
                            <td>{{ $assignment['submitted'] ? __('已提交') : ($assignment['draft'] ? __('已暂存') : __('待评分')) }}</td>
                            <td>{{ $assignment['submitted'] ? $assignment['total'].' '.__('分') : '—' }}</td>
                            <td><a class="btn btn-sm {{ $assignment['submitted'] ? 'btn-default' : 'btn-primary' }}" href="{{ route('review.assignment', $assignment['id']) }}">{{ $assignment['submitted'] ? __('查看') : __('评分') }}</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center">{{ __('目前没有分配给你的任务。') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</x-clyra-layout>
