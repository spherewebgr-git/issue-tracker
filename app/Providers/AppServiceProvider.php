<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // MariaDB/MySQL index keys are limited to 1000 bytes with utf8mb4 (191 chars).
        Schema::defaultStringLength(191);

        // Guest submissions and resend requests, per IP address.
        RateLimiter::for('guest-submit', fn ($request) => Limit::perHour(10)->by('guest-ip:'.$request->ip()));
        RateLimiter::for('guest-resend', fn ($request) => Limit::perHour(10)->by('guest-resend-ip:'.$request->ip()));
    }
}
