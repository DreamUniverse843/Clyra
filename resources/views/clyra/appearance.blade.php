<x-clyra-layout :title="__('个性化')">
    <form action="{{ route('appearance.save') }}" method="post" enctype="multipart/form-data" id="appearance">
        @csrf
        <div class="row">
            <div class="col-lg-6">
                <x-panel :title="__('界面配色')" class="card-primary card-outline">
                    <x-slot:tools>
                        <button type="button" class="btn btn-default btn-sm" id="default-colors">{{ __('恢复默认配色') }}</button>
                    </x-slot:tools>
                    <fieldset>
                        <legend class="h6 font-weight-bold">{{ __('侧栏风格') }}</legend>
                        @foreach(['dark' => __('深色'), 'light' => __('浅色')] as $mode => $label)
                            <div class="custom-control custom-radio custom-control-inline">
                                <input class="custom-control-input" type="radio" id="{{ $mode }}" name="sidebar_mode" value="{{ $mode }}" @checked(old('sidebar_mode', $site->sidebar_mode) === $mode)>
                                <label class="custom-control-label" for="{{ $mode }}">{{ $label }}</label>
                            </div>
                        @endforeach
                    </fieldset>
                    @foreach(['navbar_color' => __('顶栏颜色'), 'sidebar_color' => __('侧栏选中颜色')] as $field => $label)
                        <fieldset class="mt-3">
                            <legend class="h6 font-weight-bold">{{ $label }}</legend>
                            <div class="row">
                                @foreach($colors as $color => $name)
                                    <div class="col-3 mb-2">
                                        <label class="btn btn-sm btn-block bg-{{ $color }} mb-0">
                                            <input class="align-middle" type="radio" name="{{ $field }}" value="{{ $color }}" data-tone="{{ in_array($color, \App\Http\Middleware\InstallationState::LIGHT_NAVBARS, true) ? 'light' : 'dark' }}" @checked(old($field, $site->$field) === $color)>
                                            {{ __($name) }}
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                    <small class="text-muted">{{ __('选择颜色可预览效果。保存后对全站生效。') }}</small>
                </x-panel>
            </div>
            <div class="col-lg-6">
                <x-panel :title="__('站点标识与登录页')" class="card-info card-outline">
                    @foreach(['logo' => __('站点标志'), 'favicon' => __('浏览器图标'), 'background' => __('登录背景')] as $field => $label)
                        <div class="form-group">
                            <label for="{{ $field }}">{{ $label }}</label>
                            @if($site->$field)
                                <div class="mb-2">
                                    <img src="{{ route('appearance.image', [$field, $site->$field]) }}" alt="" height="48" class="mr-2">
                                    <label class="font-weight-normal"><input type="checkbox" name="remove_{{ $field }}" value="1"> {{ __('移除图片') }}</label>
                                </div>
                            @endif
                            <input type="file" class="form-control-file" name="{{ $field }}" id="{{ $field }}" accept="image/jpeg,image/png,image/webp">
                        </div>
                    @endforeach
                    <p class="small text-muted">{{ __('支持 JPG、PNG、WebP，每张不超过 5 MB，宽高各不超过 4096 像素。标志和图标会居中裁成正方形。') }}</p>
                    @foreach(['fixed_background' => __('滚动时固定背景'), 'hide_intro' => __('隐藏登录页站点简介')] as $field => $label)
                        <div class="custom-control custom-switch mb-2">
                            <input type="checkbox" class="custom-control-input" id="{{ $field }}" name="{{ $field }}" value="1" @checked(old($field, $site->$field))>
                            <label class="custom-control-label" for="{{ $field }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </x-panel>
            </div>
        </div>
        <x-panel :title="__('底栏与项目署名')" class="card-secondary card-outline" id="footer-settings">
            <div class="row">
                @foreach(['zh_CN' => '', 'en' => '_en'] as $language => $suffix)
                    <div class="col-lg-6">
                        <div class="form-group">
                            <label for="footer_credit{{ $suffix }}">{{ __('项目署名') }} · {{ \App\Http\Middleware\SetLocale::LANGUAGES[$language] }}</label>
                            <select class="custom-select" id="footer_credit{{ $suffix }}" name="footer_credit{{ $suffix }}">
                                @foreach(\App\Services\SiteFooter::CREDITS as $key => $label)
                                    <option value="{{ $key }}" @selected(old('footer_credit'.$suffix, $site->{'footer_credit'.$suffix}) === $key)>{{ __($label, ['project' => 'Clyra']) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="footer{{ $suffix }}">{{ __('页脚文字') }} · {{ \App\Http\Middleware\SetLocale::LANGUAGES[$language] }}</label>
                            <textarea class="form-control" rows="3" name="footer{{ $suffix }}" id="footer{{ $suffix }}" maxlength="2000" placeholder="© {year} [{site_name}]({site_url})">{{ old('footer'.$suffix, $site->{'footer'.$suffix}) }}</textarea>
                        </div>
                    </div>
                @endforeach
            </div>
            <p class="text-muted small">{{ __('支持换行和 Markdown 链接。{site_name}、{site_url} 和 {year} 分别表示站点名称、主页地址和当前年份。英文留空时沿用中文。') }}</p>
            @foreach(\App\Http\Middleware\SetLocale::LANGUAGES as $language => $label)
                <button type="button" class="btn btn-default btn-sm" data-preview="{{ $language }}">{{ __('预览') }} · {{ $label }}</button>
            @endforeach
            <div class="border rounded p-3 mt-3" id="footer-preview" data-url="{{ route('appearance.preview') }}" data-error="{{ __('预览失败，请检查底栏内容后重试。') }}" aria-live="polite">
                @include('clyra.shared.footer')
            </div>
        </x-panel>
        <button class="btn btn-primary mb-3">{{ __('保存设置') }}</button>
    </form>
    <script defer src="{{ asset('clyra-appearance.js') }}"></script>
</x-clyra-layout>
