@forelse($roles->get($user->id, collect())->pluck('role')->unique() as $role)
    {{ __(\App\Services\Delegation::LABELS[$role]) }}{{ $loop->last ? '' : __('、') }}
@empty
    <span class="text-muted">{{ __('暂无授权') }}</span>
@endforelse
