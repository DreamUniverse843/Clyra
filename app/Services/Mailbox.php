<?php

namespace App\Services;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class Mailbox
{
    public function __construct(private Pop3Client $client) {}

    /** @return array{received:int, failed:int}|null */
    public function sync(): ?array
    {
        $lock = Cache::lock('mailbox-sync', 600);
        if (! $lock->get()) {
            return null;
        }
        try {
            $account = DB::table('mailbox_settings')->where('enabled', true)->find(1);
            if (! $account) {
                return null;
            }
            $selected = [];
            $received = 0;
            $failed = 0;
            $select = function (array $uids) use ($account, &$selected): array {
                $selected = $this->select($account, $uids);

                return array_keys($selected);
            };
            foreach ($this->client->fetch($account, $select) as $number => $raw) {
                $item = $selected[$number];
                $data = $raw === null ? ['status' => 'oversize'] : ['status' => 'received'] + IncomingMail::parse($raw, $account->address);
                $reply = $item->automatic && $account->auto_reply && ($data['automatic'] ?? false);
                unset($data['automatic']);
                $updated = DB::table('mailbox_messages')->where('id', $item->id)->where('status', 'pending')->update($data + ['automatic' => false]);
                if (! $updated) {
                    continue;
                }
                $received++;
                if ($reply && ! $this->recentReceipt($account->address, $data['contact'])) {
                    $source = (object) ($data + ['id' => $item->id]);
                    $key = 'receipt:'.$account->address.':'.($data['message_id'] ?: $item->fingerprint);
                    if (! $this->send($account, $key, $data['contact'], self::replySubject($source), $account->receipt, $source, true)) {
                        $failed++;
                    }
                }
            }
            DB::table('mailbox_settings')->where('id', 1)->update(['synced_at' => now('UTC'), 'sync_failed' => false]);

            return compact('received', 'failed');
        } catch (Throwable $error) {
            DB::table('mailbox_settings')->where('id', 1)->update(['sync_failed' => true]);
            throw $error;
        } finally {
            $lock->release();
        }
    }

    /**
     * Record the complete first UIDL snapshot before downloading any batch.
     *
     * @param  array<int,string>  $uids
     * @return array<int,object>
     */
    private function select(object $account, array $uids): array
    {
        $prefix = implode('|', [$account->address, $account->pop3_host, $account->pop3_username]);
        $keys = array_map(fn (string $uid): string => hash('sha256', $prefix.'|'.$uid), $uids);
        $pending = [];
        foreach (array_chunk($keys, 100, true) as $chunk) {
            $known = DB::table('mailbox_messages')->whereIn('fingerprint', $chunk)->pluck('fingerprint')->all();
            $rows = [];
            foreach (array_diff($chunk, $known) as $key) {
                $rows[] = [
                    'fingerprint' => $key, 'mailbox' => $account->address, 'direction' => 'in', 'status' => 'pending',
                    'created_at' => now('UTC'), 'automatic' => $account->auto_reply && $account->synced_at,
                ];
            }
            if ($rows) {
                DB::table('mailbox_messages')->insertOrIgnore($rows);
            }
        }
        $numbers = array_flip($keys);
        $query = DB::table('mailbox_messages')->where('mailbox', $account->address)
            ->where('status', 'pending')->latest('id');
        foreach ($query->cursor() as $item) {
            if (isset($numbers[$item->fingerprint])) {
                $pending[$numbers[$item->fingerprint]] = $item;
                if (count($pending) >= 20) {
                    break;
                }
            }
        }

        return $pending;
    }

    private function recentReceipt(string $mailbox, string $to): bool
    {
        return DB::table('mailbox_messages')->where('mailbox', $mailbox)->where('direction', 'out')
            ->where('automatic', true)->where('contact', $to)->where('created_at', '>=', now('UTC')->subDay())->exists();
    }

    public static function replySubject(object $source): string
    {
        return Str::limit(preg_match('/^re:/i', $source->subject) ? $source->subject : 'Re: '.$source->subject, 248, '');
    }

    public function send(object $account, string $key, string $to, string $subject, string $body, ?object $source = null, bool $automatic = false): bool
    {
        $fingerprint = hash('sha256', $key);
        $created = DB::table('mailbox_messages')->insertOrIgnore([
            'fingerprint' => $fingerprint, 'mailbox' => $account->address, 'direction' => 'out',
            'status' => 'sending', 'contact' => $to, 'subject' => $subject, 'body' => $body,
            'automatic' => $automatic, 'reply_to' => $source?->id, 'created_at' => now('UTC'),
        ]);
        $record = DB::table('mailbox_messages')->where('fingerprint', $fingerprint);
        if (! $created) {
            return $record->value('status') === 'sent';
        }
        try {
            $mailer = Mail::build([
                'transport' => 'smtp', 'host' => $account->smtp_host, 'port' => (int) $account->smtp_port,
                'scheme' => $account->smtp_security === 'tls' ? 'smtps' : 'smtp', 'require_tls' => true, 'timeout' => 10,
                'username' => $account->smtp_username, 'password' => Crypt::decryptString($account->smtp_password),
            ]);
            $sent = $mailer->raw($body, function (Message $message) use ($account, $to, $subject, $source, $automatic): void {
                $message->from($account->address)->to($to)->subject($subject);
                $headers = $message->getSymfonyMessage()->getHeaders();
                if ($source?->message_id) {
                    $headers->addIdHeader('In-Reply-To', $source->message_id);
                }
                if ($automatic) {
                    $headers->addTextHeader('Auto-Submitted', 'auto-replied');
                    $headers->addTextHeader('X-Auto-Response-Suppress', 'All');
                }
            });
        } catch (Throwable) {
            $sent = null;
        }
        $record->update(['status' => $sent ? 'sent' : 'failed']);

        return (bool) $sent;
    }
}
