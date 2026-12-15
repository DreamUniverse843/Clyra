<?php

namespace App\Providers;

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
