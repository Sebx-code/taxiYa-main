<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public const HOME = '/home';

    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    protected function configureRateLimiting(): void
    {
        // Default API rate limiting
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Stricter limit for authentication endpoints
        RateLimiter::for('auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        // Driver location updates - higher limit
        RateLimiter::for('location', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id);
        });

        // Ride requests - medium limit
        RateLimiter::for('rides', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id);
        });

        // Payment processing - strict limit
        RateLimiter::for('payments', function (Request $request) {
            return Limit::perMinute(3)->by($request->user()?->id);
        });
    }
}
