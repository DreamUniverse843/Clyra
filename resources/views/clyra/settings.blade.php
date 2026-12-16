<form method="post" action="{{ route('system.settings') }}">
    @csrf
    <div class="row">
        <div class="col-lg-6">
            <x-panel :title="__('站点信息')" class="card-primary" id="settings">
                <div class="form-group">
                    <label for="name">{{ __('系统名称') }}</label>
                    <input class="form-control" id="name" name="name" value="{{ old('name', $settings->name) }}" maxlength="100" required>
                </div>
                <div class="form-group">
                    <label for="description">{{ __('站点简介') }}</label>
                    <textarea class="form-control" id="description" name="description" rows="2" maxlength="255">{{ old('description', $settings->description) }}</textarea>
                </div>
                <div class="form-group">
                    <label for="site_url">{{ __('站点主页') }}</label>
                    <input class="form-control" type="url" id="site_url" name="site_url" value="{{ old('site_url', $settings->site_url) }}" maxlength="500">
                    <small class="form-text text-muted">{{ __('点击登录页的站点名称时打开此地址。') }}</small>
                </div>
                <div class="form-group">
                    <label for="contact_email">{{ __('联系邮箱') }}</label>
                    <input class="form-control" type="email" id="contact_email" name="contact_email" value="{{ old('contact_email', $settings->contact_email) }}" maxlength="254">
                    <small class="form-text text-muted">{{ __('显示在站点公告下方，登录前可见。') }}</small>
                </div>
                <a href="{{ route('appearance') }}#footer-settings">{{ __('编辑底栏与项目署名') }}</a>
            </x-panel>
        </div>
        <div class="col-lg-6">
            <x-panel :title="__('常规设置')" class="card-info">
                <div class="form-group">
                    <label for="default_locale">{{ __('默认语言') }}</label>
                    <select class="form-control" id="default_locale" name="default_locale">
                        @foreach(\App\Http\Middleware\SetLocale::LANGUAGES as $locale => $label)
                            <option value="{{ $locale }}" @selected(old('default_locale', $settings->default_locale) === $locale)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="timezone">{{ __('系统时区') }}</label>
                    <select class="form-control" id="timezone" name="timezone">
                        @foreach(array_unique([$settings->timezone, ...DateTimeZone::listIdentifiers()]) as $timezone)
                            <option @selected(old('timezone', $settings->timezone) === $timezone)>{{ $timezone }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group mb-0">
                    <label for="upload_limit_mb">{{ __('作品文件大小上限') }}</label>
                    <div class="input-group">
                        <input type="number" class="form-control" name="upload_limit_mb" id="upload_limit_mb" min="1" max="100" value="{{ old('upload_limit_mb', $settings->upload_limit_mb) }}" required>
                        <div class="input-group-append"><span class="input-group-text">MB</span></div>
                    </div>
                    <small class="form-text text-muted">{{ __('可设为 1 至 100 MB。PHP 的单文件上限为 :file，请求上限为 :post。', ['file' => ini_get('upload_max_filesize'), 'post' => ini_get('post_max_size')]) }}</small>
                </div>
            </x-panel>
            <div class="card card-outline card-secondary">
                <div class="card-body">
                    <a href="{{ route('appearance') }}"><i class="fas fa-palette mr-2"></i>{{ __('个性化') }} · {{ __('界面配色') }} · {{ __('登录背景') }}</a>
                </div>
            </div>
            <div class="card card-outline card-info">
                <div class="card-body">
                    <a href="{{ route('communications.index') }}"><i class="fas fa-bullhorn mr-2"></i>{{ __('管理站点公告与站内信') }}</a>
                    <hr>
                    <a href="{{ route('mailbox.settings') }}"><i class="fas fa-envelope mr-2"></i>{{ __('系统邮箱') }} · SMTP / POP3 · {{ __('自动回复') }}</a>
                </div>
            </div>
        </div>
    </div>
    <button class="btn btn-primary mb-3">{{ __('保存设置') }}</button>
</form>
