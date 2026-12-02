<?php

declare(strict_types=1);

namespace App\Mobile;

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Throwable;

/**
 * Checks that the association files are served the way Apple and Google
 * fetch them (C21.6): HTTPS, 200 with no redirect, JSON, and naming the app
 * and the invite paths. Run on realpod.app and a tenant address
 * (`reos:mobile:app-links`, and the launch check).
 */
final readonly class AppLinksCheck
{
    public const FILES = ['/.well-known/apple-app-site-association', '/.well-known/assetlinks.json'];

    public function __construct(private Kernel $kernel) {}

    /**
     * @param  list<string>|null  $hosts  defaults to the base domain and a tenant's address on it
     * @return array{result: 'pass'|'warn'|'fail', notes: list<string>}
     */
    public function run(?array $hosts = null): array
    {
        $problems = AppLinks::problems();

        if ($problems !== []) {
            return ['result' => 'fail', 'notes' => $problems];
        }

        if (! AppLinks::configured()) {
            return ['result' => 'warn', 'notes' => ['Not set up yet: REOS_APPLE_TEAM_ID and REOS_ANDROID_SHA256 come from the Apple Developer and Google Play accounts. Until then, invite links open on the web.']];
        }

        $base = config()->string('reos.tenancy.base_domain');
        $notes = [];
        $failed = false;

        foreach ($hosts ?? [$base, "pilot.{$base}"] as $host) {
            foreach (self::FILES as $path) {
                $problem = $this->fetch($host, $path);
                $failed = $failed || $problem !== null;
                $notes[] = $problem ?? "https://{$host}{$path} is served";
            }
        }

        return ['result' => $failed ? 'fail' : 'pass', 'notes' => $notes];
    }

    /** What's wrong with one file on one host, or null. */
    private function fetch(string $host, string $path): ?string
    {
        try {
            $request = Request::create("https://{$host}{$path}", 'GET', server: ['HTTP_ACCEPT' => 'application/json']);
            $response = $this->kernel->handle($request);
            // Puts back what the request's middleware changed (the tenant, for one).
            $this->kernel->terminate($request, $response);
        } catch (Throwable $e) {
            return "https://{$host}{$path} failed: {$e->getMessage()}";
        }

        $type = (string) $response->headers->get('Content-Type');
        $body = json_decode((string) $response->getContent(), true);

        return match (true) {
            $response->getStatusCode() !== 200 => "https://{$host}{$path} answered {$response->getStatusCode()} (it must be 200 with no redirect)",
            ! str_starts_with($type, 'application/json') => "https://{$host}{$path} is {$type}, not application/json",
            ! is_array($body) => "https://{$host}{$path} isn't JSON",
            $path === self::FILES[0] && ! self::namesApp($body, 'apple') => "https://{$host}{$path} doesn't name the app and the invite paths",
            $path === self::FILES[1] && ! self::namesApp($body, 'android') => "https://{$host}{$path} doesn't name the Android app",
            default => null,
        };
    }

    /** @param  array<mixed>  $body */
    private static function namesApp(array $body, string $kind): bool
    {
        return $kind === 'apple' ? $body === AppLinks::apple() : $body === AppLinks::android();
    }
}
