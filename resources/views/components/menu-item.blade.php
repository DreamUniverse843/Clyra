@props(['icon', 'href', 'active'])
<li class="nav-item">
    <a href="{{ $href }}" @class(['nav-link', 'active' => $active]) @if($active) aria-current="page" @endif>
        <i class="nav-icon fas fa-{{ $icon }}"></i>
        <p class="ml-1">{{ $slot }}</p>
    </a>
</li>
