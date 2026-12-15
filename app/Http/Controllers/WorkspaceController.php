<?php

namespace App\Http\Controllers;

use App\Services\AccountPasswords;
use App\Services\Delegation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkspaceController extends Controller
{
    public function home(Request $r)
    {
        $all = Delegation::has($r->user(), 'ALL');
        $grants = Delegation::grants($r->user())->get();
        $scopes = Delegation::scopes()->when(! $all, fn ($q) => $q->whereIn('p.id', $grants->whereIn('role', ['SCHOOL_ADMIN', 'SCORE_ADMIN'])->pluck('participation_id')))->get();

        $overview = $all ? [
            '用户总数' => DB::table('users')->count(),
            '竞赛总数' => DB::table('competitions')->count(),
            '待补材料' => DB::table('entries')->whereNotExists(fn ($q) => $q->selectRaw('1')->from('materials')->whereColumn('entry_id', 'entries.id'))->count(),
            '待分派子任务' => DB::table('review_tasks')->whereNotExists(fn ($q) => $q->selectRaw('1')->from('assignments')->whereColumn('review_task_id', 'review_tasks.id')->whereNull('revoked_at'))->count(),
            '已完成评分' => DB::table('scores')->join('assignments', 'assignments.id', '=', 'scores.assignment_id')->whereNull('revoked_at')->count(),
        ] : [];

        $recentCompetitions = $all ? DB::table('competitions')->latest('id')->limit(6)->get() : collect();

        return view('clyra.workspaces', compact('all', 'grants', 'scopes', 'overview', 'recentCompetitions'));
    }

    public function system(Request $r)
    {
        abort_unless(Delegation::has($r->user(), 'ALL'), 403);

        if ($r->query('section') === 'grants') {
            return redirect()->route('system.users');
        }

        return view('clyra.system', [
            'units' => DB::table('units')->orderBy('name')->get(), 'competitions' => DB::table('competitions')->latest('id')->get(),
            'scopes' => Delegation::scopes()->get(),
            'entries' => DB::table('entries')->whereNull('participation_id')->when($r->integer('competition'), fn ($q, $id) => $q->where('competition_id', $id))->orderBy('competition_id')->get(),
            'tasks' => DB::table('review_tasks as t')->join('entries as e', 'e.id', '=', 't.entry_id')->whereNull('t.participation_id')->when($r->integer('competition'), fn ($q, $id) => $q->where('e.competition_id', $id))
                ->select('t.id', 't.number', 'e.current_code', 'e.competition_id')->get(),
            'activity' => DB::table('activity_log as l')->leftJoin('users as u', 'u.id', '=', 'l.actor_id')->orderByDesc('l.id')->paginate(30, ['l.*', 'u.email'], 'log_page')->withQueryString(),
            'settings' => DB::table('installation')->find(1),
        ]);
    }

    public function results(Request $r)
    {
        $entries = DB::table('entries as e')->join('competitions as c', 'c.id', '=', 'e.competition_id')
            ->leftJoin('review_tasks as t', 't.entry_id', '=', 'e.id')
            ->leftJoin('assignments as a', fn ($j) => $j->on('a.review_task_id', '=', 't.id')->whereNull('a.revoked_at'))
            ->leftJoin('scores as s', 's.assignment_id', '=', 'a.id')
            ->when($r->integer('competition'), fn ($q, $id) => $q->where('e.competition_id', $id))
            ->groupBy('e.id', 'e.current_code', 'c.name', 'c.required_tasks')->orderBy('c.name')->orderBy('e.current_code')
            ->paginate(40, ['e.id', 'e.current_code', 'c.name', 'c.required_tasks', DB::raw('count(s.id) as completed'), DB::raw('avg(s.total) as average')])->withQueryString();

        return view('clyra.results', compact('entries'));
    }

    public function correct(Request $r, int $assignment)
    {
        DB::transaction(function () use ($r, $assignment) {
            $a = DB::table('assignments')->whereNull('revoked_at')->lockForUpdate()->find($assignment) ?? abort(404);
            $score = DB::table('scores')->where('assignment_id', $assignment)->lockForUpdate()->first() ?? abort(404);
            $rules = ['reason' => 'required|string|max:255', 'previous' => 'required|string'];
            $rubric = json_decode($a->rubric, true, flags: JSON_THROW_ON_ERROR);
            $rules['dimensions'] = 'required|array:'.implode(',', array_column($rubric, 'key'));
            foreach ($rubric as $dimension) {
                $rules['dimensions.'.$dimension['key']] = 'required|integer|min:0|max:'.$dimension['max'];
            }
            $data = $r->validate($rules);
            abort_unless(hash_equals(hash('sha256', $score->dimensions), $data['previous']), 409, '成绩已变更，请刷新后重试。');
            $dimensions = array_map('intval', $data['dimensions']);
            $json = json_encode($dimensions, JSON_THROW_ON_ERROR);
            DB::table('score_revisions')->insert(['score_id' => $score->id, 'actor_id' => $r->user()->id, 'previous_dimensions' => $score->dimensions, 'dimensions' => $json, 'reason' => $data['reason'], 'created_at' => now()]);
            DB::table('scores')->where('id', $score->id)->update(['dimensions' => $json, 'total' => array_sum($dimensions), 'updated_at' => now()]);
        }, 3);

        return back()->with('message', '成绩已更正，原始分项已保存。');
    }

    public function settings(Request $r)
    {
        DB::table('installation')->where('id', 1)->update($r->validate(['name' => 'required|string|max:100', 'timezone' => 'required|timezone']));

        return back()->with('message', '系统设置已保存。');
    }

    public function unit(Request $r)
    {
        DB::table('units')->insert($r->validate(['name' => 'required|string|max:150|unique:units']));

        return back()->with('message', '单位已创建。');
    }

    public function participation(Request $r)
    {
        $data = $r->validate(['unit_id' => 'required|exists:units,id', 'competition_id' => 'required|exists:competitions,id', 'kind' => ['required', Rule::in(['school', 'score'])]]);
        DB::table('participations')->insertOrIgnore($data);

        return back()->with('message', '单位已加入赛事。');
    }

    public function allocate(Request $r)
    {
        $data = $r->validate(['participation_id' => 'required|integer', 'entry' => 'nullable|uuid|required_without:task', 'task' => 'nullable|integer|required_without:entry']);
        $scope = DB::table('participations')->find($data['participation_id']) ?? abort(404);
        DB::transaction(function () use ($scope, $data) {
            if ($scope->kind === 'school') {
                $count = DB::table('entries')->where('id', $data['entry'] ?? null)->where('competition_id', $scope->competition_id)->whereNull('participation_id')->update(['participation_id' => $scope->id]);
            } else {
                $task = DB::table('review_tasks')->whereNull('participation_id')->lockForUpdate()->find($data['task'] ?? null) ?? abort(409);
                abort_unless(DB::table('entries')->where('id', $task->entry_id)->where('competition_id', $scope->competition_id)->exists(), 422);
                $current = DB::table('assignments')->where('review_task_id', $task->id)->whereNull('revoked_at')->first();
                if ($current) {
                    abort_unless(DB::table('role_grants')->where('user_id', $current->user_id)->where('role', 'SCORE')->where('participation_id', $scope->id)->whereNull('revoked_at')->exists(), 422, '请先为当前评审员授予该单位的评审权限。');
                }
                $count = DB::table('review_tasks')->where('id', $task->id)->update(['participation_id' => $scope->id]);
            }
            abort_unless($count, 409);
        }, 3);

        return back()->with('message', '归属已确认。');
    }

    public function grant(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'new_user' => 'sometimes|boolean', 'role' => ['required', Rule::in(array_keys(Delegation::LABELS))], 'participation_id' => 'nullable|integer', 'name' => 'nullable|string|max:100', 'password' => 'nullable|string|min:12|max:72']);
        [$user,$password] = AccountPasswords::provision($r->user(), $data);
        if ($password !== null && empty($data['password'])) {
            $result = ['email' => $user->email, 'password' => $password];
            if (! $r->expectsJson() && Delegation::has($r->user(), 'ALL')) {
                $result['returnUrl'] = route('system.users.show', $user);
            }

            return ($r->expectsJson() ? response()->json(['saved' => true] + $result) : response()->view('clyra.generated-password', $result))
                ->header('Cache-Control', 'no-store, private');
        }

        if ($r->expectsJson()) {
            return response()->json(['saved' => true]);
        }

        return (Delegation::has($r->user(), 'ALL') ? redirect()->route('system.users.show', $user) : back())
            ->with('message', '授权已保存。');
    }

    public function revoke(Request $r, int $grant)
    {
        Delegation::revoke($r->user(), $grant);

        return $r->expectsJson() ? response()->noContent() : back()->with('message', '授权已撤销。');
    }

    public function scope(Request $r, int $scope)
    {
        Delegation::scope($r->user(), $scope, ['SCHOOL_ADMIN', 'SCORE_ADMIN']);
        $record = Delegation::scopes()->where('p.id', $scope)->first();
        $entries = DB::table('entries')->where('participation_id', $scope)->select('id', 'current_code', 'title')->selectSub(DB::table('materials')->whereColumn('entry_id', 'entries.id')->selectRaw('count(*)'), 'files')->get();
        $tasks = DB::table('review_tasks as t')->join('entries as e', 'e.id', '=', 't.entry_id')->leftJoin('assignments as a', fn ($j) => $j->on('a.review_task_id', '=', 't.id')->whereNull('a.revoked_at'))
            ->leftJoin('scores as s', 's.assignment_id', '=', 'a.id')->where('t.participation_id', $scope)
            ->select('t.id', 't.number', 'e.current_code', 'a.id as assignment', 's.total')
            ->selectSub(DB::table('materials')->whereColumn('entry_id', 'e.id')->latest('id')->limit(1)->select('id'), 'material')->get();
        $reviewers = DB::table('role_grants as g')->join('users as u', 'u.id', '=', 'g.user_id')->where('g.participation_id', $scope)->where('g.role', 'SCORE')->whereNull('g.revoked_at')
            ->get(['g.id', 'g.parent_id', 'u.id as user_id', 'u.name', 'u.email', 'u.disabled_at']);

        $submissions = DB::table('materials as m')->join('entries as e', 'e.id', '=', 'm.entry_id')->where('e.participation_id', $scope)
            ->orderByDesc('m.id')->get(['m.id', 'e.current_code', 'm.created_at']);
        $page = compact('record', 'entries', 'tasks', 'reviewers', 'submissions');

        return $r->expectsJson() ? response()->json($page) : view('clyra.scope', $page);
    }

    public function submit(Request $r, int $scope, ReviewController $reviews)
    {
        $p = Delegation::scope($r->user(), $scope, ['SCHOOL_ADMIN']);
        abort_unless($p->kind === 'school', 403);
        $result = $reviews->createEntry($r, $p->competition_id, $scope);

        return $r->expectsJson() ? $result : back()->with('message', '作品已登记。');
    }

    public function material(Request $r, int $scope, string $entry, ReviewController $reviews)
    {
        $p = Delegation::scope($r->user(), $scope, ['SCHOOL_ADMIN']);
        abort_unless($p->kind === 'school' && DB::table('entries')->where('id', $entry)->where('participation_id', $scope)->exists(), 404);
        $result = $reviews->uploadMaterial($r, $entry);

        return $r->expectsJson() ? $result : back()->with('message', '材料已提交。');
    }

    public function assign(Request $r, int $scope, int $task, ReviewController $reviews)
    {
        $p = Delegation::scope($r->user(), $scope, ['SCORE_ADMIN']);
        abort_unless($p->kind === 'score' && DB::table('review_tasks')->where('id', $task)->where('participation_id', $scope)->exists(), 404);
        $result = $reviews->assign($r, $task);

        return $r->expectsJson() ? $result : back()->with('message', '任务已发放。');
    }
}
