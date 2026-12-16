<x-clyra-layout :title="__('通知与公告')">
    <x-panel :title="__('发布记录')" class="card-outline card-primary" flush>
        <x-slot:tools>
            <a class="btn btn-primary btn-sm" href="{{ route('communications.new') }}"><i class="fas fa-plus mr-1"></i>{{ __('新建通知') }}</a>
        </x-slot:tools>
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>{{ __('标题') }}</th><th>{{ __('发布方式') }}</th><th>{{ __('收件人') }}</th>
                    <th>{{ __('已读 / 送达') }}</th><th>{{ __('状态') }}</th><th>{{ __('创建人') }}</th><th>{{ __('发布时间') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td class="text-break"><a href="{{ route('communications.edit', $item->id) }}">{{ \App\Services\Communications::title($item) }}</a></td>
                        <td>{{ __(\App\Services\Communications::KINDS[$item->kind]) }}</td>
                        <td>
                            @if($item->kind === 'announcement')
                                —
                            @elseif($item->receiver === 'role')
                                {{ __(\App\Services\Delegation::LABELS[$item->target]) }}
                            @else
                                {{ __(\App\Services\Communications::RECEIVERS[$item->receiver]) }} {{ $item->target }}
                            @endif
                        </td>
                        <td>{{ $item->delivered ? $item->opened.' / '.$item->delivered : '—' }}</td>
                        <td>{{ __(\App\Services\Communications::STATES[$item->status]) }}</td>
                        <td>{{ $item->author }}</td>
                        <td>{{ \App\Services\CompetitionSchedule::display($item->published_at) ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center">{{ __('暂无发布记录。') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <x-clyra-pages :items="$items" />
    </x-panel>
</x-clyra-layout>
