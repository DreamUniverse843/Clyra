<?php

namespace App\Http\Controllers;

use App\Services\CompetitionSchedule;
use App\Services\Registration;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function issue(Request $request, int $competition, ?int $school = null): RedirectResponse
    {
        $remove = $request->isMethod('delete');
        Registration::issue($request->user(), $competition, $school, $remove);

        return back()->with('message', $remove ? __('报名口令已停用。') : __('已生成新口令，原口令随即失效。'));
    }

    public function preview(Request $request): JsonResponse
    {
        $request->session()->forget('registration');
        $data = $request->validate(['code' => ['required', 'string', 'regex:/^[0-9]{8}$/D']], [
            'code.regex' => __('请输入 8 位数字报名口令。'),
        ]);
        $event = Registration::preview($request->user(), $data['code']);
        $token = Str::random(48);
        $request->session()->put('registration', [
            'user' => $request->user()->id, 'event' => (array) $event, 'token' => $token, 'expires' => now()->addMinutes(5)->timestamp,
        ]);

        return response()->json([
            'token' => $token, 'name' => $event->name, 'edition' => $event->edition,
            'type' => $event->kind === 'school' ? __('集体报名') : __('个人报名'), 'unit' => $event->unit,
            'start' => CompetitionSchedule::display($event->starts_at) ?: __('不限'),
            'end' => CompetitionSchedule::display($event->ends_at) ?: __('不限'),
        ])->header('Cache-Control', 'no-store');
    }

    public function confirm(Request $request): RedirectResponse
    {
        $pending = $request->session()->pull('registration');
        if (! $pending || $pending['user'] !== $request->user()->id || $pending['expires'] <= now()->timestamp
            || ! is_string($request->input('token')) || ! hash_equals($pending['token'], $request->input('token'))) {
            throw ValidationException::withMessages(['code' => __('确认已失效，请重新填写报名口令。')]);
        }
        $name = Registration::confirm($request->user(), $pending['event']);

        return to_route('workspaces')->with('message', __('已成功报名「:name」。', compact('name')));
    }
}
