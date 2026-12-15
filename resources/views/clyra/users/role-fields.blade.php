<div class="form-group">
    <label for="role">角色</label>
    <select class="form-control" id="role" name="role" required>
        <option value="">选择角色</option>
        @foreach(\App\Services\Delegation::LABELS as $code => $label)
            <option value="{{ $code }}" @selected(old('role') === $code)>{{ $label }}</option>
        @endforeach
    </select>
</div>
<div class="form-group">
    <label for="participation">授权范围</label>
    <select class="form-control" id="participation" name="participation_id">
        <option value="">全系统</option>
        @foreach($scopes as $scope)
            <option value="{{ $scope->id }}" data-kind="{{ $scope->kind }}" @selected((int) old('participation_id') === $scope->id)>
                {{ $scope->competition }} · {{ $scope->unit }}（{{ $scope->kind === 'school' ? '参赛' : '评审' }}）
            </option>
        @endforeach
    </select>
</div>
<script defer src="{{ asset('clyra-grants.js') }}"></script>
