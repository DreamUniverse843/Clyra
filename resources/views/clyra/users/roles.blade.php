@forelse($roles->get($user->id, collect())->pluck('role')->unique() as $role)
    {{ \App\Services\Delegation::LABELS[$role] }}{{ $loop->last ? '' : '、' }}
@empty
    <span class="text-muted">暂无授权</span>
@endforelse
