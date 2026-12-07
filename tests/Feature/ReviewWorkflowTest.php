<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_review_workflow_is_blind_and_counted_by_slot(): void
    {
        Storage::fake('local');
        $admin = $this->account('admin');
        $first = $this->account('reviewer');
        $second = $this->account('reviewer');
        $third = $this->account('reviewer');
        $this->withToken($admin['token']);

        $competition = $this->postJson('/api/competitions', [
            'name' => 'Prototype',
            'required_tasks' => 2,
            'rubric' => [
                ['key' => 'content', 'label' => 'Content', 'max' => 60],
                ['key' => 'delivery', 'label' => 'Delivery', 'max' => 40],
            ],
        ])->assertCreated()->json('id');
        $entry = $this->postJson("/api/competitions/$competition/entries", [
            'code' => '1073004', 'title' => 'Private registration title',
        ])->assertCreated()->json('id');
        $generate = "/api/competitions/$competition/tasks";
        $status = "/api/entries/$entry/review-status";

        $this->postJson($generate)->assertOk()->assertJsonPath('blocked_entries.0', '1073004');
        $material = $this->upload($entry, 'Original review copy');
        $this->postJson($generate, ['preview' => true])->assertOk()->assertJsonPath('to_generate', 2);
        $this->assertDatabaseCount('review_tasks', 0);
        $this->postJson($generate)->assertOk()->assertJsonPath('generated', 2);
        $this->postJson($generate)->assertOk()->assertJsonPath('generated', 0);
        $slots = $this->getJson($status)->assertOk()->json('tasks');

        $firstSlot = $slots[0]['id'];
        $secondSlot = $slots[1]['id'];
        $this->postJson("/api/tasks/$firstSlot/assignments", [
            'reviewer_id' => $first['id'], 'material_id' => 999999, 'batch' => '01',
        ])->assertUnprocessable();
        $one = $this->assign($firstSlot, $first, $material);
        $this->postJson("/api/tasks/$secondSlot/assignments", [
            'reviewer_id' => $first['id'], 'material_id' => $material, 'batch' => '01',
        ])->assertConflict();
        $two = $this->assign($secondSlot, $second, $material);
        $this->postJson("/api/tasks/$secondSlot/assignments", [
            'reviewer_id' => $third['id'], 'material_id' => $material, 'batch' => '01',
        ])->assertConflict();

        $this->withToken($first['token']);
        $this->getJson('/api/assignments')->assertOk()->assertJsonCount(1)
            ->assertJsonMissingPath('0.entry_code')->assertJsonMissingPath('0.title');
        $this->get("/api/assignments/$two/material")->assertNotFound();
        $this->get("/api/assignments/$one/material")->assertDownload('material.txt');
        $this->putJson("/api/assignments/$one/score", ['dimensions' => ['content' => 48]])->assertUnprocessable();
        $score = ['dimensions' => ['content' => 48, 'delivery' => 0]];
        $this->putJson("/api/assignments/$one/score", $score)->assertCreated()->assertJsonPath('total', 48);
        $this->putJson("/api/assignments/$one/score", $score)->assertOk();
        $this->putJson("/api/assignments/$one/score", ['dimensions' => ['content' => 49, 'delivery' => 0]])->assertConflict();

        $this->withToken($admin['token']);
        $this->getJson($status)->assertOk()->assertJsonPath('completed', 1)->assertJsonPath('complete', false);
        $this->patchJson("/api/entries/$entry/code", ['code' => '1073005'])->assertOk();
        $replacementMaterial = $this->upload($entry, 'Repaired review copy');
        $replacement = $this->postJson("/api/tasks/$secondSlot/assignments", [
            'reviewer_id' => $third['id'],
            'material_id' => $replacementMaterial,
            'batch' => '02',
            'replaces_assignment_id' => $two,
            'replacement_reason' => 'Repaired material and reassigned.',
        ])->assertCreated()->json('id');

        $this->withToken($second['token'])->putJson("/api/assignments/$two/score", $score)->assertNotFound();
        $this->withToken($third['token'])->putJson("/api/assignments/$replacement/score", $score)->assertCreated();
        $this->withToken($admin['token'])->getJson($status)->assertOk()
            ->assertJsonPath('code', '1073005')
            ->assertJsonPath('complete', true)->assertJsonPath('average', 48)
            ->assertJsonPath('assignment_history.0.entry_code', '1073004')
            ->assertJsonPath('assignment_history.0.material_id', $material)
            ->assertJsonPath('assignment_history.2.material_id', $replacementMaterial);
        $this->assertDatabaseCount('scores', 2);
        $this->assertDatabaseCount('review_tasks', 2);

        $this->patchJson("/api/competitions/$competition/task-count", ['required_tasks' => 1])->assertConflict();
        $this->patchJson("/api/competitions/$competition/task-count", ['required_tasks' => 3])->assertOk();
        $this->postJson($generate)->assertOk()->assertJsonPath('generated', 1);
        $this->getJson($status)->assertOk()->assertJsonPath('completed', 2)->assertJsonPath('complete', false);
    }

    private function account(string $role): array
    {
        $token = bin2hex(random_bytes(32));
        $user = User::factory()->create(['role' => $role, 'token_hash' => hash('sha256', $token)]);

        return ['id' => $user->id, 'token' => $token];
    }

    private function upload(string $entry, string $content): int
    {
        $file = UploadedFile::fake()->createWithContent('identifying-name.txt', $content);

        return $this->post("/api/entries/$entry/materials", ['material' => $file], ['Accept' => 'application/json'])
            ->assertCreated()->json('id');
    }

    private function assign(int $slot, array $reviewer, int $material): int
    {
        return $this->postJson("/api/tasks/$slot/assignments", [
            'reviewer_id' => $reviewer['id'], 'material_id' => $material, 'batch' => '01',
        ])->assertCreated()->json('id');
    }
}
