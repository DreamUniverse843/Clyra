<div class="form-row align-items-end" data-rubric-row>
    <label class="form-group col">{{ __('评分维度') }}
        <input class="form-control" data-field="label" name="rubric[{{ $index }}][label]" value="{{ $dimension['label'] ?? '' }}" maxlength="100" required>
    </label>
    <label class="form-group col-4">{{ __('满分') }}
        <input class="form-control" data-field="max" type="number" name="rubric[{{ $index }}][max]" value="{{ $dimension['max'] ?? '' }}" min="1" max="10000" required>
    </label>
    <div class="col-auto form-group"><button class="btn btn-default" type="button" data-remove title="{{ __('删除维度') }}" aria-label="{{ __('删除维度') }}"><i class="fas fa-trash"></i></button></div>
</div>
