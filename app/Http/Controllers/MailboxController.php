<?php

namespace App\Http\Controllers;

use App\Services\Mailbox;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class MailboxController extends Controller
{
    public function settings(): View
    {
        $account = DB::table('mailbox_settings')->find(1);
        if ($account) {
            unset($account->smtp_password, $account->pop3_password);
        }

        return view('clyra.mailbox.settings', compact('account'));
    }

    public function save(Request $request): RedirectResponse
    {
        $rules = [
            'address' => ['required', 'email:filter', 'max:254'],
            'receipt' => [Rule::requiredIf($request->boolean('auto_reply')), 'nullable', 'string', 'max:3000'],
            'enabled' => 'sometimes|boolean', 'auto_reply' => 'sometimes|boolean',
        ];
        foreach (['smtp', 'pop3'] as $protocol) {
            $rules[$protocol.'_host'] = ['required', 'string', 'max:253', 'regex:/^[a-zA-Z0-9][a-zA-Z0-9.-]*$/D'];
            $rules[$protocol.'_port'] = 'required|integer|between:1,65535';
            $rules[$protocol.'_security'] = 'required|in:tls,starttls';
            $rules[$protocol.'_username'] = ['nullable', 'string', 'max:255', 'not_regex:/[\x00-\x1f]/'];
            $rules[$protocol.'_password'] = ['nullable', 'string', 'max:512', 'not_regex:/[\x00\r\n]/'];
        }
        $data = $request->validate($rules);
        $data['receipt'] ??= null;
        $data['enabled'] = $request->boolean('enabled');
        $data['auto_reply'] = $request->boolean('auto_reply');
        $data['address'] = strtolower($data['address']);
        $lock = Cache::lock('mailbox-sync', 600);
        if (! $lock->get()) {
            return back()->withErrors(['account' => __('邮箱正在同步，请稍后再保存。')]);
        }
        try {
            $old = DB::table('mailbox_settings')->find(1);
            $reset = ! $old || ! $data['enabled'] || $data['auto_reply'] !== (bool) $old->auto_reply;
            foreach (['smtp', 'pop3'] as $protocol) {
                $password = $protocol.'_password';
                $data[$protocol.'_username'] ??= $data['address'];
                $changed = ! $old || $old->address !== $data['address'];
                foreach (['host', 'port', 'username', 'security'] as $field) {
                    $key = $protocol.'_'.$field;
                    $changed = $changed || (string) $old->$key !== (string) $data[$key];
                }
                if ($changed && ! isset($data[$password])) {
                    throw ValidationException::withMessages([$password => __('请填写 :protocol 的密码或授权码。', ['protocol' => strtoupper($protocol)])]);
                }
                $data[$password] = isset($data[$password]) ? Crypt::encryptString($data[$password]) : $old->$password;
                $reset = $reset || ($changed && $protocol === 'pop3');
            }
            if ($reset) {
                $data['synced_at'] = null;
                $data['sync_failed'] = false;
            }
            DB::transaction(function () use ($data, $reset): void {
                if ($reset) {
                    DB::table('mailbox_messages')->where('status', 'pending')->update(['automatic' => false]);
                }
                DB::table('mailbox_settings')->updateOrInsert(['id' => 1], $data);
            });
        } finally {
            $lock->release();
        }

        return to_route('mailbox')->with('message', __('邮箱设置已保存。'));
    }

    public function index(Request $request, ?int $id = null): View
    {
        $account = DB::table('mailbox_settings')->select('address', 'enabled', 'auto_reply', 'synced_at', 'sync_failed')->find(1);
        if (! $account) {
            return $this->settings();
        }
        $messages = DB::table('mailbox_messages')->where('mailbox', $account->address)->where('status', '!=', 'pending');
        $item = $id ? ((clone $messages)->find($id) ?? abort(404)) : null;
        $folder = $item->direction ?? ($request->query('folder') === 'out' ? 'out' : 'in');
        $items = $messages->where('direction', $folder)->latest('id')->paginate(20, ['id', 'subject', 'contact', 'status', 'created_at', 'automatic'])->withQueryString();

        return view('clyra.mailbox.index', compact('account', 'folder', 'items', 'item'));
    }

    public function sync(Mailbox $mailbox): RedirectResponse
    {
        try {
            $result = $mailbox->sync();
        } catch (Throwable) {
            return to_route('mailbox')->withErrors(['sync' => __('收信中断，请检查 POP3 连接、授权码和 UIDL 支持。')]);
        }
        if ($result === null) {
            return to_route('mailbox')->withErrors(['sync' => __('邮箱已停用或正在同步。')]);
        }
        if ($result['failed']) {
            return to_route('mailbox')->withErrors(['sync' => __('有 :failed 封回执发送失败，请查看发件箱。', $result)]);
        }

        return to_route('mailbox')->with('message', __('已收取 :received 封邮件。', $result));
    }

    public function send(Request $request, Mailbox $mailbox): RedirectResponse
    {
        $data = $request->validate([
            'token' => 'required|uuid', 'reply_to' => 'nullable|integer|min:1',
            'to' => 'required_without:reply_to|nullable|email:filter|max:254',
            'subject' => ['required', 'string', 'max:250', 'not_regex:/[\x00-\x1f]/'],
            'body' => 'required|string|max:30000',
        ]);
        $account = DB::table('mailbox_settings')->where('enabled', true)->find(1) ?? abort(403);
        $source = null;
        if (isset($data['reply_to'])) {
            $source = DB::table('mailbox_messages')->where('mailbox', $account->address)->where('status', 'received')
                ->whereNotNull('contact')->find($data['reply_to']) ?? abort(404);
        }
        $sent = $mailbox->send($account, 'compose:'.$data['token'], $source->contact ?? $data['to'], $data['subject'], $data['body']);
        $response = to_route('mailbox', ['folder' => 'out']);

        return $sent ? $response->with('message', __('邮件已发送。')) : $response->withErrors(['send' => __('发送失败，请检查 SMTP 设置并核对发件记录。')]);
    }
}
