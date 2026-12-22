<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->configureRateLimits();
    }

    /**
     * Named limiters give every form its own counter. Inline "throttle:6,1" limits share
     * one counter per visitor, so cart clicks used to block login and checkout.
     */
    private function configureRateLimits(): void
    {
        $limits = [
            'cart' => 60,
            'search' => 240, // one request per pause in typing; mobile customers often share an address
            'checkout' => 15,
            'quiz' => 15,
            'login' => 10,
            'admin-login' => 10,
            'two-factor' => 6,
            'register' => 6,
            'password-email' => 6,
            'password-reset' => 6,
        ];

        foreach ($limits as $name => $perMinute) {
            RateLimiter::for($name, fn (Request $request): Limit => Limit::perMinute($perMinute)
                ->by($name.'|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));
        }
    }
}
