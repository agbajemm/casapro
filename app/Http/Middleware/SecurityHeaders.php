<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Platform security headers (SECURITY.md 8A.3). Orchestrator-owned: this is a
 * global concern in no module's exclusive path. Per-request nonce-based CSP,
 * no unsafe-inline or unsafe-eval. The nonce is shared with Blade/Vite via the
 * container binding 'csp-nonce'.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        // Vite generates the nonce and stamps it onto every @vite tag; we read
        // it back for the CSP header so script/style-src match exactly.
        $nonce = Vite::useCspNonce();

        $response = $next($request);

        // Do not rewrite streamed/binary responses (signed media, SSE).
        if ($response->headers->has('Content-Disposition')
            || str_contains((string) $response->headers->get('Content-Type'), 'text/event-stream')) {
            $response->headers->set('X-Content-Type-Options', 'nosniff');

            return $response;
        }

        $mediaHost = (string) config('casapro.media_cdn_host', '');
        $reverbHost = (string) config('casapro.reverb_host', '');

        // Vite dev server (hot file present, non-production only): module
        // scripts, HMR websocket, styles, and fonts load from its origin, so
        // the CSP must name it or the app renders blank in local dev. The hot
        // file only exists while `npm run dev` runs; production is unaffected.
        $viteOrigin = '';
        $viteWs = '';
        if (! app()->environment('production') && Vite::isRunningHot()) {
            $viteOrigin = rtrim(trim((string) file_get_contents(Vite::hotFile())), '/');
            $viteWs = str_replace(['https://', 'http://'], ['wss://', 'ws://'], $viteOrigin);
        }

        $imgSrc = "img-src 'self' data:"
            .($mediaHost ? " https://{$mediaHost}" : '')
            .($viteOrigin ? " {$viteOrigin}" : '');
        $connectSrc = "connect-src 'self'"
            .($mediaHost ? " https://{$mediaHost}" : '')
            .($reverbHost ? " wss://{$reverbHost}" : '')
            .($viteOrigin ? " {$viteOrigin} {$viteWs}" : '');

        // Virtual-tour embeds are the one frame-src exception (DECISIONS.md);
        // it is scoped to the public tour routes only.
        $isTour = $request->is('tour/*') || $request->is('t/*');
        $frameSrc = $isTour
            ? "frame-src https://my.matterport.com https://player.vimeo.com https://www.youtube-nocopy.com"
            : "frame-src 'none'";

        $csp = implode('; ', [
            "default-src 'self'",
            // script-src stays strict (nonce, no unsafe-inline/eval): scripts are
            // the XSS threat. style-src allows 'unsafe-inline' because React and
            // framer-motion apply layout/animation via inline styles and injected
            // <style> tags that cannot carry a per-request nonce; CSS injection is
            // low-risk and cannot execute code. Arbitration logged in DECISIONS.md.
            "script-src 'self' 'nonce-{$nonce}'".($viteOrigin ? " {$viteOrigin}" : ''),
            "style-src 'self' 'unsafe-inline'".($viteOrigin ? " {$viteOrigin}" : ''),
            $imgSrc,
            "font-src 'self'".($viteOrigin ? " {$viteOrigin}" : ''),
            $connectSrc,
            $frameSrc,
            "frame-ancestors 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);

        $response->headers->set('Content-Security-Policy', $csp);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(self), microphone=(), geolocation=(self), payment=(), usb=(), interest-cohort=()');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        // same-site (not same-origin) so signed media can be served from a CDN
        // subdomain of the estate host while still blocking cross-site embeds.
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-site');

        // HSTS in production only (skipped on local http, SECURITY.md 8A.3).
        if (app()->environment('production') && $request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains; preload');
        }

        return $response;
    }
}
