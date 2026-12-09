<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        $this->configureRateLimiting();
    }

    /**
     * Configure the rate limiters for the authentication endpoints.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('email-login-code', fn (Request $request) => [
            Limit::perMinute(3)->by('email:'.Str::lower($request->string('email'))),
            Limit::perMinute(10)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('email-login-verify', fn (Request $request) => Limit::perMinute(10)->by(
            Str::lower($request->string('email')).'|'.$request->ip()
        ));
    }
}
