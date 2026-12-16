<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Delegation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private User $author;

    private int $competition;

    private int $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->teacher = User::factory()->create();
        $this->author = User::factory()->create();
        $this->competition = DB::table('competitions')->insertGetId([
            'name' => '诗词赛', 'phase' => 'registration', 'required_tasks' => 1,
            'rubric' => '[{"key":"content","label":"内容","max":100}]',
        ]);
        $this->school = $this->participation('School');
        Delegation::grant($this->admin, $this->teacher, 'SCHOOL_ADMIN', $this->school);
        Delegation::grant($this->teacher, $this->author, 'CONTESTANT', $this->school);
    }

    private function participation(string $name): int
    {
        return DB::table('participations')->insertGetId([
            'unit_id' => DB::table('units')->insertGetId(compact('name')),
            'competition_id' => $this->competition, 'kind' => 'school',
        ]);
    }

    /** @return array{participation_id:int, title:string, material:UploadedFile} */
    private function submission(): array
    {
        return ['participation_id' => $this->school, 'title' => '独钓寒江雪',
            'material' => UploadedFile::fake()->createWithContent('name-and-school.txt', '千山鸟飞绝')];
    }

    public function test_teacher_returns_one_version_and_only_the_approved_revision_enters_blind_review(): void
    {
        Storage::fake('local');
        $this->actingAs($this->author)->get('/workspaces')->assertOk()->assertSee('我的作品');
        $this->post('/submissions', $this->submission() + ['contestant_id' => $this->teacher->id])->assertRedirect('/submissions');
        $entry = DB::table('entries')->first();
        $this->assertSame($this->author->id, $entry->contestant_id);
        $this->assertStringStartsWith('A-', $entry->current_code);
        $this->get('/submissions')->assertOk()->assertSee('待老师审核');
        $this->post("/submissions/$entry->id", $this->submission())->assertConflict();
        $first = DB::table('materials')->first();
        $this->assertSame([$first->path], Storage::disk('local')->allFiles());
        $path = "/units/$this->school/entries/$entry->id/materials";
        $generate = "/manage/competitions/$this->competition/tasks";
        $this->actingAs($this->admin)->post($generate)->assertRedirect();
        $this->assertDatabaseCount('review_tasks', 0);
        $this->actingAs($this->teacher)->get("/units/$this->school")->assertOk()->assertSee('独钓寒江雪');
        $this->get("$path/$first->id")->assertDownload('material.txt');
        $this->assertDatabaseHas('activity_log', ['actor_id' => $this->teacher->id, 'action' => "GET $path/$first->id"]);
        $this->post("$path/$first->id/check", ['state' => 'returned'])->assertSessionHasErrors('reason');
        $this->post("$path/$first->id/check", ['state' => 'returned', 'reason' => '请删除署名'])->assertRedirect();
        $this->actingAs($this->author)->get('/submissions')->assertSee('请删除署名')->assertSee('重新提交');
        $this->post("/submissions/$entry->id", $this->submission())->assertRedirect();
        $latest = DB::table('materials')->latest('id')->first();
        $this->assertDatabaseCount('materials', 2);
        $this->assertDatabaseCount('entries', 1);
        $this->actingAs($this->teacher)->post("$path/$first->id/check", ['state' => 'approved'])->assertConflict();
        $this->post("$path/$latest->id/check", ['state' => 'approved'])->assertRedirect();
        $this->actingAs($this->admin)->post($generate)->assertRedirect();
        $task = DB::table('review_tasks')->value('id');
        $assign = "/manage/entries/$entry->id/tasks/$task/assignments";
        $reviewer = User::factory()->create(['role' => 'reviewer']);
        $payload = ['reviewer_id' => $reviewer->id, 'material_id' => $latest->id, 'batch' => '01'];
        $this->post($assign, ['material_id' => $first->id] + $payload)->assertSessionHasErrors();
        $this->assertDatabaseCount('assignments', 0);
        $this->post($assign, $payload)->assertSessionHasNoErrors();
        $id = DB::table('assignments')->value('id');
        $publish = "/manage/entries/$entry->id/publication";
        $this->post($publish)->assertConflict();
        $this->actingAs($reviewer)->get("/review/$id")->assertOk()->assertDontSee($entry->title)->assertDontSee($this->author->email);
        $score = ['dimensions' => ['content' => 0], 'comment' => '评审内部意见'];
        $this->post("/review/$id/score", ['draft' => '1'] + $score)->assertSessionHasNoErrors();
        $this->get("/review/$id")->assertSee('评审内部意见');
        $this->assertDatabaseCount('scores', 0);
        $this->post("/review/$id/score", $score)->assertSessionHasNoErrors();
        $this->post("/review/$id/score", ['draft' => 1] + $score)->assertSessionHasErrors();
        $this->actingAs($this->author)->getJson('/submissions')->assertJsonPath('entries.0.published_average', null)
            ->assertJsonPath('entries.0.status', '已评齐，待发布')->assertJsonMissingPath('entries.0.average');
        $this->post($publish)->assertForbidden();
        $this->actingAs($this->admin)->get("/manage/entries/$entry->id")->assertOk()->assertSee('评审内部意见');
        $this->post($publish, ['feedback' => '请注意平仄'])->assertRedirect();
        $this->post("/system/scores/$id", [])->assertConflict();
        $export = $this->get('/system/results.csv')->assertDownload('results.csv')->streamedContent();
        $this->assertStringContainsString($entry->current_code.',1,1,0,1', $export);
        $this->assertStringNotContainsString($entry->title, $export);
        $this->actingAs($this->author)->get('/submissions')->assertSee('请注意平仄')->assertSee('成绩已发布')
            ->assertDontSee('评审内部意见')->assertDontSee($reviewer->email);
        $this->actingAs($this->teacher)->get("/units/$this->school")->assertSee('请注意平仄');
        $this->actingAs($this->admin)->delete($publish)->assertRedirect();
        $this->actingAs($this->author)->get('/submissions')->assertDontSee('请注意平仄');
    }

    public function test_ownership_scope_revocation_and_deadline_protect_files_and_status(): void
    {
        Storage::fake('local');
        $this->freezeTime();
        $other = User::factory()->create();
        $school = $this->participation('Other school');
        Delegation::grant($this->admin, $other, 'SCHOOL_ADMIN', $school);
        $this->actingAs($this->author)->post('/submissions', ['participation_id' => $school] + $this->submission())->assertForbidden();
        $this->post('/submissions', $this->submission())->assertRedirect();
        $entry = DB::table('entries')->first();
        $file = DB::table('materials')->first();
        $url = "/units/$this->school/entries/$entry->id/materials/$file->id";
        $this->get($url)->assertDownload('material.txt');
        $this->post("$url/check", ['state' => 'approved'])->assertForbidden();
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->post("$url/check", ['state' => 'approved'])->assertForbidden();
        $this->post('/grants', ['email' => $other->email, 'role' => 'CONTESTANT', 'participation_id' => $this->school])->assertForbidden();
        $this->actingAs($this->teacher)->post('/grants', ['email' => $other->email, 'role' => 'CONTESTANT', 'participation_id' => $this->school])->assertRedirect();
        $this->actingAs($other)->get('/submissions')->assertOk()->assertDontSee($entry->title);
        $this->get($url)->assertForbidden();
        $this->post("/submissions/$entry->id", $this->submission())->assertNotFound();
        DB::table('competitions')->update(['ends_at' => now('UTC')]);
        $this->post('/submissions', $this->submission())->assertSessionHasErrors('material');
        $this->assertDatabaseCount('entries', 1);
        $this->assertSame([$file->path], Storage::disk('local')->allFiles());
        $grant = Delegation::grants($other)->where('role', 'CONTESTANT')->value('id');
        $this->actingAs($this->teacher)->post("/grants/$grant/revoke")->assertRedirect();
        $this->actingAs($other)->get('/submissions')->assertForbidden();
    }

    public function test_token_upload_strips_extra_image_data_and_uses_the_api_language(): void
    {
        Storage::fake('local');
        $token = bin2hex(random_bytes(32));
        $this->author->forceFill(['token_hash' => hash('sha256', $token)])->save();
        $this->getJson('/api/submissions')->assertUnauthorized();
        $this->withToken($token)->withHeader('Accept-Language', 'en');
        $image = UploadedFile::fake()->image('author.jpg', 20, 30);
        $file = UploadedFile::fake()->createWithContent('author.jpg', $image->getContent().'Author name');
        $this->post('/api/submissions', [
            'title' => '<b>Test poem</b>', 'participation_id' => $this->school, 'material' => $file,
        ], ['Accept' => 'application/json'])->assertCreated();
        $path = DB::table('materials')->value('path');
        Storage::disk('local')->assertExists($path);
        $this->assertStringNotContainsString('Author name', Storage::disk('local')->get($path));
        $this->getJson('/api/submissions')->assertOk()->assertJsonPath('entries.0.status', 'Pending teacher review');
        $this->actingAs($this->author)->get('/submissions?lang=en')->assertSee('<b>Test poem</b>')
            ->assertDontSeeHtml('<b>Test poem</b>')->assertSee('Submission history');
        $this->actingAs($this->teacher)->get("/units/$this->school?lang=en")->assertSee('Organization entries')
            ->assertSee('Approve')->assertSee('Return for changes');
    }

    public function test_same_organization_reviewer_cannot_receive_an_entry(): void
    {
        Storage::fake('local');
        $this->actingAs($this->author)->post('/submissions', $this->submission())->assertRedirect();
        $entry = DB::table('entries')->first();
        $file = DB::table('materials')->first();
        $this->actingAs($this->teacher)->post("/units/$this->school/entries/$entry->id/materials/$file->id/check", ['state' => 'approved'])->assertRedirect();
        $this->actingAs($this->admin)->post("/manage/competitions/$this->competition/tasks")->assertRedirect();
        $task = DB::table('review_tasks')->value('id');
        $reviewer = User::factory()->create(['role' => 'reviewer']);
        Delegation::grant($this->admin, $reviewer, 'SCHOOL_ADMIN', $this->school);
        $this->post("/manage/entries/$entry->id/tasks/$task/assignments", [
            'reviewer_id' => $reviewer->id, 'material_id' => $file->id, 'batch' => '01',
        ])->assertSessionHasErrors();
        $this->assertDatabaseCount('assignments', 0);
    }
}
