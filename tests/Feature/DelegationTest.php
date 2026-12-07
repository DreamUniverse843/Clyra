<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Delegation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DelegationTest extends TestCase
{
    use RefreshDatabase;

    public function test_initialization_requires_the_current_token_and_stays_locked(): void
    {
        $this->get('/')->assertRedirect('/setup');
        $this->get('/setup')->assertOk()->assertSee('检查运行环境');
        $this->post('/setup', ['token' => 'invalid'])->assertSessionHasErrors('token');
        DB::table('installation')->update(['setup_token_hash' => hash('sha256', 'local-proof')]);
        $this->post('/setup', ['token' => 'local-proof'])->assertRedirect('/setup');
        $this->get('/setup')->assertSee('设置站点');
        $this->post('/setup', ['name' => '春季盲审', 'timezone' => 'Asia/Shanghai'])->assertRedirect('/setup');
        $this->post('/setup', ['name' => '测试管理员', 'email' => 'admin@example.test', 'password' => 'testpassword123', 'password_confirmation' => 'testpassword123'])->assertRedirect('/setup/complete');
        $this->get('/setup/complete')->assertOk()->assertSee('初始化完成');
        $this->get('/setup')->assertNotFound();
        $this->get('/workspaces')->assertOk()->assertSee('春季盲审');
        $this->get('/system')->assertOk();
        $this->get('/system/results')->assertOk();
        $this->post('/grants/'.DB::table('role_grants')->value('id').'/revoke')->assertConflict();
    }

    public function test_scopes_delegation_and_independent_grants(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create();
        $reviewer = User::factory()->create();
        $school = User::factory()->create();
        $competition = DB::table('competitions')->insertGetId(['name' => '春季', 'required_tasks' => 2, 'rubric' => '[]']);
        $scopes = [];
        foreach (['A' => 'score', 'B' => 'score', 'C' => 'school', 'D' => 'school'] as $name => $kind) {
            $unit = DB::table('units')->insertGetId(compact('name'));
            $scopes[] = DB::table('participations')->insertGetId(['competition_id' => $competition, 'unit_id' => $unit, 'kind' => $kind]);
        }
        [$a,$b,$c,$d] = $scopes;
        Delegation::grant($admin, $manager, 'SCORE_ADMIN', $a);
        Delegation::grant($admin, $school, 'SCHOOL_ADMIN', $c);
        $this->actingAs($manager)->get("/units/$a")->assertOk();
        $this->get("/units/$b")->assertForbidden();
        $this->post('/grants', ['email' => $reviewer->email, 'role' => 'ALL'])->assertForbidden();
        $this->post('/grants', ['email' => $reviewer->email, 'role' => 'SCORE', 'participation_id' => $b])->assertForbidden();
        $this->post('/grants', ['email' => $reviewer->email, 'role' => 'SCORE', 'participation_id' => $a])->assertRedirect();
        Delegation::grant($admin, $reviewer, 'SCORE', $a);
        $this->actingAs($school)->post("/units/$c/entries", ['title' => '作品', 'code' => 'C01'])->assertRedirect();
        $this->get("/units/$c")->assertSee('作品');
        $this->post("/units/$d/entries", ['title' => '其他单位', 'code' => 'D01'])->assertForbidden();
        $this->actingAs($admin)->post('/grants/'.Delegation::grants($manager)->value('id').'/revoke')->assertRedirect();
        $this->assertSame(1, Delegation::grants($reviewer)->count());
        $this->actingAs($manager)->get("/units/$a")->assertForbidden();
        $token = bin2hex(random_bytes(32));
        $school->forceFill(['token_hash' => hash('sha256', $token)])->save();
        $this->withToken($token)->getJson("/api/units/$c")->assertOk()->assertJsonPath('entries.0.current_code', 'C01');
        $this->getJson("/api/units/$d")->assertForbidden();
    }
}
