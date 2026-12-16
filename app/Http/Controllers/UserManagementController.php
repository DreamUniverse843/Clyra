<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountPasswords;
use App\Services\Delegation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate(['q' => 'nullable|string|max:100', 'view' => 'nullable|in:table,cards']);
        $search = trim($data['q'] ?? '');
        $mode = $data['view'] ?? null;
        $uid = filter_var($search, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $users = User::query()->when($search !== '', fn ($query) => $query->where(fn ($match) => $match
            ->whereLike('name', '%'.$search.'%')->orWhereLike('email', '%'.$search.'%')
            ->when($uid !== false, fn ($match) => $match->orWhere('id', $uid))))
            ->latest('id')->paginate(10)->withQueryString();
        $roles = DB::table('role_grants')->whereIn('user_id', $users->pluck('id'))->whereNull('revoked_at')
            ->get(['user_id', 'role'])->groupBy('user_id');

        return view('clyra.users.index', compact('users', 'search', 'roles', 'mode'));
    }

    public function create()
    {
        return view('clyra.users.create', ['scopes' => Delegation::scopes()->get()]);
    }

    public function batch()
    {
        return view('clyra.users.batch', ['scopes' => Delegation::scopes()->get()]);
    }

    public function show(User $user)
    {
        $scopes = Delegation::scopes(true)->get()->keyBy('id');
        $grants = DB::table('role_grants')->where('user_id', $user->id)->latest('id')->get();

        return view('clyra.users.show', compact('user', 'scopes', 'grants'));
    }

    public function update(Request $request, User $user)
    {
        $user->update($request->validate([
            'name' => 'required_without:email|filled|string|max:100',
            'email' => ['required_without:name', 'filled', 'email', 'max:254', Rule::unique('users')->ignore($user)],
        ]));

        return back()->with('message', __('账户资料已保存。'));
    }

    public function status(Request $request, User $user)
    {
        $disabled = (bool) $request->validate(['disabled' => 'required|boolean'])['disabled'];
        abort_if($disabled && $request->user()->is($user), 409, __('无法停用当前登录账户。'));
        DB::transaction(function () use ($request, $user, $disabled) {
            DB::table('installation')->lockForUpdate()->find(1);
            abort_unless(Delegation::has($request->user(), 'ALL'), 403);
            $attributes = ['disabled_at' => $disabled ? now() : null];
            if ($disabled) {
                $attributes['remember_token'] = Str::random(60);
            }
            $user->forceFill($attributes)->save();
        }, 3);

        return back()->with('message', $disabled ? __('账户已停用。') : __('账户已启用。'));
    }

    public function reset(Request $request, User $user)
    {
        $password = DB::transaction(function () use ($request, $user) {
            DB::table('installation')->lockForUpdate()->find(1);
            $password = AccountPasswords::reset($request->user(), $user, 16);
            DB::table('activity_log')->insert(['actor_id' => $request->user()->id, 'action' => '重置网页密码 · 账户 #'.$user->id, 'created_at' => now()]);

            return $password;
        }, 3);

        if ($request->user()->is($user)) {
            Auth::login($user->refresh());
        }

        return response()->view('clyra.generated-password', ['email' => $user->email, 'password' => $password, 'reset' => true, 'returnUrl' => route('system.users.show', $user)])
            ->header('Cache-Control', 'private, no-store');
    }
}
