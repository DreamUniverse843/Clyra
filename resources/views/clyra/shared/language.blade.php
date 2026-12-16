<form method="get" class="d-inline-block" action="{{ request()->routeIs('setup.complete') ? route('workspaces') : request()->url() }}">
    <select name="lang" class="{{ $selectClass }}" aria-label="{{ __('选择语言') }}" onchange="this.form.submit()">
        @foreach(\App\Http\Middleware\SetLocale::LANGUAGES as $locale => $label)
            <option value="{{ $locale }}" lang="{{ str_replace('_', '-', $locale) }}" @selected(app()->getLocale() === $locale)>{{ $label }}</option>
        @endforeach
    </select>
    <noscript><button class="btn btn-primary btn-sm">{{ __('保存') }}</button></noscript>
</form>
