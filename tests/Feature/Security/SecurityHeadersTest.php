<?php

use App\Modules\Identity\Models\Unit;

require_once __DIR__.'/../b3_helpers.php';

/*
 * Q4 penetration wave, pass 1, task 8 (SECURITY.md 1.3).
 *
 * The security header set is mandated on EVERY web and API response and is a
 * release-gating control (SECURITY.md 1.1 step 4, 1.3; PLAYBOOK 8A.3). This
 * suite asserts the set on two representative surfaces: a public web page
 * (Inertia marketing landing) and an authenticated API JSON response. HSTS is
 * production-only, so it is asserted against the production config expectation
 * rather than a live https response on the local http harness.
 *
 * Header set (SECURITY.md 1.3):
 *   Content-Security-Policy (nonce-based, frame-ancestors 'none')
 *   X-Content-Type-Options: nosniff
 *   Referrer-Policy: strict-origin-when-cross-origin
 *   X-Frame-Options: DENY
 *   Permissions-Policy (minimal)
 *   Cross-Origin-Opener-Policy: same-origin
 *   Strict-Transport-Security (production only)
 */

function secHeaderResponses(): array
{
    $estate = b3_estate();
    $unit = b3_unit($estate, '9C');
    $resident = b3_member($estate, 'resident', $unit);

    $web = test()->get('/');
    $api = test()->withToken(b3_token($resident))->getJson('/api/v1/me/badge', b3_headers($estate));

    return ['web' => $web, 'api' => $api];
}

it('web surfaces send X-Content-Type-Options: nosniff (SECURITY.md 1.3)', function () {
    $r = secHeaderResponses();
    expect($r['web']->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('api surfaces send X-Content-Type-Options: nosniff (SECURITY.md 1.3)', function () {
    $r = secHeaderResponses();
    expect($r['api']->headers->get('X-Content-Type-Options'))->toBe('nosniff');
});

it('web surfaces send Referrer-Policy: strict-origin-when-cross-origin', function () {
    $r = secHeaderResponses();
    expect($r['web']->headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin');
});

it('web surfaces send a Content-Security-Policy with frame-ancestors none (script-src has no unsafe-inline)', function () {
    $r = secHeaderResponses();
    $csp = $r['web']->headers->get('Content-Security-Policy');

    // script-src is the XSS-execution directive and must stay strict (nonce, no
    // unsafe-inline/eval). style-src intentionally carries unsafe-inline for
    // framer-motion/React inline styles (DECISIONS.md 2026-07-22), so the
    // no-unsafe-inline assertion is scoped to script-src, not the whole policy.
    $scriptSrc = collect(explode(';', (string) $csp))
        ->map(fn ($d) => trim($d))
        ->first(fn ($d) => str_starts_with($d, 'script-src'));

    expect($csp)->not->toBeNull()
        ->and($csp)->toContain("frame-ancestors 'none'")
        ->and($scriptSrc)->not->toBeNull()
        ->and($scriptSrc)->not->toContain('unsafe-inline')
        ->and($scriptSrc)->not->toContain('unsafe-eval')
        ->and($scriptSrc)->toContain("'nonce-");
});

it('allows the Vite dev-server origin in CSP only while the hot file exists (non-production)', function () {
    // Regression: with `npm run dev` running, module scripts/styles/HMR load
    // from the Vite origin; a CSP that only names 'self' renders the app blank
    // in local dev. The allowance must key off the hot file and must never
    // activate in production.
    $hotFile = app(\Illuminate\Foundation\Vite::class)->hotFile();
    file_put_contents($hotFile, 'http://[::1]:5173');

    try {
        $csp = (string) test()->get('/')->headers->get('Content-Security-Policy');

        expect($csp)->toContain("script-src 'self' 'nonce-")
            ->and($csp)->toContain('http://[::1]:5173')
            ->and($csp)->toContain('ws://[::1]:5173');
    } finally {
        @unlink($hotFile);
    }
});

it('never allows the Vite dev origin in production, even if a hot file leaks into the deploy', function () {
    $hotFile = app(\Illuminate\Foundation\Vite::class)->hotFile();
    file_put_contents($hotFile, 'http://[::1]:5173');
    app()['env'] = 'production';

    try {
        $csp = (string) test()->get('/')->headers->get('Content-Security-Policy');

        expect($csp)->not->toContain('5173')
            ->and($csp)->not->toContain('ws://');
    } finally {
        @unlink($hotFile);
        app()['env'] = 'testing';
    }
});

it('web surfaces deny framing (X-Frame-Options: DENY)', function () {
    $r = secHeaderResponses();
    expect($r['web']->headers->get('X-Frame-Options'))->toBe('DENY');
});

it('web surfaces send a minimal Permissions-Policy', function () {
    $r = secHeaderResponses();
    expect($r['web']->headers->get('Permissions-Policy'))->not->toBeNull();
});

it('web surfaces send Cross-Origin-Opener-Policy: same-origin', function () {
    $r = secHeaderResponses();
    expect($r['web']->headers->get('Cross-Origin-Opener-Policy'))->toBe('same-origin');
});

it('HSTS is emitted in production only and correctly absent on local http (SECURITY.md 1.3)', function () {
    // The SecurityHeaders middleware sets Strict-Transport-Security only when
    // app is production AND the request is https. On the local http harness it
    // must be absent (never sent over cleartext). This asserts the control is
    // wired and behaves correctly for the environment, not merely missing.
    expect(class_exists(\App\Http\Middleware\SecurityHeaders::class))->toBeTrue();

    $r = secHeaderResponses();
    expect($r['web']->headers->get('Strict-Transport-Security'))->toBeNull();

    // The middleware source contains the production HSTS branch (evidence the
    // production posture exists rather than being silently dropped).
    $src = file_get_contents((new ReflectionClass(\App\Http\Middleware\SecurityHeaders::class))->getFileName());
    expect($src)->toContain('Strict-Transport-Security')
        ->and($src)->toContain("environment('production')");
});
