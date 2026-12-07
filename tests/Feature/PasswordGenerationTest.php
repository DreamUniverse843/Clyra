<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordGenerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_generated_passwords_work_and_reimports_preserve_them(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $single = $this->postJson('/grants', ['email' => 'single@example.test', 'role' => 'ALL'])->assertOk();
        $this->assertTrue(Hash::check($single->json('password'), User::whereEmail('single@example.test')->firstOrFail()->password));
        $this->get('/system?section=grants')->assertRedirect(route('system.users'));
        $this->get(route('system.users', ['q' => 'single']))->assertOk()->assertSee('single@example.test')->assertDontSee('批量生成密码');
        $this->get(route('system.users.batch'))->assertOk()->assertSee('批量生成密码');
        $account = User::whereEmail('single@example.test')->firstOrFail();
        $this->get(route('system.users.show', $account))->assertOk()->assertSee('当前授权')->assertSee('重置密码');
        $this->post('/grants', ['email' => $account->email, 'role' => 'ALL', 'new_user' => '1'])->assertSessionHasErrors('email');
        $this->get(route('accounts.template'))->assertDownload('clyra-account-template.csv');
        $rows = "\xEF\xBB\xBFemail,name\r\nnew@example.test,\"测试,用户\"\r\nsingle@example.test,已有用户\r\n";
        $result = $this->batch($rows)->assertOk();
        $this->assertStringContainsString('no-store', $result->headers->get('Cache-Control'));
        $csv = explode("\r\n", $result->streamedContent());
        [$email,$name,$password] = str_getcsv($csv[1], escape: '');
        $this->assertSame('测试,用户', $name);
        $this->assertSame((string) User::whereEmail($email)->value('id'), str_getcsv($csv[1], escape: '')[4]);
        $this->assertMatchesRegularExpression('/^(?=.*[A-Z])(?=.*[a-z])(?=.*[0-9])[A-Za-z0-9]{20}$/', $password);
        $this->assertTrue(Hash::check($password, User::whereEmail($email)->firstOrFail()->password));
        $this->assertSame('', str_getcsv($csv[2], escape: '')[2]);
        $this->assertTrue(Hash::check($single->json('password'), User::whereEmail('single@example.test')->firstOrFail()->password));
        $this->batch("email\nnew@example.test\nmissing@example.test", 'reset')->assertSessionHasErrors('file');
        $this->assertTrue(Hash::check($password, User::whereEmail($email)->firstOrFail()->password));
        $reset = $this->batch("email\nnew@example.test", 'reset')->assertOk()->streamedContent();
        $next = str_getcsv(explode("\r\n", $reset)[1], escape: '')[2];
        $this->assertNotSame($password, $next);
        $this->assertTrue(Hash::check($next, User::whereEmail($email)->firstOrFail()->password));
        $this->batch("email\na@example.test\nA@example.test")->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('users', ['email' => 'a@example.test']);
        $this->actingAs(User::factory()->create(['role' => 'reviewer']));
        $this->batch($rows)->assertForbidden();
        $this->get(route('system.users'))->assertForbidden();
        $this->post(route('system.users.reset', $account))->assertForbidden();
    }

    private function batch(string $csv, string $operation = 'provision')
    {
        return $this->post(route('accounts.passwords'), [
            'operation' => $operation, 'role' => 'ALL', 'length' => 20,
            'file' => UploadedFile::fake()->createWithContent('accounts.csv', $csv),
        ]);
    }
}
