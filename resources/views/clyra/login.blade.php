<x-clyra-layout :title="__('登录')">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-6 col-xl-5 mb-3">
            @include('clyra.shared.announcement', ['login' => true])
        </div>
        <div class="col-md-5 col-lg-4 mb-3">
            <section class="card card-outline card-primary h-100 mb-0">
                <div class="card-header d-flex align-items-center">
                    <h2 class="card-title mr-auto">{{ __('登录评审系统') }}</h2>
                    @include('clyra.shared.language', ['selectClass' => 'custom-select custom-select-sm'])
                </div>
                <div class="card-body login-card-body">
                    @include('clyra.shared.messages')
                    <form method="post" action="{{ route('login') }}">
                        @csrf
                        <div class="input-group mb-3">
                            <input class="form-control" type="email" name="email" placeholder="{{ __('邮箱') }}" aria-label="{{ __('邮箱') }}" value="{{ old('email') }}" autocomplete="username" required autofocus>
                            <div class="input-group-append"><div class="input-group-text"><i class="fas fa-envelope"></i></div></div>
                        </div>
                        <div class="input-group mb-3">
                            <input class="form-control" type="password" name="password" placeholder="{{ __('密码') }}" aria-label="{{ __('密码') }}" autocomplete="current-password" required>
                            <div class="input-group-append"><div class="input-group-text"><i class="fas fa-lock"></i></div></div>
                        </div>
                        <button class="btn btn-primary btn-block">{{ __('登录') }}</button>
                    </form>
                </div>
            </section>
        </div>
    </div>
</x-clyra-layout>
