<?php

namespace App\Providers;

use App\Models\Device;
use App\Policies\DevicePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

/**
 * Wiring of the Phase 9 quality pass (contract §5.2, §8.3): the device policy and the API limiters. `api`: every
 * authenticated API call, per member (per IP without one). `api-tokens`: token requests, per e-mail address and IP,
 * plus a wider cap per IP and a cap per e-mail address whatever the IP (so the password and two-factor code of one
 * account cannot be guessed faster by spreading the requests over many addresses).
 */
class QualityServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Device::class, DevicePolicy::class);

        RateLimiter::for('api', fn (Request $request): Limit => Limit::perMinute(
            max(1, (int) config('asr.api.per_minute', 60)),
        )->by('api|'.($request->user()?->getAuthIdentifier() ?? $request->ip())));

        RateLimiter::for('api-tokens', fn (Request $request): array => [
            Limit::perMinute(max(1, (int) config('asr.api.login_per_minute', 5)))
                ->by('api-tokens|'.Str::lower(Str::transliterate($request->string('email')->toString())).'|'.$request->ip()),
            Limit::perMinute(max(1, (int) config('asr.api.login_per_minute_per_ip', 20)))
                ->by('api-tokens-ip|'.$request->ip()),
            Limit::perMinute(max(1, (int) config('asr.api.login_per_minute_per_email', 10)))
                ->by('api-tokens-email|'.Str::lower(Str::transliterate($request->string('email')->toString()))),
        ]);
    }
}
