<div class="form-group">
    <label for="role">{{ __('角色') }}</label>
    <select class="form-control" id="role" name="role" required>
        <option value="">{{ __('选择角色') }}</option>
        @foreach(\App\Services\Delegation::LABELS as $code => $label)
            <option value="{{ $code }}" data-kind="{{ \App\Services\Delegation::kind($code) }}" @selected(old('role') === $code)>{{ __($label) }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label for="participation">{{ __('授权范围') }}</label>
    <select class="form-control" id="participation" data-scoped="{{ __('选择赛事与单位') }}" data-global="{{ __('全系统') }}" data-independent="{{ __('自主报名（不预选比赛）') }}" name="participation_id">
        <option value="">{{ __('全系统') }}</option>
        @foreach($scopes->whereNotNull('unit_id') as $scope)
            <option value="{{ $scope->id }}" data-kind="{{ $scope->kind }}" @selected((int) old('participation_id') === $scope->id)>
                {{ $scope->competition }} · {{ $scope->unit }}（{{ $scope->kind === 'school' ? __('参赛') : __('评审') }}）
            </option>
        @endforeach
    </select>
</div>
<script defer src="{{ asset('clyra-grants.js') }}"></script>
