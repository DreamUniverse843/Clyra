<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_inline_edits_only_change_the_selected_field(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $account = User::factory()->create(['email' => 'original@example.test']);
        $url = route('system.users.update', $account);

        $this->actingAs($admin)->patch($url, ['name' => '陈老师'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('original@example.test', $account->refresh()->email);
        $this->patch($url, ['email' => 'updated@example.test'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('陈老师', $account->refresh()->name);
        $this->patch($url, ['email' => $admin->email])->assertSessionHasErrors('email');
        $this->patch($url, [])->assertSessionHasErrors(['name', 'email']);
        $this->patch($url, ['name' => '', 'email' => 'empty@example.test'])->assertSessionHasErrors('name');
        $this->assertSame('updated@example.test', $account->refresh()->email);
    }

    public function test_uid_search_and_account_status_are_independent_of_grants(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $token = str_repeat('a', 64);
        $reviewer = User::factory()->create(['role' => 'reviewer', 'token_hash' => hash('sha256', $token)]);
        $other = User::factory()->create();

        $this->actingAs($admin)->get(route('system.users', ['q' => $reviewer->id, 'view' => 'table']))
            ->assertOk()->assertSee('UID')->assertSee($reviewer->email)->assertDontSee($other->email);
        $this->get(route('system.users', ['q' => $reviewer->id, 'view' => 'cards']))->assertOk()->assertSee($reviewer->email);
        $this->patch(route('system.users.update', $reviewer), ['name' => '新姓名', 'email' => $reviewer->email])->assertRedirect();
        $this->post(route('system.users.status', $admin), ['disabled' => 1])->assertConflict();
        $this->post(route('system.users.status', $reviewer), ['disabled' => 1])->assertRedirect();
        $this->get(route('system.users.show', $reviewer))->assertSee('已停用')->assertSee('评审员');
        $this->withToken($token)->getJson('/api/assignments')->assertForbidden();

        $this->post('/logout');
        $this->post('/login', ['email' => $reviewer->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->actingAs($admin)->post(route('system.users.status', $reviewer), ['disabled' => 0])->assertRedirect();
        $this->withToken($token)->getJson('/api/assignments')->assertOk();
    }
}
