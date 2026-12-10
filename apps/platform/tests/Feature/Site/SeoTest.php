<?php

declare(strict_types=1);

use App\Models\SitePost;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Link previews, search and answer engines (S22, A22.6): the server writes
 * each public page's title, description, share image, JSON-LD and words
 * into the HTML, so nothing depends on running JavaScript.
 */

/** @return array<string, mixed> The page's JSON-LD graph, by @type. */
function jsonLd(string $html): array
{
    preg_match('#<script type="application/ld\+json"[^>]*>(.*?)</script>#s', $html, $m);
    $data = json_decode($m[1] ?? '{}', true);

    return collect($data['@graph'] ?? [])->keyBy('@type')->all();
}

it('writes the home page title, description, canonical address and share card', function () {
    $name = config('app.name');
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain("<title inertia>Real estate careers in one place - {$name}</title>")
        ->toContain('<meta name="description" content="Get licensed, stay compliant and grow your real estate business')
        ->toContain('<link rel="canonical" href="'.url('/').'">')
        ->toContain('<meta property="og:image" content="'.url('/og/home.png').'">')
        ->toContain('<meta property="og:image:width" content="1200">')
        ->toContain('<meta name="twitter:card" content="summary_large_image">');

    $graph = jsonLd($html);
    expect($graph)->toHaveKeys(['Organization', 'WebSite', 'WebPage', 'FAQPage'])
        ->and($graph['FAQPage']['mainEntity'][0]['name'])->toBe('Who is RealPod for?')
        ->and($graph['FAQPage']['mainEntity'][0]['acceptedAnswer']['text'])->toContain('Texas');
});

it("writes the page's words for crawlers that don't run scripts", function () {
    $html = $this->get('/for/agents')->getContent();

    expect($html)
        ->toContain('<noscript>')
        ->toContain('<h1>Stay licensed, stay compliant, keep growing.</h1>')
        ->toContain('<h2>Built for the work between closings</h2>')
        ->toContain('Ads checked before they go out: Posts and listing copy are checked against Texas advertising')
        ->toContain('<meta property="og:image" content="'.url('/og/agents.png').'">')
        ->and(jsonLd($html)['BreadcrumbList']['itemListElement'][1]['item'])->toBe(url('/for/agents'));
});

it('keeps search engines out of everything but the live site', function () {
    expect($this->get('/')->getContent())->toContain('<meta name="robots" content="noindex, nofollow">');

    config(['app.env' => 'production', 'reos.preview' => false, 'session.secure' => true]);
    expect($this->get('/')->getContent())->toContain('<meta name="robots" content="index, follow, max-image-preview:large">');
});

it('describes a blog post as an article', function () {
    SitePost::query()->create([
        'slug' => 'spring-market-update', 'title' => ['en' => 'Spring market update'], 'summary' => ['en' => 'What changed this spring.'],
        'body' => ['en' => "Prices held steady.\n\n## What it means\n\n- Fewer bidding wars"], 'status' => 'published', 'published_at' => now()->subDay(),
    ]);
    $html = $this->get('/blog/spring-market-update')->getContent();

    expect($html)
        ->toContain('<meta property="og:type" content="article">')
        ->toContain('<meta name="description" content="What changed this spring.">')
        ->toContain('<p>Fewer bidding wars</p>')
        ->and(jsonLd($html)['BlogPosting']['headline'])->toBe('Spring market update');
    expect($this->get('/blog')->getContent())->toContain('Spring market update: What changed this spring.');
});

it('gives other pages RealPod\'s description and share image', function () {
    expect($this->get('/login')->getContent())
        ->toContain('<meta property="og:image" content="'.url('/og/home.png').'">')
        ->toContain('<meta name="description" content="Get licensed')
        ->not->toContain('<noscript>');
});

it('serves llms.txt with the pages and published guides only', function () {
    SitePost::query()->create(['slug' => 'live-guide', 'title' => ['en' => 'Live guide'], 'summary' => ['en' => 'Published.'], 'body' => ['en' => 'x'], 'status' => 'published', 'published_at' => now()->subDay()]);
    SitePost::query()->create(['slug' => 'draft-guide', 'title' => ['en' => 'Draft guide'], 'summary' => ['en' => 'Not yet.'], 'body' => ['en' => 'x'], 'status' => 'draft']);

    $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
        ->assertSee('# '.config('app.name'), false)
        ->assertSee('- [Pricing]('.url('/pricing').'):', false)
        ->assertSee('- [Live guide]('.url('/blog/live-guide').'): Published.', false)
        ->assertDontSee('Draft guide');
});
