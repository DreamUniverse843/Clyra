<?php

namespace App\Http\Controllers;

use App\Services\Delegation;
use App\Services\Registration;
use App\Services\Submissions;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SubmissionController extends Controller
{
    public function index(Request $request): View|JsonResponse
    {
        $scopes = Submissions::myScopes($request->user())->get();
        abort_if($scopes->isEmpty() && ($request->is('api/*') || ! Registration::canJoin($request->user())), 403);
        if ($request->filled('scope') && ! $request->is('api/*')) {
            $scopes = $scopes->where('id', $request->integer('scope'))->values();
            abort_if($scopes->isEmpty(), 404);
        }
        $entries = Submissions::listQuery()->where('e.contestant_id', $request->user()->id)
            ->whereIn('e.participation_id', $scopes->pluck('id'))->get();
        foreach ($entries as $entry) {
            $entry->status = Submissions::status($entry);
        }

        $data = compact('scopes', 'entries');

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json($data) : view('clyra.submissions', $data);
    }

    public function submit(Request $request, ?string $entry = null): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'participation_id' => 'required|integer',
            'title' => 'required|string|max:255',
            'material' => Submissions::fileRule(),
        ]);
        $result = Submissions::submit($request->user(), (int) $data['participation_id'], $data['title'], $data['material'], $entry);

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json($result, 201)
            : to_route('submissions')->with('message', __('作品已提交，等待审核。'));
    }

    public function download(Request $request, int $scope, string $entry, int $material): StreamedResponse
    {
        $record = DB::table('entries')->where('participation_id', $scope)->find($entry) ?? abort(404);
        $owner = $record->contestant_id === $request->user()->id
            && Submissions::myScopes($request->user())->where('p.id', $scope)->exists();
        if (! $owner) {
            Delegation::scope($request->user(), $scope, ['SCHOOL_ADMIN']);
        }
        $file = DB::table('materials')->where('entry_id', $entry)->find($material) ?? abort(404);
        abort_unless(Storage::disk('local')->exists($file->path), 404);

        return Storage::disk('local')->download($file->path, 'material.'.pathinfo($file->path, PATHINFO_EXTENSION),
            ['Content-Type' => $file->mime, 'Cache-Control' => 'private, no-store']);
    }

    public function check(Request $request, int $scope, string $entry, int $material): RedirectResponse|JsonResponse
    {
        $participation = Delegation::scope($request->user(), $scope, ['SCHOOL_ADMIN']);
        abort_unless(in_array($participation->kind, ['school', 'individual'], true), 403);
        $data = $request->validate([
            'state' => 'required|in:approved,returned',
            'reason' => 'required_if:state,returned|nullable|string|max:255',
        ]);
        DB::transaction(function () use ($request, $scope, $entry, $material, $data) {
            $record = DB::table('entries')->where('participation_id', $scope)->whereNotNull('contestant_id')
                ->lockForUpdate()->find($entry) ?? abort(404);
            abort_if($record->contestant_id === $request->user()->id, 403);
            Submissions::assertBeforeReview($entry);
            $latest = DB::table('materials')->where('entry_id', $entry)->latest('id')->first() ?? abort(404);
            abort_unless($latest->id === $material && $latest->state === 'pending', 409, __('作品版本或状态已变化，请刷新。'));
            DB::table('materials')->where('id', $material)->update([
                'state' => $data['state'], 'reason' => $data['state'] === 'returned' ? $data['reason'] : null,
                'checked_by' => $request->user()->id, 'checked_at' => now(), 'updated_at' => now(),
            ]);
        }, 3);

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json(['state' => $data['state']]) : back()->with('message', __('审核结果已保存。'));
    }

    public function publish(Request $request, string $entry, ReviewController $reviews): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['feedback' => 'nullable|string|max:2000']);
        $withdraw = $request->isMethod('delete');
        DB::transaction(function () use ($entry, $reviews, $data, $withdraw) {
            $competition = DB::table('entries')->where('id', $entry)->value('competition_id') ?? abort(404);
            DB::table('competitions')->lockForUpdate()->find($competition);
            $record = DB::table('entries')->lockForUpdate()->find($entry);
            $values = ['published_at' => null, 'published_average' => null, 'feedback' => null];
            if (! $withdraw) {
                Submissions::assertUnpublished($record);
                $status = $reviews->status($entry)->getData(true);
                abort_unless($status['complete'], 409, __('评齐后才能发布成绩。'));
                $values = ['published_at' => now(), 'published_average' => round($status['average'], 2), 'feedback' => $data['feedback'] ?? null];
            }
            DB::table('entries')->where('id', $entry)->update($values);
        }, 3);

        return ($request->is('api/*') || $request->expectsJson()) ? response()->json(['published' => ! $withdraw])
            : back()->with('message', $withdraw ? __('已撤回发布。') : __('成绩已发布。'));
    }
}
