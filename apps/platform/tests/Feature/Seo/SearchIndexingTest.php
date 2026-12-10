<?php

declare(strict_types=1);

use App\Monitoring\LaunchReadiness;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Search engines (ADR 0113): only the live site is indexed. A preview on
 * the real domain, staging and developer machines answer noindex.
 */

function asEnvironment(string $env, bool $preview = false, ?bool $indexing = null): void
{
    config(['app.env' => $env, 'reos.preview' => $preview, 'reos.search_indexing' => $indexing, 'session.secure' => true]);
}

it('keeps a preview out of search: robots.txt disallows everything and every response says noindex', function () {
    asEnvironment('preview', preview: true);

    $this->get('/robots.txt')->assertOk()->assertSee("Disallow: /\n", false)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->getJson('/api/v1/health')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});

it('opens the live site to search engines once it is production and not a preview', function () {
    asEnvironment('production');

    $robots = $this->get('/robots.txt')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    expect($robots->getContent())->toContain("Disallow:\n")->not->toContain('Disallow: /')->toContain('Sitemap: ');
    $this->get('/')->assertHeaderMissing('X-Robots-Tag');
    expect(collect(app(LaunchReadiness::class)->checks())->firstWhere('check', 'Search engines')['result'])->toBe('pass');
});

it('lets a production install stay out of search, and never lets a preview in', function () {
    asEnvironment('production', indexing: false);
    $this->get('/robots.txt')->assertSee("Disallow: /\n", false);
    expect(collect(app(LaunchReadiness::class)->checks())->firstWhere('check', 'Search engines')['result'])->toBe('warn');

    // Only production is indexed: a staging copy with indexing switched on still isn't.
    asEnvironment('staging', indexing: true);
    $this->get('/robots.txt')->assertSee("Disallow: /\n", false);
});
