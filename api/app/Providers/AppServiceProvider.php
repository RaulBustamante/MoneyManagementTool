<?php

namespace App\Providers;

use App\Contracts\FxRateProvider;
use App\Services\Fx\ManualFxRateProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Manual rates in delivery 1; Banxico FIX replaces this binding in phase 2 (D-17).
        $this->app->bind(FxRateProvider::class, ManualFxRateProvider::class);
    }

    public function boot(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
