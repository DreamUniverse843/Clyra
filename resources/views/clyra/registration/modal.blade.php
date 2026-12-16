<div class="modal fade" id="registration-modal" tabindex="-1" aria-labelledby="registration-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="registration-title">{{ __('比赛报名') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('关闭') }}"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form id="registration-preview" method="post" action="{{ route('registration.preview') }}" data-error="{{ __('暂时无法核对口令，请稍后再试。') }}" data-limit="{{ __('尝试次数过多，请稍后再试。') }}">
                    @csrf
                    <div class="form-group">
                        <label for="registration-code">{{ __('填写报名口令') }}</label>
                        <input class="form-control" id="registration-code" name="code" type="text" maxlength="8" pattern="[0-9]{8}" inputmode="numeric" autocomplete="off" placeholder="{{ __('请输入 8 位数字报名口令。') }}" aria-describedby="registration-error" required>
                        <div id="registration-error" class="invalid-feedback" role="alert"></div>
                    </div>
                </form>
                <form id="registration-confirm" method="post" action="{{ route('registration.confirm') }}" hidden>
                    @csrf
                    <input type="hidden" name="token">
                    <h5>{{ __('确认参加这场比赛吗？') }}</h5>
                    <dl class="row text-break">
                        @foreach(['name' => __('比赛名称'), 'edition' => __('届次'), 'type' => __('报名身份'), 'unit' => __('所属单位'), 'start' => __('起始时间'), 'end' => __('结束时间')] as $field => $label)
                            <dt class="col-4">{{ $label }}</dt><dd class="col-8" data-detail="{{ $field }}"></dd>
                        @endforeach
                    </dl>
                    <p class="small text-muted">{{ __('时区') }} · {{ config('app.timezone') }}</p>
                </form>
                <x-panel :title="__('请核对报名身份')" class="card-danger mb-0">
                    <p><strong>{{ __('个人报名') }}</strong>　{{ __('使用竞赛管理员或系统管理员发放的口令。作品由赛务人员审核，不计入单位名下。') }}</p>
                    <p><strong>{{ __('集体报名') }}</strong>　{{ __('使用所在单位管理员发放的口令。该单位老师可以查看、审核和退回你的作品。') }}</p>
                    <p class="text-danger mb-0">{{ __('同一比赛只能选择一种身份。确认后不能自行更换，单位或身份有误请先退出核对。') }}</p>
                </x-panel>
            </div>
            <div class="modal-footer">
                <button class="btn btn-default" type="button" data-dismiss="modal">{{ __('取消') }}</button>
                <button class="btn btn-primary" type="submit" form="registration-preview">{{ __('下一步') }}</button>
                <button class="btn btn-default" type="button" id="registration-back" hidden>{{ __('重新填写') }}</button>
                <button class="btn btn-primary" type="submit" form="registration-confirm" hidden>{{ __('确认参加') }}</button>
            </div>
        </div>
    </div>
</div>
<script defer src="{{ asset('clyra-registration.js') }}"></script>
