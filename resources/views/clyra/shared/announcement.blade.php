@if($announcement || ($login ?? false))
    <section @class(['card card-outline card-info', 'h-100 mb-0' => $login ?? false])>
        <div class="card-header">
            <h2 class="card-title"><i class="fas fa-bullhorn text-info mr-2"></i>{{ __('站点公告') }}</h2>
            @if($announcement)
                <div class="card-tools text-muted small">{{ \App\Services\CompetitionSchedule::display($announcement->published_at, 'Y-m-d') }}</div>
            @endif
        </div>
        <div class="card-body text-break">
            @if($announcement)
                <h3 class="h5 font-weight-bold">{{ \App\Services\Communications::title($announcement) }}</h3>
                <div class="table-responsive">{!! \App\Services\Communications::render($announcement) !!}</div>
            @else
                <h3 class="h5 font-weight-bold mb-3">{{ __('参赛与评审须知') }}</h3>
                <p>{{ __('选手请使用老师发放的账户登录，在「我的作品」提交作品、查看审核进度和成绩。') }}</p>
                <p class="mb-0">{{ __('评审员请进入「我的评审」领取已分派的任务。各角色的操作步骤可在登录后的「操作手册」中查看。') }}</p>
            @endif
        </div>
        @if(config('site.contact'))
            <div class="card-footer text-break">
                <i class="fas fa-envelope mr-1 text-muted"></i>
                <a href="mailto:{{ config('site.contact') }}">{{ config('site.contact') }}</a>
            </div>
        @endif
    </section>
@endif
