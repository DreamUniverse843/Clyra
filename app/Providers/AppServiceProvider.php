<?php

namespace App\Providers;

use App\Services\Communications;
use App\Services\Delegation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('clyra.shared.announcement', function ($view) {
            $view->with('announcement', Communications::announcement());
        });
        View::composer('clyra.shared.header', function ($view) {
            $unread = Communications::inbox(auth()->user())->whereNull('r.read_at');
            $view->with('unreadCount', $unread->count());
            $view->with('recentMessages', $unread->limit(5)->get());
        });
        View::composer('components.clyra-layout', function ($view) {
            $user = auth()->user();
            if ($user) {
                $roles = Delegation::grants($user)->distinct()->pluck('role');
                $view->with('currentRoles', $roles);
                $scopes = Delegation::scopes();
                if (! $roles->contains('ALL')) {
                    $scopes->whereIn('p.id', Delegation::grants($user)->whereIn('role', ['SCHOOL_ADMIN', 'SCORE_ADMIN'])->select('participation_id'));
                }
                $view->with('workspaceOptions', $scopes->get());
            }
        });
    }
}
