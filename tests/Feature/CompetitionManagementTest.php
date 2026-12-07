<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CompetitionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_competition_schedule_is_validated_and_editable(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('manage.competitions.new'))->assertOk()->assertSee('起始时间')->assertSee('结束时间');
        $data = [
            'name' => '示例赛事',
            'edition' => '第一届',
            'phase' => 'registration',
            'starts_at' => '2026-12-08T09:00',
            'ends_at' => '2026-12-18T18:00',
            'required_tasks' => 2,
            'rubric' => [['label' => '内容', 'max' => 100]],
        ];
        $this->post(route('manage.competitions.store'), array_replace($data, ['ends_at' => '2026-12-08T08:59']))
            ->assertSessionHasErrors('ends_at');
        $this->assertDatabaseCount('competitions', 0);
        $this->post(route('manage.competitions.store'), $data)->assertSessionHasNoErrors();
        $competition = DB::table('competitions')->first();
        $this->assertSame('2026-12-08 01:00:00', $competition->starts_at);
        $this->assertSame('dimension_1', json_decode($competition->rubric, true)[0]['key']);
        $this->get(route('manage.competitions'))->assertSee('第一届')->assertSee('报名中')->assertSee('2026-12-08 09:00');
        $this->get(route('manage.competitions.edit', $competition->id))->assertOk()->assertSee('2026-12-08T09:00');
        $this->patch(route('manage.competitions.update', $competition->id), [
            'name' => $data['name'],
            'phase' => 'review',
            'starts_at' => $data['starts_at'],
            'ends_at' => '2026-12-20T18:00',
        ])->assertRedirect(route('manage.competition', $competition->id));
        $this->get(route('manage.competition', $competition->id))->assertSee('评审中')->assertSee('2026-12-20 18:00');
    }
}
