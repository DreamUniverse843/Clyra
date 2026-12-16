<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InstallationState
{
    public const COLORS = ['cyan' => '青色', 'maroon' => '酒红色', 'primary' => '蓝色', 'navy' => '藏蓝色', 'teal' => '蓝绿色', 'purple' => '紫色', 'olive' => '橄榄绿',
        'indigo' => '靛蓝色', 'pink' => '粉色', 'orange' => '橙色', 'lime' => '青柠色', 'warning' => '黄色',
        'success' => '绿色', 'danger' => '红色', 'fuchsia' => '紫红色', 'secondary' => '灰色'];

    public const LIGHT_NAVBARS = ['orange', 'lime', 'warning'];

    public function handle(Request $request, Closure $next)
    {
        $site = DB::table('installation')->find(1);
        if (! $site->installed_at && ! $request->is('setup')) {
            return $request->is('api/*') ? response()->json(['message' => __('等待首次初始化')], 503) : redirect()->route('setup');
        }
        config([
            'app.name' => $site->name, 'app.timezone' => $site->timezone,
            'site.description' => $site->description, 'site.url' => $site->site_url,
            'site.contact' => $site->contact_email, 'site.footer' => $site->footer,
            'site.locale' => $site->default_locale, 'site.upload_limit_mb' => $site->upload_limit_mb,
            'site.navbar' => $site->navbar_color, 'site.sidebar' => $site->sidebar_color,
        ]);
        foreach (['footer_en', 'footer_credit', 'footer_credit_en', 'sidebar_mode', 'logo', 'favicon', 'background', 'fixed_background', 'hide_intro'] as $key) {
            config(['site.'.$key => $site->$key]);
        }
        date_default_timezone_set($site->timezone);
        $response = $next($request);
        $access = $request->routeIs('review.material', 'submissions.material', 'api.submissions.material', 'system.export')
            || $request->is('api/assignments/*/material');
        if ((! $request->isMethodSafe() || $access) && $response->getStatusCode() < 400 && $request->user()
            && ! ($request->hasSession() && $request->session()->has('errors'))) {
            DB::table('activity_log')->insert(['actor_id' => $request->user()->id, 'action' => $request->method().' /'.$request->path(), 'created_at' => now()]);
        }

        return $response;
    }
}
