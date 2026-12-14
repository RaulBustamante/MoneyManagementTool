<?php

namespace App\Providers;

use App\Contracts\FxRateProvider;
use App\Contracts\PushGateway;
use App\Services\Fx\ManualFxRateProvider;
use App\Services\Notices\WebPushGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Manual rates in delivery 1; Banxico FIX replaces this binding in phase 2 (D-17).
        $this->app->bind(FxRateProvider::class, ManualFxRateProvider::class);
        $this->app->singleton(PushGateway::class, fn (): PushGateway => new WebPushGateway(config('solvencia.push')));
    }

    public function boot(): void
    {
        // A query inside a loop or a column nobody loaded fails in tests, never in the hands of the owner.
        Model::shouldBeStrict(! $this->app->isProduction());

        // Money behind a password: length beats odd characters (NFR-03).
        Password::defaults(fn () => Password::min(12));

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
