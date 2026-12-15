@props(['title', 'flush' => false])
<section {{ $attributes->class('card') }}>
    <div class="card-header">
        <h3 class="card-title">{{ $title }}</h3>
        @isset($tools)<div class="card-tools">{{ $tools }}</div>@endisset
    </div>
    <div @class(['card-body', 'p-0 table-responsive' => $flush])>{{ $slot }}</div>
    @isset($footer)<div class="card-footer">{{ $footer }}</div>@endisset
</section>
