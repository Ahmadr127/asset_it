<?php

namespace App\Providers;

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
        // Register custom middleware
        $this->app['router']->aliasMiddleware('permission', \App\Http\Middleware\CheckPermission::class);
        $this->app['router']->aliasMiddleware('active', \App\Http\Middleware\EnsureUserIsActive::class);
        $this->app['router']->aliasMiddleware('password.changed', \App\Http\Middleware\EnsurePasswordIsChanged::class);
    }
}
