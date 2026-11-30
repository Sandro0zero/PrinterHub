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
        RateLimiter::for('agent-connect', fn (Request $request) =>
            Limit::perMinute(600)->by('agent-connect:'.$request->ip()));

        // Agent mengosongkan antrean offline berurutan, jadi batas ini longgar.
        RateLimiter::for('agent', function (Request $request) {
            $user = $request->user();
            $token = $user?->currentAccessToken();
            $tokenId = $token && method_exists($token, 'getKey') ? $token->getKey() : null;
            $key = $tokenId
                ? 'token:'.$tokenId
                : 'site:'.($user?->getAuthIdentifier() ?? $request->ip());

            return Limit::perMinute(120)->by($key);
        });
    }
}
