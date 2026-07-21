<?php

namespace App\Modules\Payments\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Registers the named throttle classes B2's routes reference (SECURITY.md 2).
 * routes/api.php and bootstrap are orchestrator-owned, so the limiters are
 * registered here at module boot from the B2 api.php files. Registration is
 * idempotent (last definition wins), so calling from each module file is safe.
 *
 * Limits mirror the ratified values in SECURITY.md Section 2:
 * - throttle.payments: authenticated 10/min per user; webhook 120/min per IP.
 * - throttle.ai: 20/min per user; 240/hour per estate (soft).
 * - throttle.default: 120/min per (user + estate).
 */
class RateLimiters
{
    public static function register(): void
    {
        RateLimiter::for('payments', function (Request $request) {
            $user = $request->user();

            if ($user) {
                return [
                    Limit::perMinute(10)->by('pay:user:'.$user->id.':estate:'.$request->header('X-Estate-Id', '0')),
                ];
            }

            // Webhook and other unauthenticated money endpoints key on source IP.
            return [Limit::perMinute(120)->by('pay:ip:'.$request->ip())];
        });

        RateLimiter::for('ai', function (Request $request) {
            $user = $request->user();
            $estate = $request->header('X-Estate-Id', '0');

            return [
                Limit::perMinute(20)->by('ai:user:'.($user?->id ?? $request->ip())),
                Limit::perHour(240)->by('ai:estate:'.$estate),
            ];
        });

        RateLimiter::for('default', function (Request $request) {
            $user = $request->user();
            $key = $user
                ? 'def:user:'.$user->id.':estate:'.$request->header('X-Estate-Id', '0')
                : 'def:ip:'.$request->ip();

            return [Limit::perMinute(120)->by($key)];
        });
    }
}
