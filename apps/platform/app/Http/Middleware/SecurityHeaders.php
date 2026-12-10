<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\SearchIndexing;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response (A19.2a, ADR 0097; OWASP ASVS 4.0
 * V14.4).
 *
 * - **Content security policy:**
 *   - scripts run only from REOS itself with this request's nonce. Vite's
 *     tags and the two inline scripts carry it; there is no
 *     `unsafe-inline` or `unsafe-eval` for scripts;
 *   - styles allow inline `style` attributes, which React sets;
 *   - images, media and connections allow HTTPS, for Mux, S3, LiveKit,
 *     Sentry and PostHog. The local Vite dev server is allowed only while
 *     it runs;
 *   - only REOS can frame REOS (the contract viewer frames its own PDF);
 *   - no objects or plugins; forms post only to REOS.
 * - **Others:** no MIME sniffing; strict-origin referrers; camera and
 *   microphone for REOS only (video sessions, voice to-dos); no
 *   payment or USB APIs; HSTS for a year on HTTPS.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Str::random(32);
        Vite::useCspNonce($nonce);

        $response = $next($request);
        $headers = $response->headers;

        $headers->set('Content-Security-Policy', $this->policy($nonce, $request->isSecure()));
        $headers->set('X-Content-Type-Options', 'nosniff');

        // Outside the live site, search engines are told not to index anything (ADR 0113).
        if (! SearchIndexing::allowed()) {
            $headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        $headers->set('X-Frame-Options', 'SAMEORIGIN');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=(self), payment=(), usb=(), interest-cohort=()');
        $headers->set('Cross-Origin-Opener-Policy', 'same-origin-allow-popups');
        $headers->remove('X-Powered-By');

        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // API answers hold personal data: no browser, proxy or CDN keeps them
        // (ASVS 8.1.1). Endpoints that chose a private max-age keep it.
        if ($request->is('api/*') && ! $headers->hasCacheControlDirective('max-age')) {
            $headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }

    private function policy(string $nonce, bool $secure): string
    {
        $dev = Vite::isRunningHot() ? ' '.self::viteOrigin() : '';
        $devSocket = $dev === '' ? '' : ' '.str_replace(['http://', 'https://'], ['ws://', 'wss://'], self::viteOrigin());
        // Reverb's socket (wss in production; ws on a developer's machine).
        $realtime = config('reos.realtime_origin');
        $socket = is_string($realtime) && $realtime !== '' ? ' '.$realtime : '';

        return implode('; ', array_filter([
            "default-src 'self'",
            // Stripe.js for card payments on the web checkout (it must load from Stripe; S23.1).
            "script-src 'self' 'nonce-{$nonce}' https://js.stripe.com{$dev}",
            "style-src 'self' 'unsafe-inline'{$dev}",
            "img-src 'self' data: blob: https:",
            "media-src 'self' blob: https:",
            "font-src 'self' data:",
            "connect-src 'self' https: wss:{$socket}{$dev}{$devSocket}",
            "frame-src 'self' https:",
            "frame-ancestors 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self' https:",
            // Only over HTTPS: on plain HTTP (a developer's machine) it would send REOS's own requests to a port that isn't there.
            $secure ? 'upgrade-insecure-requests' : null,
        ]));
    }

    private static function viteOrigin(): string
    {
        $hot = @file_get_contents(public_path('hot'));

        return is_string($hot) && $hot !== '' ? rtrim(trim($hot), '/') : 'http://localhost:5173';
    }
}
