<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Delegation;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ReviewAccount
{
    public function handle(Request $request, Closure $next, string $role, string $mode = 'token'): Response
    {
        if ($mode === 'session') {
            $account = $request->user();
        } else {
            $token = $request->bearerToken();
            abort_unless(is_string($token) && strlen($token) === 64, 401);
            $account = User::query()->where('token_hash', hash('sha256', $token))->first();
        }

        abort_unless($account, 401);
        abort_if($account->disabled_at, 403);
        abort_unless($role === 'authenticated' || Delegation::has($account, $role === 'admin' ? 'ALL' : 'SCORE'), 403);
        $request->setUserResolver(fn () => $account);

        return $next($request);
    }
}
