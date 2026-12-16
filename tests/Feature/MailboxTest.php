<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\IncomingMail;
use App\Services\Pop3Client;
use Closure;
use Generator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class MailboxTest extends TestCase
{
    use RefreshDatabase;

    private const SETTINGS = [
        'address' => 'desk@example.org', 'enabled' => 1, 'auto_reply' => 1, 'receipt' => '收到来信',
        'smtp_host' => 'smtp.example.org', 'smtp_port' => 587, 'smtp_security' => 'starttls', 'smtp_password' => 'smtp-secret',
        'pop3_host' => 'pop.example.org', 'pop3_port' => 995, 'pop3_security' => 'tls', 'pop3_password' => 'pop-secret',
    ];

    public function test_admin_credentials_are_encrypted_and_cannot_be_redirected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs(User::factory()->create())->get('/system/mailbox')->assertForbidden();
        foreach (['settings', 'send', 'sync'] as $path) {
            $this->post('/system/mailbox/'.$path, self::SETTINGS)->assertForbidden();
        }
        $this->actingAs($admin)->get('/system/mailbox')->assertOk()->assertSee('邮箱设置');
        $this->post('/system/mailbox/settings', self::SETTINGS)->assertSessionHasNoErrors();
        $config = DB::table('mailbox_settings')->first();
        $this->assertSame('smtp-secret', Crypt::decryptString($config->smtp_password));
        $this->assertSame('pop-secret', Crypt::decryptString($config->pop3_password));
        $this->get('/system/mailbox/settings')->assertOk()->assertDontSee('pop-secret')->assertDontSee($config->smtp_password);
        $this->post('/system/mailbox/settings', ['smtp_host' => 'other.example.org', 'smtp_password' => ''] + self::SETTINGS)
            ->assertSessionHasErrors('smtp_password')->assertSessionMissing('_old_input.pop3_password');
        $this->post('/system/mailbox/settings', ['smtp_password' => '', 'pop3_password' => ''] + self::SETTINGS)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mailbox_settings', ['smtp_password' => $config->smtp_password]);
        $this->get('/system/mailbox?compose=1')->assertOk()->assertSee('发送邮件');
    }

    public function test_pop3_history_is_imported_once_and_only_new_direct_mail_gets_a_receipt(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/system/mailbox/settings', self::SETTINGS);
        $mailer = Mail::build(['transport' => 'array']);
        Mail::shouldReceive('build')->times(3)->withArgs(fn (array $config): bool => $config['require_tls'] && $config['scheme'] === 'smtp' && $config['password'] === 'smtp-secret')->andReturn($mailer);
        $client = new class extends Pop3Client
        {
            public array $messages = [];

            public function fetch(object $settings, Closure $select): Generator
            {
                $uids = array_map(fn (string $raw): string => md5($raw), $this->messages);
                foreach ($select($uids) as $id) {
                    yield $id => $this->messages[$id];
                }
            }
        };
        $this->app->instance(Pop3Client::class, $client);
        $make = fn (string $user, string $headers = ''): string => "From: Author <$user@example.org>\r\nReturn-Path: <$user@example.org>\r\nTo: desk@example.org\r\n".$headers
            ."Message-ID: <id-$user@example.org>\r\nSubject: =?UTF-8?B?".base64_encode('投稿咨询')."?=\r\nContent-Type: multipart/mixed; boundary=sample\r\n\r\n--sample\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".base64_encode('新作品<script>bad</script>')."\r\n--sample--\r\n";
        $client->messages = [1 => $make('old')];
        $this->artisan('clyra:mail-sync')->assertSuccessful();
        $this->assertDatabaseCount('mailbox_messages', 1);
        $client->messages += [
            2 => $make('writer'), 3 => $make('auto', "Auto-Submitted: auto-replied\r\n"),
            4 => $make('list', "List-ID: group\r\n"), 5 => $make('desk'), 6 => $make('mailer-daemon'),
            7 => str_replace('id-writer', 'id-different', $make('writer')), 8 => str_replace('Return-Path: <bounceuser@example.org>', 'Return-Path: <>', $make('bounceuser')),
        ];
        $this->post('/system/mailbox/sync')->assertSessionHasNoErrors();
        $this->artisan('clyra:mail-sync')->assertSuccessful();
        $this->assertDatabaseCount('mailbox_messages', 9);
        $messages = $mailer->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $receipt = $messages->first()->getOriginalMessage();
        $this->assertSame('writer@example.org', $receipt->getTo()[0]->getAddress());
        $this->assertSame('收到来信', $receipt->getTextBody());
        $this->assertSame('auto-replied', $receipt->getHeaders()->get('Auto-Submitted')->getBodyAsString());
        $this->assertSame('<id-different@example.org>', $receipt->getHeaders()->get('In-Reply-To')->getBodyAsString());
        $id = DB::table('mailbox_messages')->where('contact', 'writer@example.org')->where('direction', 'in')->value('id');
        $this->get('/system/mailbox/'.$id)->assertOk()->assertSee('投稿咨询')->assertSee('新作品')->assertDontSeeHtml('<script>bad</script>');
        $reply = ['reply_to' => $id, 'token' => (string) Str::uuid(), 'to' => 'other@example.org', 'subject' => 'Re: 投稿咨询', 'body' => '请在周五前提交。'];
        $this->post('/system/mailbox/send', $reply)->assertSessionHasNoErrors();
        $this->post('/system/mailbox/send', $reply)->assertSessionHasNoErrors();
        $this->assertCount(2, $messages);
        $this->assertSame('writer@example.org', $messages->last()->getOriginalMessage()->getTo()[0]->getAddress());
        $this->get('/system/mailbox?folder=out')->assertOk()->assertSee('已发送');
        $this->post('/system/mailbox/send', [
            'token' => (string) Str::uuid(), 'to' => 'writer@example.org', 'subject' => '账户通知', 'body' => '密码已更新',
        ])->assertSessionHasNoErrors();
        $this->assertCount(3, $messages);
        $this->assertFalse($messages->last()->getOriginalMessage()->getHeaders()->has('Auto-Submitted'));
        $user = User::factory()->create(['email' => 'writer@example.org']);
        $password = $user->password;
        $this->post('/system/users/'.$user->id.'/reset-password')->assertOk();
        $this->assertNotSame($password, $user->refresh()->password);
    }

    public function test_plain_utf8_subject_preserves_the_automatic_reply_marker(): void
    {
        $raw = "From: guest@example.org\nReturn-Path: <guest@example.org>\nTo: desk@example.org\nSubject: 自动回复 Re: 投稿\nContent-Type: text/html\n\n<p>来信已收到</p>";
        $message = IncomingMail::parse($raw, 'desk@example.org');
        $this->assertSame('自动回复 Re: 投稿', $message['subject']);
        $this->assertSame('来信已收到', $message['body']);
        $this->assertFalse($message['automatic']);
    }

    public function test_mail_failures_leave_a_visible_status_without_exposing_credentials(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post('/system/mailbox/settings', self::SETTINGS);
        $this->mock(Pop3Client::class)->shouldReceive('fetch')->once()->andThrow(new RuntimeException('pop-secret'));
        $this->post('/system/mailbox/sync')->assertSessionHasErrors('sync');
        $this->get('/system/mailbox')->assertOk()->assertSee('收信中断')->assertDontSee('pop-secret');
        Mail::shouldReceive('build')->once()->andThrow(new RuntimeException('smtp-secret'));
        $this->post('/system/mailbox/send', ['token' => (string) Str::uuid(), 'to' => 'test@example.org', 'subject' => 'test', 'body' => 'test'])->assertSessionHasErrors('send');
        $this->get('/system/mailbox?folder=out')->assertOk()->assertSee('发送失败')->assertDontSee('smtp-secret');
    }
}
