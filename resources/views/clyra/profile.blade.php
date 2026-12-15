<x-clyra-layout title="个人资料">
    <div class="row">
        <div class="col-md-6">
            <section class="card card-primary">
                <div class="card-header"><h3 class="card-title">我的头像</h3></div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <span id="current-avatar"><x-avatar :user="auth()->user()" :size="96" /></span>
                        <img id="avatar-preview" width="96" height="96" class="rounded-sm elevation-1" alt="新头像预览" hidden>
                    </div>
                    <form id="upload-avatar" method="post" action="{{ route('avatar.update') }}" enctype="multipart/form-data">
                        @csrf
                        <label for="avatar">选择图片</label>
                        <input class="form-control-file" id="avatar" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" required>
                        <small class="form-text text-muted">支持 JPG、PNG 和 WebP，最大 2 MB，宽高不超过 4096 像素。图片会居中裁成正方形。</small>
                    </form>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary" form="upload-avatar">保存头像</button>
                    @if(auth()->user()->avatar_path)
                        <form class="d-inline" method="post" action="{{ route('avatar.destroy') }}">
                            @csrf @method('DELETE')
                            <button class="btn btn-default">恢复默认头像</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
        <div class="col-md-6">
            <section class="card">
                <div class="card-header"><h3 class="card-title">账户资料</h3></div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">UID</dt><dd class="col-sm-8">{{ auth()->id() }}</dd>
                        <dt class="col-sm-4">姓名</dt><dd class="col-sm-8 text-break">{{ auth()->user()->name }}</dd>
                        <dt class="col-sm-4">登录邮箱</dt><dd class="col-sm-8 text-break">{{ auth()->user()->email }}</dd>
                    </dl>
                </div>
            </section>
        </div>
    </div>
    <script defer src="{{ asset('clyra-avatar.js') }}"></script>
</x-clyra-layout>
