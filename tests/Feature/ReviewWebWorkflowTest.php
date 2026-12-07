<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewWebWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_and_reviewer_can_complete_review_using_web_forms(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $reviewer = User::factory()->create(['role' => 'reviewer']);
        $outsider = User::factory()->create(['role' => 'reviewer']);

        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('登录评审系统');
        $this->post('/login', ['email' => $admin->email, 'password' => 'incorrect'])
            ->assertSessionHasErrors('email');
        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertRedirect('/workspaces');
        $this->get('/manage/competitions')->assertOk()->assertSee('创建比赛');
        $this->get('/review')->assertForbidden();

        $this->post('/manage/competitions', [
            'name' => '示例比赛', 'required_tasks' => 2,
            'rubric' => [['key' => 'content', 'label' => '内容', 'max' => 100]],
        ])->assertRedirect();
        $competition = DB::table('competitions')->value('id');
        $competitionPage = "/manage/competitions/$competition";
        $this->get($competitionPage)->assertOk()->assertSee('示例比赛');

        $this->post("$competitionPage/entries", ['title' => '实名作品名称', 'code' => '1073004'])->assertRedirect();
        $entry = DB::table('entries')->value('id');
        $entryPage = "/manage/entries/$entry";
        $this->get($entryPage)->assertOk()->assertSee('实名作品名称');
        $this->from($entryPage)->post("$entryPage/materials", [
            'material' => UploadedFile::fake()->createWithContent('private.txt', 'Anonymous material'),
        ])->assertRedirect($entryPage)->assertSessionHasNoErrors();

        $this->from($competitionPage)->post("$competitionPage/tasks", ['preview' => '1'])
            ->assertRedirect($competitionPage);
        $this->assertDatabaseCount('review_tasks', 0);
        $this->get($competitionPage)->assertOk()->assertSee('待生成 2');
        $this->from($competitionPage)->post("$competitionPage/tasks", ['preview' => '0'])->assertRedirect($competitionPage);
        $this->assertDatabaseCount('review_tasks', 2);

        $task = DB::table('review_tasks')->where('number', 1)->value('id');
        $this->from($entryPage)->post("$entryPage/tasks/$task/assignments", [
            'reviewer_id' => $reviewer->id,
            'material_id' => DB::table('materials')->value('id'),
            'batch' => '01',
        ])->assertRedirect($entryPage)->assertSessionHasNoErrors();
        $assignment = DB::table('assignments')->value('id');
        $assignmentPage = "/review/$assignment";
        $this->get($entryPage)->assertOk()->assertSee('已发放，待评分');
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->actingAs($outsider)->get($assignmentPage)->assertNotFound();
        $this->actingAs($outsider)->get("$assignmentPage/material")->assertNotFound();
        $this->actingAs($reviewer)->get('/manage/competitions')->assertForbidden();
        $this->get('/review')->assertOk()->assertSee('待评分');
        $this->get($assignmentPage)->assertOk()->assertSee('满分 100')
            ->assertDontSee('实名作品名称')->assertDontSee('1073004');
        $this->get("$assignmentPage/material")->assertDownload('material.txt');

        $this->from($assignmentPage)->post("$assignmentPage/score", ['dimensions' => ['content' => '']])
            ->assertRedirect($assignmentPage)->assertSessionHasErrors('dimensions.content');
        $this->from($assignmentPage)->post("$assignmentPage/score", ['dimensions' => ['content' => 0]])
            ->assertRedirect($assignmentPage)->assertSessionHasNoErrors();

        $this->get($assignmentPage)->assertOk()->assertSee('综合成绩')->assertSee('已提交');
        $this->actingAs($admin)->get($entryPage)->assertOk()->assertSee('已评分 1 / 2');
        $score = DB::table('scores')->first();
        $correction = ['reason' => '复核分项', 'previous' => hash('sha256', $score->dimensions), 'dimensions' => ['content' => 50]];
        $this->post("/system/scores/$assignment", $correction)->assertRedirect();
        $this->post("/system/scores/$assignment", $correction)->assertConflict();
        $this->assertDatabaseHas('score_revisions', ['actor_id' => $admin->id, 'reason' => '复核分项']);
        $this->get($entryPage)->assertSee('复核分项');
        $this->get('/system/results')->assertOk()->assertSee('待评齐');
    }
}
