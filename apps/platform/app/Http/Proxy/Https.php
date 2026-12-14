<?php

declare(strict_types=1);

namespace App\Http\Proxy;

use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Support\Facades\URL;

/**
 * HTTPS behind a proxy (S23.4). Cloudflare and Caddy end HTTPS on the
 * preview (a load balancer on AWS), so the app itself only sees http.
 *
 * - **Trusted proxies:** their X-Forwarded-Proto/Host/For headers are
 *   believed only when TRUSTED_PROXIES lists them ("*" for a server that
 *   only its proxy can reach). The request then knows it is secure.
 * - **https addresses:** when APP_URL is https, every address the app
 *   builds is https too: redirects after sign-in, lesson media, shared
 *   links and QR codes. Browsers block http on an https page.
 */
final class Https
{
    public static function configure(?string $proxies, string $appUrl): void
    {
        $proxies = trim((string) $proxies);

        if ($proxies !== '') {
            TrustProxies::at($proxies === '*' ? '*' : array_values(array_filter(array_map('trim', explode(',', $proxies)))));
        }

        if (str_starts_with($appUrl, 'https://')) {
            URL::forceScheme('https');
        }
    }
}
