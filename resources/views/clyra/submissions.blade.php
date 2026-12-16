<x-clyra-layout title="{{ __('我的作品') }}">
    @if(request()->filled('scope'))
        <p>{{ $scopes->first()->competition }} · {{ $scopes->first()->unit ?? __('个人报名') }}
            <a class="ml-2" href="{{ route('submissions') }}">{{ __('查看全部作品') }}</a>
        </p>
    @endif
    @php($open = $scopes->filter(fn ($scope) => \App\Services\CompetitionSchedule::acceptsSubmissions($scope)))
    <x-panel title="{{ __('提交作品') }}" class="card-primary">
        @if($scopes->isEmpty())
            <a href="{{ route('workspaces').'#my-competitions' }}">{{ __('前往工作台报名比赛') }}</a>
        @elseif($open->isEmpty())
            <p class="mb-0">{{ __('目前没有开放投稿的比赛。') }}</p>
        @else
            <form method="post" action="{{ route('submissions.submit') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-row">
                    <label class="form-group col-md-4">{{ __('赛事与单位') }}
                        <select class="form-control" name="participation_id" required>
                            @foreach($open as $scope)
                                <option value="{{ $scope->id }}" @selected(old('participation_id', request()->integer('scope')) == $scope->id)>{{ $scope->competition }} · {{ $scope->unit ?? __('个人报名') }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="form-group col-md-4">{{ __('作品名称') }}
                        <input class="form-control" name="title" maxlength="255" value="{{ old('title') }}" required>
                    </label>
                    <label class="form-group col-md-4">{{ __('作品文件') }}
                        <input class="form-control-file" type="file" name="material" accept=".txt,.pdf,.jpg,.jpeg,.png,.mp3,.mp4,.webm" required>
                    </label>
                </div>
                <p class="text-muted">{{ __('支持 TXT、PDF、JPG、PNG、MP3、MP4、WebM。请去掉署名、单位及文件属性中的身份信息。') }} {{ __('文件上限 :limit MB。', ['limit' => config('site.upload_limit_mb')]) }}</p>
                <button class="btn btn-primary">{{ __('提交作品') }}</button>
            </form>
        @endif
    </x-panel>
    <x-panel title="{{ __('投稿记录') }}" flush>
        <table class="table table-striped">
            <thead><tr><th>{{ __('赛事与单位') }}</th><th>{{ __('作品') }}</th><th>{{ __('状态') }}</th><th>{{ __('成绩与反馈') }}</th><th>{{ __('操作') }}</th></tr></thead>
            <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td>{{ $entry->competition }} · {{ $scopes->firstWhere('id', $entry->participation_id)->unit ?? __('个人报名') }}</td>
                        <td>{{ $entry->title }}<br><small>{{ $entry->current_code }}</small></td>
                        <td>{{ $entry->status }}<br><small>{{ $entry->submitted_at }}</small></td>
                        <td class="text-break">{{ $entry->published_average ?? '—' }} {{ $entry->feedback }} {{ $entry->reason }}</td>
                        <td>
                            <a href="{{ route('submissions.material', [$entry->participation_id, $entry->id, $entry->material_id]) }}">{{ __('下载作品') }}</a>
                            @if($entry->state === 'returned' && $open->contains('id', $entry->participation_id))
                                <form method="post" action="{{ route('submissions.submit', $entry->id) }}" enctype="multipart/form-data">
                                    @csrf
                                    <input type="hidden" name="participation_id" value="{{ $entry->participation_id }}">
                                    <input class="form-control mb-2" aria-label="{{ __('作品名称') }}" name="title" maxlength="255" value="{{ $entry->title }}" required>
                                    <input class="form-control-file mb-2" aria-label="{{ __('作品文件') }}" type="file" name="material" required>
                                    <button class="btn btn-sm btn-primary">{{ __('重新提交') }}</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center">{{ __('暂无作品。') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </x-panel>
</x-clyra-layout>
