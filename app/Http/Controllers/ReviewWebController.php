<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Delegation;
use App\Services\Registration;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ReviewWebController extends Controller
{
    public function __construct(private readonly ReviewController $reviews) {}

    public function loginForm(Request $request): RedirectResponse|View
    {
        if ($request->user()?->disabled_at) {
            return $this->logout($request);
        }

        return $request->user() ? redirect()->route('dashboard') : view('clyra.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials + ['disabled_at' => null])) {
            throw ValidationException::withMessages(['email' => __('邮箱或密码有误。')]);
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->put('locale', app()->getLocale());
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function home(Request $request): RedirectResponse
    {
        return redirect()->route('workspaces');
    }

    public function competitions(): View
    {
        $competitions = DB::table('competitions')->select('competitions.*')
            ->selectSub(DB::table('entries')->whereColumn('competition_id', 'competitions.id')->selectRaw('count(*)'), 'entry_count')
            ->selectSub(DB::table('participations')->whereColumn('competition_id', 'competitions.id')->where('kind', 'school')->selectRaw('count(*)'), 'school_count')
            ->selectSub(DB::table('participations')->whereColumn('competition_id', 'competitions.id')->where('kind', 'score')->selectRaw('count(*)'), 'review_unit_count')
            ->selectSub(DB::table('entries')->join('review_tasks', 'review_tasks.entry_id', '=', 'entries.id')
                ->join('assignments', 'assignments.review_task_id', '=', 'review_tasks.id')->join('scores', 'scores.assignment_id', '=', 'assignments.id')
                ->whereColumn('entries.competition_id', 'competitions.id')->whereNull('assignments.revoked_at')->selectRaw('count(*)'), 'scored_count')
            ->orderByDesc('id')->paginate(20);

        return view('clyra.competitions', compact('competitions'));
    }

    public function competitionForm(?int $competition = null): View
    {
        $record = $competition === null ? null : (DB::table('competitions')->find($competition) ?? abort(404));

        return view('clyra.competition-form', ['competition' => $record]);
    }

    public function updateCompetition(Request $request, int $competition): RedirectResponse
    {
        $this->reviews->updateCompetition($request, $competition);

        return redirect()->route('manage.competition', $competition)->with('message', __('竞赛信息已保存。'));
    }

    public function competition(int $competition): View
    {
        $record = DB::table('competitions')->find($competition) ?? abort(404);
        $entries = DB::table('entries')->where('competition_id', $competition)
            ->select('entries.*')->selectSub(
                DB::table('review_tasks')
                    ->join('assignments', 'assignments.review_task_id', '=', 'review_tasks.id')
                    ->join('scores', 'scores.assignment_id', '=', 'assignments.id')
                    ->whereColumn('review_tasks.entry_id', 'entries.id')
                    ->whereNull('assignments.revoked_at')
                    ->selectRaw('count(*)'),
                'completed'
            )
            ->orderBy('current_code')->paginate(25);
        $rubric = json_decode($record->rubric, true, flags: JSON_THROW_ON_ERROR);

        $units = Delegation::scopes()->where('p.competition_id', $competition)->get();

        return view('clyra.competition', ['competition' => $record, 'registration' => Registration::details($record), 'entries' => $entries, 'rubric' => $rubric, 'units' => $units]);
    }

    public function entry(string $entry): View
    {
        $record = DB::table('entries')->find($entry) ?? abort(404);
        $status = $this->reviews->status($entry)->getData(true);
        $materials = DB::table('materials')->where('entry_id', $entry)->latest('id')->get();
        $reviewers = User::query()->whereNull('disabled_at')->whereIn('id', DB::table('role_grants')->select('user_id')->where('role', 'SCORE')->whereNull('revoked_at'))->orderBy('name')->get(['id', 'name', 'email']);

        $scores = DB::table('scores as s')->join('assignments as a', 'a.id', '=', 's.assignment_id')->join('review_tasks as t', 't.id', '=', 'a.review_task_id')
            ->where('t.entry_id', $entry)->whereNull('a.revoked_at')->get(['s.*', 'a.rubric']);
        $revisions = DB::table('score_revisions as r')->join('users as u', 'u.id', '=', 'r.actor_id')
            ->whereIn('r.score_id', DB::table('scores as s')->join('assignments as a', 'a.id', '=', 's.assignment_id')->join('review_tasks as t', 't.id', '=', 'a.review_task_id')->where('t.entry_id', $entry)->select('s.id'))
            ->orderBy('r.id')->get(['r.*', 'u.name']);

        return view('clyra.entry', ['entry' => $record, ...compact('status', 'materials', 'reviewers', 'scores', 'revisions')]);
    }

    public function createCompetition(Request $request): RedirectResponse
    {
        $id = $this->reviews->createCompetition($request)->getData(true)['id'];

        return redirect()->route('manage.competition', $id)->with('message', __('比赛已创建。'));
    }

    public function createEntry(Request $request, int $competition): RedirectResponse
    {
        $id = $this->reviews->createEntry($request, $competition)->getData(true)['id'];

        return redirect()->route('manage.entry', $id)->with('message', __('作品已登记。'));
    }

    public function setTaskCount(Request $request, int $competition): RedirectResponse
    {
        return $this->apply(
            fn () => $this->reviews->setTaskCount($request, $competition),
            __('应评分任务数已更新。')
        );
    }

    public function generateTasks(Request $request, int $competition): RedirectResponse
    {
        $preview = $this->reviews->generateTasks($request, $competition)->getData(true);

        return back()->with('task_summary', $preview)->with('preview_only', $request->boolean('preview'));
    }

    public function changeCode(Request $request, string $entry): RedirectResponse
    {
        return $this->apply(fn () => $this->reviews->changeCode($request, $entry), __('作品编号已更新。'));
    }

    public function uploadMaterial(Request $request, string $entry): RedirectResponse
    {
        return $this->apply(fn () => $this->reviews->uploadMaterial($request, $entry), __('评审文件版本已上传。'));
    }

    public function assign(Request $request, string $entry, int $task): RedirectResponse
    {
        abort_unless(DB::table('review_tasks')->where('entry_id', $entry)->where('id', $task)->exists(), 404);

        return $this->apply(fn () => $this->reviews->assign($request, $task), __('评审任务已发放。'));
    }

    public function assignments(Request $request): View
    {
        $assignments = $this->reviews->assignments($request)->getData(true);

        return view('clyra.assignments', compact('assignments'));
    }

    public function assignment(Request $request, int $assignment): View
    {
        $record = collect($this->reviews->assignments($request)->getData(true))->firstWhere('id', $assignment) ?? abort(404);

        return view('clyra.assignment', ['assignment' => $record]);
    }

    public function download(Request $request, int $assignment): StreamedResponse
    {
        return $this->reviews->download($request, $assignment);
    }

    public function score(Request $request, int $assignment): RedirectResponse
    {
        return $this->apply(fn () => $this->reviews->score($request, $assignment), $request->boolean('draft') ? __('草稿已保存。') : __('评分已提交。'));
    }

    private function apply(callable $action, string $message): RedirectResponse
    {
        try {
            $action();
        } catch (HttpExceptionInterface $exception) {
            if (! in_array($exception->getStatusCode(), [409, 422], true)) {
                throw $exception;
            }

            return back()->withInput()->withErrors($exception->getMessage());
        }

        return back()->with('message', $message);
    }
}
