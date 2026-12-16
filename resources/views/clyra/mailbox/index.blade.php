<x-clyra-layout :title="__('系统邮箱')">
    @if($account->sync_failed)
        <div class="alert alert-warning">{{ __('收信中断，请检查 POP3 连接、授权码和 UIDL 支持。') }}</div>
    @endif
    <div class="row">
        <div class="col-md-3">
            <a class="btn btn-primary btn-block mb-3 {{ $account->enabled ? '' : 'disabled' }}" href="{{ route('mailbox', ['compose' => 1]) }}">{{ __('写邮件') }}</a>
            <x-panel :title="$account->address" class="text-break" flush>
                <ul class="nav nav-pills flex-column">
                    @foreach(['in' => __('收件箱'), 'out' => __('发件箱')] as $key => $label)
                        <li class="nav-item"><a href="{{ route('mailbox', ['folder' => $key]) }}" @class(['nav-link', 'active' => $folder === $key && !request()->boolean('compose')])><i class="fas fa-{{ $key === 'in' ? 'inbox' : 'paper-plane' }} mr-2"></i>{{ $label }}</a></li>
                    @endforeach
                    <li class="nav-item"><a class="nav-link" href="{{ route('mailbox.settings') }}"><i class="fas fa-cog mr-2"></i>{{ __('邮箱设置') }}</a></li>
                </ul>
                <x-slot:footer>
                    @if($account->enabled)
                        <form action="{{ route('mailbox.sync') }}" method="post">
                            @csrf
                            <button class="btn btn-default btn-block"><i class="fas fa-sync mr-1"></i>{{ __('立即收信') }}</button>
                        </form>
                        <small class="d-block mt-2">{{ $account->synced_at ? __('上次同步').' '.\App\Services\CompetitionSchedule::display($account->synced_at) : __('等待首次同步') }}</small>
                        @if($account->auto_reply)<span class="badge badge-success">{{ __('已启用自动回复') }}</span>@endif
                    @else
                        {{ __('邮箱已停用') }}
                    @endif
                </x-slot:footer>
            </x-panel>
        </div>
        <div class="col-md-9">
            @if($item)
                <x-panel :title="$item->subject ?: __('无主题')" class="card-primary card-outline text-break">
                    <p class="text-muted">{{ $item->contact }} · {{ \App\Services\CompetitionSchedule::display($item->created_at) }}</p>
                    @if($item->status === 'oversize')
                        {{ __('邮件超过 5 MB，请在原邮箱中查看。') }}
                    @else
                        {!! nl2br(e($item->body ?: __('请在原邮箱中查看完整邮件。'))) !!}
                    @endif
                </x-panel>
            @endif
            @if($account->enabled && (($item?->status === 'received' && $item->contact) || (!$item && request()->boolean('compose'))))
                <x-panel :title="$item ? __('回复邮件') : __('写邮件')" class="card-primary card-outline">
                    <form method="post" action="{{ route('mailbox.send') }}">
                        @csrf
                        <input type="hidden" name="token" value="{{ \Illuminate\Support\Str::uuid() }}">
                        @if($item)<input type="hidden" name="reply_to" value="{{ $item->id }}">@endif
                        <div class="form-group">
                            <label for="to">{{ __('收件人') }}</label>
                            <input type="email" class="form-control" name="to" id="to" required @readonly($item) value="{{ $item->contact ?? old('to') }}">
                        </div>
                        <div class="form-group">
                            <label for="subject">{{ __('主题') }}</label>
                            <input class="form-control" id="subject" name="subject" required maxlength="250" value="{{ old('subject', $item ? \App\Services\Mailbox::replySubject($item) : '') }}">
                        </div>
                        <div class="form-group">
                            <label for="body">{{ __('正文') }}</label>
                            <textarea class="form-control" name="body" id="body" rows="8" required maxlength="30000">{{ old('body') }}</textarea>
                        </div>
                        <button class="btn btn-primary"><i class="fas fa-paper-plane mr-2"></i>{{ __('发送邮件') }}</button>
                    </form>
                </x-panel>
            @elseif(!$item)
                <x-panel :title="$folder === 'in' ? __('收件箱') : __('发件箱')" class="card-primary card-outline" flush>
                    <table class="table table-hover">
                        <thead><tr><th>{{ $folder === 'in' ? __('发件人') : __('收件人') }}</th><th>{{ __('主题') }}</th><th>{{ __('状态') }}</th><th>{{ __('时间') }}</th></tr></thead>
                        <tbody>
                            @forelse($items as $mail)
                                <tr>
                                    <td class="text-break">{{ $mail->contact ?: '—' }}</td>
                                    <td class="text-break"><a href="{{ route('mailbox.message', $mail->id) }}">{{ $mail->subject ?: __('无主题') }}</a></td>
                                    <td>
                                        @if($mail->automatic)<span class="badge badge-info">{{ __('自动回复') }}</span>@endif
                                        <span @class(['text-danger' => $mail->status === 'failed'])>{{ ['sent' => __('已发送'), 'sending' => __('发送中'), 'received' => __('已接收'), 'failed' => __('发送失败'), 'oversize' => __('超过大小限制')][$mail->status] }}</span>
                                    </td>
                                    <td>{{ \App\Services\CompetitionSchedule::display($mail->created_at) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center">{{ __('暂无邮件。') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <x-clyra-pages :items="$items" />
                </x-panel>
            @endif
        </div>
    </div>
</x-clyra-layout>
