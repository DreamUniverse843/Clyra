<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommunicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_notice_and_inbox_share_one_publication_and_withdrawal(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = User::factory()->create();
        User::factory()->create(['disabled_at' => now()]);
        $this->get('/inbox')->assertRedirect('/login');
        $this->actingAs($reader)->get('/system/communications')->assertForbidden();
        $this->post('/system/communications')->assertForbidden();
        $this->actingAs($admin)->get('/system/communications/new')->assertOk()->assertSee('新建通知');
        $data = [
            'token' => (string) Str::uuid(), 'version' => 0, 'kind' => 'both', 'operation' => 'draft',
            'title' => '投稿须知', 'content' => "**核对编号**\n<script>alert(1)</script>",
            'title_en' => 'Submission notice', 'content_en' => 'Check your code',
        ];
        $this->post('/system/communications', $data)->assertRedirect('/system/communications');
        $id = DB::table('communications')->value('id');
        $url = "/system/communications/$id";
        $this->get($url)->assertOk()->assertSee('投稿须知');
        $this->get('/workspaces')->assertDontSee('投稿须知');
        $this->assertDatabaseCount('message_recipients', 0);
        $publish = ['operation' => 'publish', 'version' => 1] + $data;
        $this->post($url, $publish)->assertRedirect('/system/communications');
        $this->post($url, $publish)->assertSessionHasErrors('version');
        $this->assertDatabaseCount('message_recipients', 2);
        $this->get($url)->assertOk()->assertSee('撤回发布');
        $this->post('/logout');
        $this->get('/login')->assertSee('投稿须知')->assertSeeHtml('<strong>核对编号</strong>')->assertDontSeeHtml('<script>alert(1)</script>');
        $this->get('/login?lang=en')->assertSee('Submission notice')->assertSee('Check your code');
        $this->actingAs($reader)->get('/workspaces?lang=zh_CN')->assertSee('1 封未读站内信');
        $this->get("/inbox/$id")->assertOk()->assertSee('核对编号')->assertSee('暂无未读站内信。');
        $this->post("$url/withdraw")->assertForbidden();
        $this->actingAs($admin)->get('/system/communications')->assertOk()->assertSee('1 / 2');
        $this->post($url, ['version' => 2, 'title' => '新标题'] + $publish)->assertSessionHasNoErrors();
        $this->get('/system/communications')->assertSee('1 / 2');
        $this->post("$url/withdraw")->assertRedirect('/system/communications');
        $this->actingAs($reader)->get("/inbox/$id")->assertNotFound();
        $this->get('/inbox')->assertDontSee('新标题');
        $this->post('/logout');
        $this->get('/login')->assertDontSee('新标题');
    }

    public function test_private_recipients_are_isolated_and_duplicate_sends_are_ignored(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $recipient = User::factory()->create(['role' => 'reviewer']);
        $other = User::factory()->create();
        $this->actingAs($admin);
        $data = [
            'version' => 0, 'kind' => 'message', 'operation' => 'publish', 'title' => '私人通知',
            'content' => '个人收件箱内容',
        ];
        $this->post('/system/communications', ['receiver' => 'uid', 'uid' => 99999, 'token' => (string) Str::uuid()] + $data)
            ->assertSessionHasErrors('receiver');
        $this->assertDatabaseCount('communications', 0);
        foreach (['uid' => $recipient->id, 'email' => $recipient->email, 'role' => 'SCORE'] as $receiver => $target) {
            $payload = ['receiver' => $receiver, $receiver => $target, 'token' => (string) Str::uuid()] + $data;
            $this->post('/system/communications', $payload)->assertSessionHasNoErrors();
            $this->post('/system/communications', $payload)->assertSessionHasNoErrors();
        }
        $this->assertDatabaseCount('communications', 3);
        $this->assertDatabaseCount('message_recipients', 3);
        $id = DB::table('communications')->value('id');
        $this->get("/inbox/$id")->assertNotFound();
        $this->post('/logout');
        $this->get('/login')->assertDontSee('私人通知');
        $this->actingAs($other)->get('/inbox')->assertOk()->assertDontSee('私人通知');
        $this->get("/inbox/$id")->assertNotFound();
        $this->post('/inbox/read-all')->assertRedirect();
        $this->actingAs($recipient)->get('/inbox')->assertOk()->assertSee('3 封未读站内信');
        $this->post('/inbox/read-all')->assertRedirect();
        $this->get('/inbox')->assertSee('暂无未读站内信。');
        $this->get("/inbox/$id")->assertSee('个人收件箱内容');
    }
}
