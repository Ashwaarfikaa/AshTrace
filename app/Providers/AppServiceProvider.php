<?php

namespace App\Providers;

use App\Models\ShipmentException;
use App\Policies\ExceptionPolicy;
use App\Services\SettingService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // One instance per request so settings are read from the database only once.
        $this->app->singleton(SettingService::class);
    }

    public function boot(): void
    {
        // The model is ShipmentException but the policy is named ExceptionPolicy, so register it explicitly.
        Gate::policy(ShipmentException::class, ExceptionPolicy::class);

        // API throttling: 60 requests/minute per user (or IP), stricter for credential endpoints.
        RateLimiter::for('api', fn (Request $request) => Limit::perMinute(60)->by($request->user()?->id ?: $request->ip()));
        RateLimiter::for('api-auth', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));
        // Nominatim policy: at most ~1 request/second; keep our own limit well below that.
        RateLimiter::for('geocode', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));
    }
}
