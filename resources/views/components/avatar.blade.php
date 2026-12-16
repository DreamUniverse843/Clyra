@props(['user', 'size' => 34])
@if($user->avatar_path)
    <img {{ $attributes->class('rounded-sm elevation-1') }} src="{{ route('avatar.show', $user) }}" width="{{ $size }}" height="{{ $size }}" alt="{{ __(':name 的头像', ['name' => $user->name]) }}">
@else
    <i {{ $attributes->class(['fas fa-user-circle fa-fw', 'fa-2x' => $size === 34, 'fa-5x' => $size > 34]) }} aria-hidden="true"></i>
@endif
