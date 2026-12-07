<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InstallationState
{
    public function handle(Request $request, Closure $next)
    {
        $site = DB::table('installation')->find(1);
        if (! $site->installed_at && ! $request->is('setup')) {
            return $request->is('api/*') ? response()->json(['message' => '等待首次初始化'], 503) : redirect()->route('setup');
        }
        config(['app.name' => $site->name, 'app.timezone' => $site->timezone]);
        date_default_timezone_set($site->timezone);
        $response = $next($request);
        if (! $request->isMethodSafe() && $response->getStatusCode() < 400 && $request->user()
            && ! ($request->hasSession() && $request->session()->has('errors'))) {
            DB::table('activity_log')->insert(['actor_id' => $request->user()->id, 'action' => $request->method().' /'.$request->path(), 'created_at' => now()]);
        }

        return $response;
    }
}
