<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Delegation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function competition(?User $manager = null, string $mode = 'both'): int
    {
        return DB::table('competitions')->insertGetId([
            'name' => '诗词邀请赛', 'edition' => '第三届', 'phase' => 'registration', 'required_tasks' => 1,
            'rubric' => '[{"key":"content","label":"内容","max":100}]', 'registration_mode' => $mode, 'manager_id' => $manager?->id,
        ]);
    }

    private function school(int $competition, User $admin, User $teacher): int
    {
        $scope = DB::table('participations')->insertGetId(['unit_id' => DB::table('units')->insertGetId(['name' => '春晓中学']),
            'competition_id' => $competition, 'kind' => 'school']);
        Delegation::grant($admin, $teacher, 'SCHOOL_ADMIN', $scope);

        return $scope;
    }

    private function issue(User $actor, string $url): string
    {
        $this->actingAs($actor)->post($url)->assertRedirect()->assertSessionHasNoErrors();
        $secret = DB::table('registration_codes')->where('issuer_id', $actor->id)->latest('id')->value('secret');
        $code = Crypt::decryptString($secret);
        $this->assertMatchesRegularExpression('/^[0-9]{8}$/', $code);

        return $code;
    }

    public function test_individual_confirmation_opens_submission_and_only_event_staff_can_review(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $manager = User::factory()->create();
        $teacher = User::factory()->create();
        $contestant = User::factory()->create();
        $event = $this->competition($manager);
        $school = $this->school($event, $admin, $teacher);
        $url = "/competitions/$event/codes";
        $this->actingAs($teacher)->post($url)->assertForbidden();
        $this->actingAs($manager)->post("$url/$school")->assertForbidden();
        $code = $this->issue($manager, $url);
        $this->get('/workspaces')->assertOk()->assertSee($code);
        $this->actingAs($admin)->get("/manage/competitions/$event")->assertOk()->assertSee($code);
        $this->post('/grants', ['role' => 'CONTESTANT', 'email' => $contestant->email])->assertRedirect();
        $this->actingAs($contestant)->get('/workspaces')->assertOk()->assertSee('填写报名口令')->assertSee('还没有报名比赛')->assertDontSee($code);
        $this->post('/registration/confirm', ['token' => 'invalid'])->assertSessionHasErrors('code');
        $response = $this->postJson('/registration/preview', compact('code'))->assertOk()->assertJson([
            'name' => '诗词邀请赛', 'edition' => '第三届', 'type' => '个人报名', 'unit' => null,
        ]);
        $this->assertDatabaseMissing('role_grants', ['user_id' => $contestant->id, 'participation_id' => DB::table('registration_codes')->value('participation_id')]);
        $token = $response->json('token');
        $this->post('/registration/confirm', ['token' => $token, 'participation_id' => $school])->assertRedirect('/workspaces')->assertSessionHasNoErrors();
        $this->post('/registration/confirm', compact('token'))->assertSessionHasErrors('code');
        $scope = DB::table('participations')->where('kind', 'individual')->value('id');
        $this->assertDatabaseHas('role_grants', ['role' => 'CONTESTANT', 'user_id' => $contestant->id, 'participation_id' => $scope]);
        $this->post('/submissions', ['title' => '春江花月夜', 'participation_id' => $scope, 'material' => UploadedFile::fake()->createWithContent('poem.txt', '春江潮水连海平')])->assertRedirect('/submissions');
        $this->get('/submissions')->assertOk()->assertSee('待赛务审核');
        $this->get('/workspaces')->assertOk()->assertSee('诗词邀请赛')->assertViewHas('contestant', fn (array $data): bool => $data['competitions'] === 1 && $data['entries'] === 1);
        $entry = DB::table('entries')->first();
        $file = DB::table('materials')->first();
        $check = "/units/$scope/entries/$entry->id/materials/$file->id/check";
        $this->actingAs($teacher)->get("/units/$scope")->assertForbidden();
        $this->post($check, ['state' => 'approved'])->assertForbidden();
        $this->actingAs($manager)->get("/units/$scope")->assertOk()->assertSee('春江花月夜');
        $this->post($check, ['state' => 'approved'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('materials', ['id' => $file->id, 'checked_by' => $manager->id]);
    }

    public function test_school_code_is_scoped_and_prevents_cross_registration(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create();
        $contestant = User::factory()->create();
        $event = $this->competition();
        $scope = $this->school($event, $admin, $teacher);
        $url = "/competitions/$event/codes";
        $this->actingAs($teacher)->post('/competitions/'.$this->competition().'/codes/'.$scope)->assertForbidden();
        $code = $this->issue($teacher, "$url/$scope");
        $this->get("/units/$scope")->assertOk()->assertSee($code);
        $personal = $this->issue($admin, $url);
        $this->actingAs($contestant)->post("$url/$scope")->assertForbidden();
        $response = $this->postJson('/registration/preview', compact('code'))->assertOk()->assertJson(['type' => '集体报名', 'unit' => '春晓中学']);
        $this->post('/registration/confirm', ['token' => $response->json('token')])->assertSessionHasNoErrors();
        $this->get('/workspaces')->assertSee('春晓中学')->assertSee('第三届')->assertDontSee($code);
        foreach ([$code, $personal] as $duplicate) {
            $this->postJson('/registration/preview', ['code' => $duplicate])->assertUnprocessable()->assertJsonValidationErrors('code');
        }
        $this->actingAs($teacher)->delete("$url/$scope")->assertRedirect();
        $this->get("/units/$scope")->assertSee($contestant->email);
        $this->assertDatabaseHas('role_grants', ['user_id' => $contestant->id, 'participation_id' => $scope, 'revoked_at' => null]);
    }

    public function test_workbench_counts_delivered_mail_and_keeps_active_competitions_separate(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $teacher = User::factory()->create();
        $author = User::factory()->create();
        $event = $this->competition();
        $scope = $this->school($event, $admin, $teacher);
        Delegation::grant($teacher, $author, 'CONTESTANT', $scope);
        $this->actingAs($admin)->post('/system/communications', [
            'token' => (string) Str::uuid(), 'version' => 0, 'kind' => 'message', 'operation' => 'publish',
            'title' => '投稿须知', 'content' => '请核对报名单位', 'receiver' => 'uid', 'uid' => $author->id,
        ])->assertSessionHasNoErrors();
        $this->actingAs($author)->post('/inbox/read-all')->assertRedirect();
        $this->get('/workspaces')->assertOk()->assertViewHas('contestant', fn (array $data): bool => $data['messages'] === 1 && $data['entries'] === 0 && $data['competitions'] === 1);
        $this->get('/submissions?scope='.$scope)->assertOk()->assertSee('春晓中学');
        $this->get('/submissions?scope=99999')->assertNotFound();
        $this->actingAs($admin)->post('/system/communications/'.DB::table('communications')->value('id').'/withdraw')->assertRedirect();
        $this->actingAs($author)->get('/workspaces?lang=en')->assertSee('My competitions')
            ->assertSee('Enter registration code')->assertViewHas('contestant', fn (array $data): bool => $data['messages'] === 0);
    }

    public function test_changed_code_deadline_and_mode_are_checked_again_at_confirmation(): void
    {
        $this->freezeTime();
        $admin = User::factory()->create(['role' => 'admin']);
        $user = User::factory()->create();
        $event = $this->competition();
        $url = "/competitions/$event/codes";
        $this->postJson('/registration/preview', ['code' => '00001234'])->assertUnauthorized();
        $code = $this->issue($admin, $url);
        $this->actingAs($user)->postJson('/registration/preview', ['code' => 'abc'])->assertUnprocessable();
        $token = $this->postJson('/registration/preview', compact('code'))->assertOk()->json('token');
        $new = $this->issue($admin, $url);
        $this->actingAs($user)->post('/registration/confirm', compact('token'))->assertSessionHasErrors('code');
        $this->postJson('/registration/preview', compact('code'))->assertUnprocessable();
        $token = $this->postJson('/registration/preview', ['code' => $new])->assertOk()->json('token');
        DB::table('competitions')->update(['name' => '另一场比赛']);
        $this->post('/registration/confirm', compact('token'))->assertSessionHasErrors('code');
        $token = $this->postJson('/registration/preview', ['code' => $new])->assertOk()->json('token');
        DB::table('competitions')->update(['ends_at' => now('UTC')]);
        $this->post('/registration/confirm', compact('token'))->assertSessionHasErrors('code');
        DB::table('competitions')->update(['ends_at' => null, 'registration_mode' => 'school']);
        $this->postJson('/registration/preview', ['code' => $new])->assertUnprocessable();
        $this->actingAs($admin)->post($url)->assertForbidden();
        $this->assertDatabaseMissing('role_grants', ['user_id' => $user->id]);
    }
}
