<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

/* Security headers and the content security policy (A19.2a, ADR 0097; ASVS V14.4). */

it('sends a nonce-based policy whose nonce the page’s own scripts carry', function () {
    $response = $this->get('/login')->assertOk();
    $policy = (string) $response->headers->get('Content-Security-Policy');

    expect($policy)->toContain("default-src 'self'", "object-src 'none'", "frame-ancestors 'self'", "base-uri 'self'")
        ->and(preg_match("/script-src 'self' 'nonce-([A-Za-z0-9]+)'/", $policy, $m))->toBe(1)
        ->and($policy)->not->toMatch("/script-src[^;]*'unsafe-(inline|eval)'/")
        // Stripe.js loads from Stripe for the web checkout, and nothing else from outside.
        ->and(preg_match('/script-src ([^;]*)/', $policy, $src))->toBe(1)
        ->and(array_values(array_filter(explode(' ', $src[1]), static fn (string $s): bool => str_starts_with($s, 'http'))))->toBe(['https://js.stripe.com']);
    // The theme script and every Vite tag carry this request's nonce.
    expect($response->getContent())->toContain('<script nonce="'.$m[1].'"');

    // A new nonce every request.
    $again = (string) $this->get('/login')->headers->get('Content-Security-Policy');
    expect($again)->not->toBe($policy);
});

it('sends the other security headers on pages and the API', function () {
    foreach (['/login', '/api/v1/app-config'] as $uri) {
        $headers = $this->get($uri)->headers;
        expect($headers->get('X-Content-Type-Options'))->toBe('nosniff')
            ->and($headers->get('X-Frame-Options'))->toBe('SAMEORIGIN')
            ->and($headers->get('Referrer-Policy'))->toBe('strict-origin-when-cross-origin')
            ->and((string) $headers->get('Permissions-Policy'))->toContain('camera=(self)', 'payment=()')
            ->and($headers->has('X-Powered-By'))->toBeFalse();
    }
});

it('sends HSTS and upgrade-insecure-requests only over HTTPS', function () {
    $plain = $this->get('/login')->headers;
    expect($plain->has('Strict-Transport-Security'))->toBeFalse()
        ->and((string) $plain->get('Content-Security-Policy'))->not->toContain('upgrade-insecure-requests');

    $secure = $this->get('https://localhost/login')->headers;
    expect($secure->get('Strict-Transport-Security'))->toBe('max-age=31536000; includeSubDomains')
        ->and((string) $secure->get('Content-Security-Policy'))->toContain('upgrade-insecure-requests');
});

it('tells caches not to keep API answers, unless an endpoint chose a private max-age', function () {
    expect((string) $this->get('/api/v1/app-config')->headers->get('Cache-Control'))->toContain('no-store')
        ->and((string) $this->get('/login')->headers->get('Cache-Control'))->not->toContain('no-store');

    Route::get('api/v1/_cached', static fn () => response()->json([])->header('Cache-Control', 'private, max-age=60'));
    expect((string) $this->get('/api/v1/_cached')->headers->get('Cache-Control'))->toContain('max-age=60')->not->toContain('no-store');
});
