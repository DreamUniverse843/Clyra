<x-clyra-layout :title="__('评审任务 #').$assignment['id']" :parents="[__('我的评审') => route('review.assignments')]">
    <div class="row">
        <div class="col-md-6">
            <x-panel title="{{ __('评审文件') }}" class="card-info">
                <a class="btn btn-default" href="{{ route('review.material', $assignment['id']) }}"><i class="fas fa-download mr-1"></i>{{ __('下载评审文件') }}</a>
            </x-panel>
        </div>
        <div class="col-md-6">
            @if($assignment['submitted'])
                <x-panel class="card-success" title="{{ __('已提交') }}">{{ __('综合成绩') }} <strong>{{ $assignment['total'] }}</strong><p>{{ $assignment['comment'] }}</p></x-panel>
            @else
                <form method="post" action="{{ route('review.score', $assignment['id']) }}">
                    @csrf
                    <x-panel class="card-primary" title="{{ __('待评分') }}">
                        @foreach($assignment['rubric'] as $dimension)
                            <div class="form-group row">
                                <label class="col-sm-4 col-form-label" for="score-{{ $loop->index }}">{{ $dimension['label'] }}</label>
                                <div class="col-sm-8 input-group">
                                    <input class="form-control" id="score-{{ $loop->index }}" type="number" name="dimensions[{{ $dimension['key'] }}]" min="0" max="{{ $dimension['max'] }}" step="1" value="{{ old('dimensions.'.$dimension['key'], $assignment['draft']['dimensions'][$dimension['key']] ?? '') }}" required>
                                    <div class="input-group-append"><span class="input-group-text">{{ __('满分') }} {{ $dimension['max'] }}</span></div>
                                </div>
                            </div>
                        @endforeach
                        <label class="form-group d-block">{{ __('评语') }}
                            <textarea class="form-control" name="comment" maxlength="2000">{{ old('comment', $assignment['draft']['comment'] ?? '') }}</textarea>
                        </label>
                        <x-slot:footer>
                            <button class="btn btn-default" name="draft" value="1" formnovalidate>{{ __('暂存') }}</button>
                            <button class="btn btn-primary">{{ __('提交评分') }}</button>
                        </x-slot:footer>
                    </x-panel>
                </form>
            @endif
        </div>
    </div>
</x-clyra-layout>
