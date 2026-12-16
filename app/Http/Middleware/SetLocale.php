<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const LANGUAGES = ['zh_CN' => '简体中文', 'en' => 'English'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->query('lang');
        $supported = array_keys(self::LANGUAGES);
        if (! in_array($locale, $supported, true)) {
            $locale = $request->hasSession()
                ? $request->session()->get('locale')
                : $request->getPreferredLanguage($supported);
        } elseif ($request->hasSession() && $request->isMethod('GET')) {
            $request->session()->put('locale', $locale);
        }
        app()->setLocale(in_array($locale, $supported, true) ? $locale : config('site.locale', 'zh_CN'));
        $response = $next($request);
        $response->headers->set('Content-Language', str_replace('_', '-', app()->getLocale()));

        return $response;
    }
}
