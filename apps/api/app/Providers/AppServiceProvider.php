<?php

namespace App\Providers;

use App\Models\User;
use App\Observers\ActivityObserver;
use App\Observers\RevalidateObserver;
use Illuminate\Support\Facades\Gate;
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
        // The Administrator role can always do everything, so a missing tick
        // box can never lock the club out of its own panel.
        Gate::before(fn ($user) => $user instanceof User && $user->isAdmin() ? true : null);

        // Every content change pings the Next.js site to rebuild affected pages.
        foreach (ActivityObserver::observedModels() as $model) {
            $model::observe(ActivityObserver::class);
        }

        foreach (RevalidateObserver::observedModels() as $model) {
            $model::observe(RevalidateObserver::class);
        }

        //
    }
}
