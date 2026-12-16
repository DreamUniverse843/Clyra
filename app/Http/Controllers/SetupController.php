<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AccountPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetupController extends Controller
{
    private function installation(): object
    {
        $state = DB::table('installation')->find(1);
        abort_if($state->installed_at, 404);

        return $state;
    }

    private function checks(): array
    {
        return ['PHP 8.3+' => PHP_VERSION_ID >= 80300, __('应用密钥') => filled(config('app.key')),
            __('数据库连接与迁移') => DB::table('installation')->exists(),
            __('存储目录') => is_writable(storage_path()) && is_writable(storage_path('framework'))];
    }

    public function show(Request $request)
    {
        $this->installation();

        $step = $request->session()->get('setup.step', 1);

        return response()->view('clyra.setup', ['step' => $step, 'checks' => $this->checks(),
            'suggestion' => $step === 3 ? AccountPasswords::generate(16) : null])->header('Cache-Control', 'private, no-store');
    }

    public function complete(Request $request)
    {
        abort_unless($request->session()->get('setup_complete'), 404);

        return view('clyra.setup-complete');
    }

    public function advance(Request $request)
    {
        $state = $this->installation();
        $step = $request->session()->get('setup.step', 1);
        if ($step === 1) {
            $token = $request->validate(['token' => 'required|string|max:256'])['token'];
            if (! $state->setup_token_hash || ! hash_equals($state->setup_token_hash, hash('sha256', $token))) {
                throw ValidationException::withMessages(['token' => __('初始化凭据无效，请在服务器运行 php artisan clyra:setup-token。')]);
            }
            abort_if(in_array(false, $this->checks(), true), 422);
            $request->session()->put('setup.proof', $state->setup_token_hash);
        } elseif ($step === 2) {
            $request->session()->put('setup.site', $request->validate(['name' => 'required|string|max:100', 'timezone' => 'required|timezone']));
        } else {
            $data = $request->validate(['name' => 'required|string|max:100', 'email' => 'required|email|unique:users', 'password' => 'required|string|min:12|max:72|confirmed']);
            $user = DB::transaction(function () use ($request, $data) {
                $state = DB::table('installation')->lockForUpdate()->find(1);
                abort_if($state->installed_at || ! $state->setup_token_hash || $state->setup_token_hash !== $request->session()->get('setup.proof'), 403);
                $user = User::create($data);
                DB::table('role_grants')->insert(['role' => 'ALL', 'user_id' => $user->id, 'created_at' => now()]);
                DB::table('installation')->where('id', 1)->update($request->session()->get('setup.site') + ['installed_at' => now(), 'setup_token_hash' => null]);

                return $user;
            }, 3);
            Auth::login($user);
            $request->session()->forget('setup');
            $request->session()->regenerate();

            return redirect()->route('setup.complete')->with('setup_complete', true);
        }
        $request->session()->put('setup.step', $step + 1);

        return redirect()->route('setup');
    }
}
