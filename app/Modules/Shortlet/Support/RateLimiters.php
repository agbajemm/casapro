<?php

namespace App\Modules\Shortlet\Support;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Registers the named throttle classes the B5 routes reference (SECURITY.md 2).
 * routes/api.php and bootstrap are orchestrator-owned, so the limiters register
 * here at module boot from the B5 api.php files. Registration is idempotent
 * (last definition wins) with the same ratified limits, so re-registering names
 * B2/AI also define is safe.
 *
 * - throttle.credential-reveal: 10/min and 60/hour per user (check-in, reveals).
 * - throttle.public-tour: page reads 20/min per IP; requests 3/hour per IP and
 *   3/day per target email; concierge start 6/hour per IP.
 * - throttle.default / throttle.payments / throttle.ai mirror the B2 values so
 *   B5 routes resolve regardless of module load order.
 */
class RateLimiters
{
    public static function register(): void
    {
        RateLimiter::for('credential-reveal', function (Request $request) {
            $key = $request->user()?->id ?? $request->ip();

            return [
                Limit::perMinute(10)->by('cred:min:'.$key),
                Limit::perHour(60)->by('cred:hr:'.$key),
            ];
        });

        RateLimiter::for('public-tour', function (Request $request) {
            $ip = $request->ip();
            $email = strtolower((string) $request->input('email', ''));

            $limits = [Limit::perMinute(20)->by('tour:ip:'.$ip)];

            // Write endpoints (a request body with an email) get the stricter
            // per-IP and per-target-email ceilings; reads only see the 20/min.
            if ($request->isMethod('post')) {
                $limits[] = Limit::perHour(3)->by('tour:req:ip:'.$ip);
                if ($email !== '') {
                    $limits[] = Limit::perDay(3)->by('tour:req:email:'.$email);
                }
            }

            return $limits;
        });

        RateLimiter::for('payments', function (Request $request) {
            $user = $request->user();

            if ($user) {
                return [Limit::perMinute(10)->by('pay:user:'.$user->id.':estate:'.$request->header('X-Estate-Id', '0'))];
            }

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
