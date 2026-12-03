<?php

namespace App\Providers;

use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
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
        // Admin memiliki seluruh akses
        Gate::before(fn ($user) => $user->hasRole('admin') ? true : null);
        Paginator::useTailwind();
        Carbon::setLocale('id');
    }
}
