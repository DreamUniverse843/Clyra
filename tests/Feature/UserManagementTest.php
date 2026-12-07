<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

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
