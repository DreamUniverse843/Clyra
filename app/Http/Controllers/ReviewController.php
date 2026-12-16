<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CompetitionSchedule;
use App\Services\Delegation;
use App\Services\Submissions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReviewController extends Controller
{
    public function createCompetition(Request $request): JsonResponse
    {
        $rubric = $request->input('rubric');
        if (is_array($rubric) && array_is_list($rubric)) {
            foreach ($rubric as $index => $dimension) {
                if (is_array($dimension) && ! array_key_exists('key', $dimension)) {
                    $rubric[$index]['key'] = 'dimension_'.($index + 1);
                }
            }
            $request->merge(['rubric' => $rubric]);
        }
        $data = $request->validate(CompetitionSchedule::rules() + [
            'name' => 'required|string|max:255',
            'required_tasks' => 'required|integer|min:1|max:20',
            'rubric' => 'required|array|list|max:20',
            'rubric.*' => 'required|array:key,label,max',
            'rubric.*.key' => 'required|string|regex:/^[a-z][a-z0-9_]{0,39}$/|distinct',
            'rubric.*.label' => 'required|string|max:100',
            'rubric.*.max' => 'required|integer|min:1|max:10000',
        ]);
        $data['rubric'] = json_encode($data['rubric'], JSON_THROW_ON_ERROR);

        return response()->json(['id' => $this->insert('competitions', CompetitionSchedule::normalize($data))], 201);
    }

    public function updateCompetition(Request $request, int $competition): JsonResponse
    {
        $this->find('competitions', $competition);
        if ($request->hasAny(['starts_at', 'ends_at'])) {
            $request->mergeIfMissing(['starts_at' => null, 'ends_at' => null]);
        }
        $data = $request->validate(CompetitionSchedule::rules() + ['name' => 'required|string|max:255']);
        DB::table('competitions')->where('id', $competition)->update(CompetitionSchedule::normalize($data) + ['updated_at' => now()]);

        return response()->json(['id' => $competition]);
    }

    public function setTaskCount(Request $request, int $competition): JsonResponse
    {
        $count = (int) $request->validate(['required_tasks' => 'required|integer|min:1|max:20'])['required_tasks'];

        DB::transaction(function () use ($competition, $count): void {
            $record = $this->locked('competitions', $competition);
            abort_if($count !== $record->required_tasks && DB::table('entries')->where('competition_id', $competition)->whereNotNull('published_at')->exists(), 409, __('请先撤回已发布的成绩。'));
            if ($count < $record->required_tasks) {
                $hasExtraTasks = DB::table('review_tasks')
                    ->join('entries', 'entries.id', '=', 'review_tasks.entry_id')
                    ->where('entries.competition_id', $competition)
                    ->where('review_tasks.number', '>', $count)->exists();
                abort_if($hasExtraTasks, 409, __('Existing tasks exceed the requested count.'));
            }

            DB::table('competitions')->where('id', $competition)->update([
                'required_tasks' => $count,
                'updated_at' => now(),
            ]);
        }, 3);

        return response()->json(['required_tasks' => $count]);
    }

    public function createEntry(Request $request, int $competition, ?int $participation = null): JsonResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'code' => 'required|string|alpha_dash:ascii|max:40',
        ]);
        $entry = (string) Str::uuid();

        DB::transaction(function () use ($competition, $data, $entry, $participation): void {
            $this->locked('competitions', $competition);
            $this->assertNewCode($competition, $data['code']);
            DB::table('entries')->insert([
                'id' => $entry,
                'competition_id' => $competition,
                'title' => $data['title'],
                'participation_id' => $participation,
                'current_code' => $data['code'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->recordCode($entry, $competition, $data['code']);
        }, 3);

        return response()->json(['id' => $entry], 201);
    }

    public function changeCode(Request $request, string $entry): JsonResponse
    {
        $code = $request->validate(['code' => 'required|string|alpha_dash:ascii|max:40'])['code'];
        $competition = $this->find('entries', $entry)->competition_id;

        DB::transaction(function () use ($competition, $entry, $code): void {
            $this->locked('competitions', $competition);
            $record = $this->locked('entries', $entry);
            if ($record->current_code === $code) {
                return;
            }
            $this->assertNewCode($competition, $code);
            $this->recordCode($entry, $competition, $code);
            DB::table('entries')->where('id', $entry)->update(['current_code' => $code, 'updated_at' => now()]);
        }, 3);

        return response()->json(['code' => $code]);
    }

    public function uploadMaterial(Request $request, string $entry): JsonResponse
    {
        $file = $request->validate(['material' => Submissions::fileRule()])['material'];

        return response()->json(Submissions::upload($entry, $file), 201);
    }

    public function generateTasks(Request $request, int $competition): JsonResponse
    {
        $preview = $request->validate(['preview' => 'sometimes|boolean'])['preview'] ?? false;

        $counts = DB::transaction(function () use ($competition, $preview): array {
            $record = $this->locked('competitions', $competition);
            $counts = ['eligible_entries' => 0, 'blocked_entries' => [], 'required' => 0, 'existing' => 0, 'to_generate' => 0, 'generated' => 0];

            foreach (DB::table('entries')->where('competition_id', $competition)->orderBy('id')->lockForUpdate()->cursor() as $entry) {
                $material = DB::table('materials')->where('entry_id', $entry->id)->latest('id')->first();
                if (! $material || $material->state !== 'approved' || ! Storage::disk('local')->exists($material->path)) {
                    $counts['blocked_entries'][] = $entry->current_code;

                    continue;
                }
                $counts['eligible_entries']++;
                $counts['required'] += $record->required_tasks;
                $existing = DB::table('review_tasks')->where('entry_id', $entry->id)->pluck('number')->all();
                $missing = array_diff(range(1, $record->required_tasks), $existing);
                $counts['existing'] += count($existing);
                $counts['to_generate'] += count($missing);
                if (! $preview) {
                    foreach ($missing as $number) {
                        $this->insert('review_tasks', ['entry_id' => $entry->id, 'number' => $number]);
                        $counts['generated']++;
                    }
                }
            }

            return $counts;
        }, 3);

        return response()->json($counts);
    }

    public function assign(Request $request, int $task): JsonResponse
    {
        $data = $request->validate([
            'reviewer_id' => 'required|integer',
            'material_id' => 'required|integer',
            'batch' => 'required|string|max:40',
            'replaces_assignment_id' => 'required_with:replacement_reason|integer|min:1',
            'replacement_reason' => 'required_with:replaces_assignment_id|string|max:255',
        ]);
        $slot = $this->find('review_tasks', $task);

        $id = DB::transaction(function () use ($task, $slot, $data): int {
            $entry = $this->locked('entries', $slot->entry_id);
            $slot = $this->locked('review_tasks', $task);
            $competition = $this->find('competitions', $entry->competition_id);
            abort_unless(DB::table('role_grants')->whereIn('user_id', User::query()->whereKey($data['reviewer_id'])->whereNull('disabled_at')->select('id'))->where('role', 'SCORE')->where('participation_id', $slot->participation_id)->whereNull('revoked_at')->exists(), 422, __('Choose a reviewer.'));

            Submissions::assertUnpublished($entry);
            Submissions::assertIndependent($entry, (int) $data['reviewer_id'], $slot->participation_id);
            $versions = DB::table('materials')->where('entry_id', $entry->id);
            if ($entry->contestant_id) {
                abort_unless((clone $versions)->latest('id')->value('id') === (int) $data['material_id'], 422, __('The selected material is unavailable.'));
            }
            $material = $versions->where('state', 'approved')->find($data['material_id']);
            abort_unless($material && Storage::disk('local')->exists($material->path), 422, __('The selected material is unavailable.'));
            $current = DB::table('assignments')->where('review_task_id', $task)->whereNull('revoked_at')->first();
            $expected = $data['replaces_assignment_id'] ?? null;
            abort_if(
                ($current && (int) $expected !== (int) $current->id) || (! $current && $expected !== null),
                409,
                __('The current assignment changed. Reload the task before reassigning.')
            );

            $alreadyAssigned = DB::table('assignments')
                ->join('review_tasks', 'review_tasks.id', '=', 'assignments.review_task_id')
                ->where('review_tasks.entry_id', $entry->id)
                ->where('review_tasks.id', '!=', $task)
                ->where('assignments.user_id', $data['reviewer_id'])
                ->whereNull('assignments.revoked_at')->exists();
            abort_if($alreadyAssigned, 409, __('This reviewer already has another task for this entry.'));

            if ($current) {
                DB::table('assignments')->where('id', $current->id)->update([
                    'revoked_at' => now(),
                    'updated_at' => now(),
                    'replacement_reason' => $data['replacement_reason'],
                ]);
            }

            return $this->insert('assignments', [
                'review_task_id' => $task,
                'user_id' => $data['reviewer_id'],
                'material_id' => $material->id,
                'entry_code' => $entry->current_code,
                'batch' => $data['batch'],
                'rubric' => $competition->rubric,
            ]);
        }, 3);

        return response()->json(['id' => $id], 201);
    }

    public function assignments(Request $request): JsonResponse
    {
        $assignments = Delegation::assignments($request->user())
            ->leftJoin('scores', 'scores.assignment_id', '=', 'assignments.id')
            ->where('assignments.user_id', $request->user()->id)
            ->whereNull('assignments.revoked_at')
            ->orderBy('assignments.id')
            ->get(['assignments.id', 'assignments.rubric', 'assignments.draft', 'scores.total', 'scores.comment'])
            ->map(fn ($row) => [
                'id' => $row->id,
                'rubric' => json_decode($row->rubric, true, flags: JSON_THROW_ON_ERROR),
                'submitted' => $row->total !== null,
                'draft' => $row->draft ? json_decode($row->draft, true, flags: JSON_THROW_ON_ERROR) : null,
                'comment' => $row->comment,
                'total' => $row->total,
            ]);

        return response()->json($assignments);
    }

    public function download(Request $request, int $assignment): StreamedResponse
    {
        $record = $this->ownedAssignment($assignment, $request->user()->id);
        $material = $this->find('materials', $record->material_id);
        abort_unless(Storage::disk('local')->exists($material->path), 404);

        return Storage::disk('local')->download($material->path, 'material.'.pathinfo($material->path, PATHINFO_EXTENSION), [
            'Content-Type' => $material->mime,
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function score(Request $request, int $assignment): JsonResponse
    {
        $record = $this->ownedAssignment($assignment, $request->user()->id);
        $slot = $this->find('review_tasks', $record->review_task_id);

        return DB::transaction(function () use ($slot, $assignment, $request): JsonResponse {
            $this->locked('entries', $slot->entry_id);
            $record = $this->ownedAssignment($assignment, $request->user()->id);
            $rubric = json_decode($record->rubric, true, flags: JSON_THROW_ON_ERROR);
            $keys = array_column($rubric, 'key');
            $draft = $request->boolean('draft');
            $rules = [
                'draft' => 'sometimes|boolean',
                'comment' => 'nullable|string|max:2000',
                'dimensions' => ($draft ? 'sometimes' : 'required').'|array:'.implode(',', $keys),
            ];
            foreach ($rubric as $dimension) {
                $rules['dimensions.'.$dimension['key']] = ($draft ? 'nullable' : 'required').'|integer|min:0|max:'.$dimension['max'];
            }
            $data = $request->validate($rules);
            $comment = $data['comment'] ?? null;
            $dimensions = array_map('intval', array_filter($data['dimensions'] ?? [], fn ($value) => $value !== null));
            ksort($dimensions);
            $total = array_sum($dimensions);
            $existing = DB::table('scores')->where('assignment_id', $assignment)->first();
            if ($existing) {
                abort_unless(! $draft && $comment === $existing->comment && json_decode($existing->dimensions, true, flags: JSON_THROW_ON_ERROR) == $dimensions, 409, __('This assignment already has a submitted score.'));

                return response()->json(['id' => $existing->id, 'total' => $existing->total]);
            }

            DB::table('assignments')->where('id', $assignment)->update([
                'draft' => $draft ? json_encode(compact('dimensions', 'comment'), JSON_THROW_ON_ERROR) : null, 'updated_at' => now(),
            ]);
            if ($draft) {
                return response()->json(['saved' => true]);
            }
            $id = $this->insert('scores', [
                'comment' => $comment,
                'assignment_id' => $assignment,
                'dimensions' => json_encode($dimensions, JSON_THROW_ON_ERROR),
                'total' => $total,
            ]);

            return response()->json(['id' => $id, 'total' => $total], 201);
        }, 3);
    }

    public function status(string $entry): JsonResponse
    {
        $record = $this->find('entries', $entry);
        $required = $this->find('competitions', $record->competition_id)->required_tasks;
        $tasks = DB::table('review_tasks')
            ->leftJoin('assignments', function ($join): void {
                $join->on('assignments.review_task_id', '=', 'review_tasks.id')->whereNull('assignments.revoked_at');
            })
            ->leftJoin('scores', 'scores.assignment_id', '=', 'assignments.id')
            ->where('review_tasks.entry_id', $entry)
            ->orderBy('review_tasks.number')
            ->get(['review_tasks.id', 'review_tasks.number', 'assignments.id as assignment_id', 'scores.total']);
        $history = DB::table('assignments')
            ->join('review_tasks', 'review_tasks.id', '=', 'assignments.review_task_id')
            ->leftJoin('scores', 'scores.assignment_id', '=', 'assignments.id')
            ->where('review_tasks.entry_id', $entry)
            ->orderBy('assignments.id')
            ->get([
                'assignments.id', 'assignments.user_id', 'assignments.material_id', 'assignments.rubric',
                'assignments.entry_code', 'assignments.batch', 'assignments.revoked_at', 'assignments.created_at',
                'assignments.replacement_reason', 'review_tasks.number', 'scores.total', 'scores.dimensions',
            ])->map(function ($assignment) {
                $assignment->rubric = json_decode($assignment->rubric, true, flags: JSON_THROW_ON_ERROR);
                if ($assignment->dimensions !== null) {
                    $assignment->dimensions = json_decode($assignment->dimensions, true, flags: JSON_THROW_ON_ERROR);
                }

                return $assignment;
            });
        $completed = $tasks->filter(fn ($task) => $task->total !== null)->count();

        return response()->json([
            'code' => $record->current_code,
            'required' => $required,
            'completed' => $completed,
            'complete' => $completed === $required,
            'average' => $completed === $required ? $tasks->avg('total') : null,
            'tasks' => $tasks,
            'assignment_history' => $history,
        ]);
    }

    private function ownedAssignment(int $assignment, int $reviewer): object
    {
        $record = Delegation::assignments(User::findOrFail($reviewer))->where('assignments.id', $assignment)->first(['assignments.*']);
        abort_unless($record, 404);
        $task = $this->find('review_tasks', $record->review_task_id);
        Submissions::assertIndependent($this->find('entries', $task->entry_id), $reviewer, $task->participation_id);

        return $record;
    }

    private function assertNewCode(int $competition, string $code): void
    {
        if (DB::table('entry_codes')->where('competition_id', $competition)->where('code', $code)->exists()) {
            throw ValidationException::withMessages(['code' => __('This code is already reserved in the competition.')]);
        }
    }

    private function recordCode(string $entry, int $competition, string $code): void
    {
        $this->insert('entry_codes', ['entry_id' => $entry, 'competition_id' => $competition, 'code' => $code]);
    }

    private function insert(string $table, array $data): int
    {
        $timestamp = now();

        return DB::table($table)->insertGetId($data + ['created_at' => $timestamp, 'updated_at' => $timestamp]);
    }

    private function find(string $table, int|string $id): object
    {
        return DB::table($table)->where('id', $id)->first() ?? abort(404);
    }

    private function locked(string $table, int|string $id): object
    {
        return DB::table($table)->where('id', $id)->lockForUpdate()->first() ?? abort(404);
    }
}
