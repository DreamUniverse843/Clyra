<x-clyra-layout title="{{ __('个人资料') }}">
    <div class="row">
        <div class="col-md-6">
            <section class="card card-primary">
                <div class="card-header"><h3 class="card-title">{{ __('我的头像') }}</h3></div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <span id="current-avatar"><x-avatar :user="auth()->user()" :size="96" /></span>
                        <img id="avatar-preview" width="96" height="96" class="rounded-sm elevation-1" alt="{{ __('新头像预览') }}" hidden>
                    </div>
                    <form id="upload-avatar" method="post" action="{{ route('avatar.update') }}" enctype="multipart/form-data">
                        @csrf
                        <label for="avatar">{{ __('选择图片') }}</label>
                        <input class="form-control-file" id="avatar" data-limit="{{ __('头像不能超过 2 MB。') }}" data-invalid="{{ __('无法读取图片，请换一张图片。') }}" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                        <small class="form-text text-muted">{{ __('支持 JPG、PNG 和 WebP，最大 2 MB，宽高不超过 4096 像素。图片会居中裁成正方形。') }}</small>
                    </form>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary" form="upload-avatar">{{ __('保存头像') }}</button>
                    @if(auth()->user()->avatar_path)
                        <form class="d-inline" method="post" action="{{ route('avatar.destroy') }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-default">{{ __('恢复默认头像') }}</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-md-6">
            <section class="card">
                <div class="card-header"><h3 class="card-title">{{ __('账户资料') }}</h3></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">UID</dt><dd class="col-sm-8">{{ auth()->id() }}</dd>
                        <dt class="col-sm-4">{{ __('姓名') }}</dt><dd class="col-sm-8 text-break">{{ auth()->user()->name }}</dd>
                        <dt class="col-sm-4">{{ __('登录邮箱') }}</dt><dd class="col-sm-8 text-break">{{ auth()->user()->email }}</dd>
                    </dl>
                </div>
            </section>
        </div>
    </div>
    <script defer src="{{ asset('clyra-avatar.js') }}"></script>
</x-clyra-layout>
