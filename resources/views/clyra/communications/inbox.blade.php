<x-clyra-layout :title="__('站内信')">
    <x-panel :title="__('收件箱')" class="card-outline card-info" flush>
        @if($items->isNotEmpty())
            <x-slot:tools>
                <form method="post" action="{{ route('inbox.read-all') }}">
                    @csrf
                    <button class="btn btn-default btn-sm"><i class="fas fa-check-double mr-1"></i>{{ __('全部标为已读') }}</button>
                </form>
            </x-slot:tools>
        @endif
        <table class="table table-striped table-hover">
            <thead><tr><th>{{ __('标题') }}</th><th>{{ __('状态') }}</th><th>{{ __('时间') }}</th></tr></thead>
            <tbody>
                @forelse($items as $item)
                    <tr>
                        <td class="text-break">
                            <a href="{{ route('inbox.message', $item->id) }}" @class(['font-weight-bold' => !$item->read_at])>
                                <i class="fas fa-envelope{{ $item->read_at ? '-open' : '' }} mr-2"></i>{{ \App\Services\Communications::title($item) }}
                            </a>
                        </td>
                        <td><span class="badge badge-{{ $item->read_at ? 'secondary' : 'info' }}">{{ $item->read_at ? __('已读') : __('未读') }}</span></td>
                        <td>{{ \App\Services\CompetitionSchedule::display($item->published_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center text-muted">{{ __('暂无站内信。') }}</td></tr>
                @endforelse
            </tbody>
        </table>
        <x-clyra-pages :items="$items" />
    </x-panel>
</x-clyra-layout>
