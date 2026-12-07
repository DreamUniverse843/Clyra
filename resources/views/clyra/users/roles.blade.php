@forelse($roles->get($user->id, collect())->pluck('role')->unique() as $role)
    <span class="badge badge-info">{{ \App\Services\Delegation::LABELS[$role] }}</span>
@empty
    <span class="text-muted">暂无授权</span>
@endforelse
