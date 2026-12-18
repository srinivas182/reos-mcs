<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Billing\Buyer;
use App\Billing\PriceInterval;
use App\Billing\ProductKind;
use App\Billing\ProductStatus;
use App\Models\Price;
use App\Models\Product;
use App\Models\SiteLead;
use App\Models\SitePage;
use App\Models\User;
use App\Notifications\SiteLeadReceived;
use App\Site\DefaultSite;
use App\Site\SiteBlocks;
use App\Site\SitePages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * The public website (S22, A22.1; ADR 0114): pages built from typed
 * sections, shipped with English and Spanish defaults, and a contact form.
 */

describe('the website pages', function () {
    it('shows every default page before anyone opens the builder', function (string $path, string $slug) {
        $this->get($path)->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('site/page')
            ->where('page.slug', $slug)
            ->where('blocks.0.type', 'hero')
            ->has('blocks.0.text.en.title')
            ->has('blocks.0.text.es.title'));
    })->with([
        ['/', 'home'], ['/for/candidates', 'for/candidates'], ['/for/agents', 'for/agents'], ['/for/brokerages', 'for/brokerages'],
        ['/for/schools', 'for/schools'], ['/for/associations', 'for/associations'], ['/for/service-providers', 'for/service-providers'],
        ['/about', 'about'], ['/pricing', 'pricing'], ['/contact', 'contact'],
    ]);

    it('ships every default word in English and Spanish', function () {
        foreach (DefaultSite::slugs() as $slug) {
            $page = DefaultSite::page($slug);
            expect($page)->not->toBeNull()
                ->and($page['title']['en'])->not->toBe('')
                ->and($page['title']['es'])->not->toBe('')
                ->and($page['description']['es'])->not->toBe('');

            foreach ($page['blocks'] as $block) {
                foreach (['en', 'es'] as $language) {
                    $words = array_merge(array_values($block['text'][$language]), ...array_map(static fn (array $i): array => array_values($i['text'][$language]), $block['items']));
                    foreach ($words as $word) {
                        expect($word)->not->toContain('siteDefaults.');
                    }
                }
                // Same shape in both languages: a field written in English is written in Spanish too.
                expect(array_keys(array_filter($block['text']['en'])))->toBe(array_keys(array_filter($block['text']['es'])));
            }
        }
    });

    it('puts the defaults in place once and never overwrites an edited page', function () {
        $pages = app(SitePages::class);

        expect($pages->installDefaults())->toHaveCount(count(DefaultSite::slugs()))
            ->and(SitePage::query()->count())->toBe(count(DefaultSite::slugs()));

        $about = SitePage::query()->where('slug', 'about')->firstOrFail();
        $blocks = $about->blocks;
        $blocks[0]['text']['en']['title'] = 'Our story';
        $blocks[1]['hidden'] = true;
        $about->update(['blocks' => $blocks]);

        expect($pages->installDefaults())->toBe([]);

        $this->get('/about')->assertInertia(fn (Assert $page) => $page
            ->where('blocks.0.text.en.title', 'Our story')
            ->where('blocks.1.type', 'features')
            ->count('blocks', count($blocks) - 1));
    });

    it('adds live prices to Packages sections for each kind of buyer', function () {
        $package = Product::query()->create(['key' => 'tx-complete', 'name' => 'Texas Pre-license Complete', 'kind' => ProductKind::Package, 'buyer' => Buyer::Candidate, 'includes' => ['All six courses'], 'features' => [], 'status' => ProductStatus::Live]);
        $plan = Product::query()->create(['key' => 'agent-core', 'name' => 'Agent Core', 'kind' => ProductKind::Plan, 'buyer' => Buyer::Agent, 'includes' => [], 'features' => [], 'status' => ProductStatus::Live]);
        $draft = Product::query()->create(['key' => 'draft', 'name' => 'Draft plan', 'kind' => ProductKind::Plan, 'buyer' => Buyer::Agent, 'includes' => [], 'features' => [], 'status' => ProductStatus::Draft]);
        foreach ([[$package, PriceInterval::Once, 49900], [$plan, PriceInterval::Month, 2900], [$draft, PriceInterval::Month, 100]] as [$product, $interval, $cents]) {
            Price::query()->create(['product_id' => $product->id, 'state_code' => 'TX', 'amount_cents' => $cents, 'interval' => $interval, 'currency' => 'usd', 'starts_at' => now()->subDay()]);
        }

        $this->get('/pricing')->assertOk()->assertInertia(function (Assert $page) {
            $props = $page->toArray()['props'];
            $byBuyer = [];
            foreach ($props['blocks'] as $block) {
                if ($block['type'] === 'packages') {
                    $byBuyer[$block['settings']['buyer']] = array_column($props['plans'][$block['id']], 'product');
                }
            }
            expect($byBuyer)->toMatchArray(['candidate' => ['Texas Pre-license Complete'], 'agent' => ['Agent Core']])
                // Providers: each live category with its Listed, Pro and Partner prices (S23.8, B115).
                ->and($byBuyer['provider'])->toContain('Home inspector');
            $inspector = collect($props['plans'])->flatten(1)->firstWhere('product', 'Home inspector');
            expect($inspector['includes'][0])->toStartWith('Listed: $');
        });
    });

    it('lists the website in the sitemap', function () {
        $this->get('/sitemap.xml')->assertOk()->assertSee(url('/about'), false)->assertSee(url('/for/schools'), false);
    });
});

describe('what a section may hold', function () {
    $hero = fn (array $settings = [], array $en = []): array => [[
        'type' => 'hero', 'settings' => $settings, 'text' => ['en' => ['title' => 'Hello', ...$en], 'es' => ['title' => 'Hola']],
    ]];

    it('keeps plain text only and fills in what is missing', function () use ($hero) {
        $clean = SiteBlocks::clean($hero([], ['intro' => '<script>alert(1)</script>Learn <b>fast</b>']));

        expect($clean[0]['text']['en']['intro'])->toBe('alert(1)Learn fast')
            ->and($clean[0]['text']['es']['intro'])->toBe('')
            ->and($clean[0]['id'])->toMatch('/^[0-9a-f\-]{36}$/')
            ->and($clean[0]['settings'])->toHaveKeys(['visual', 'primary_href', 'secondary_href', 'tone']);
    });

    it('refuses links that are not site paths or https addresses', function (string $href) use ($hero) {
        expect(fn () => SiteBlocks::clean($hero(['primary_href' => $href])))->toThrow(ValidationException::class);
    })->with(['javascript:alert(1)', 'http://example.com', '//evil.example', 'mailto:a@b.co', '/with space']);

    it('accepts site paths and https addresses', function () use ($hero) {
        expect(SiteBlocks::clean($hero(['primary_href' => '/for/agents', 'secondary_href' => 'https://example.com/a']))[0]['settings']['primary_href'])->toBe('/for/agents');
    });

    it('refuses unknown kinds, settings and over-long words', function () use ($hero) {
        expect(fn () => SiteBlocks::clean([['type' => 'iframe']]))->toThrow(ValidationException::class)
            ->and(fn () => SiteBlocks::clean($hero(['visual' => 'stock-photo'])))->toThrow(ValidationException::class)
            ->and(fn () => SiteBlocks::clean($hero([], ['title' => str_repeat('a', 121)])))->toThrow(ValidationException::class);
    });
});

describe('the contact form', function () {
    $message = ['topic' => 'demo', 'name' => 'Linda Park', 'email' => 'Linda@Example.com', 'organisation' => 'Lone Star Realty', 'audience' => 'brokerages', 'message' => 'We have 40 agents and want a demo next week.'];

    it('saves the request and tells every super admin', function () use ($message) {
        Notification::fake();
        $admins = User::factory()->count(2)->withRole(Role::SuperAdmin)->create();

        $this->from('/contact')->post('/contact', [...$message, 'phone' => '(713) 555-0188'])->assertRedirect('/contact')->assertSessionHas('contactSent', true);

        $lead = SiteLead::query()->sole();
        expect($lead->email)->toBe('linda@example.com')->and($lead->status)->toBe('new')->and($lead->topic)->toBe('demo');
        Notification::assertSentTo($admins, SiteLeadReceived::class);
    });

    it('refuses the hidden trap field and missing details', function () use ($message) {
        $this->post('/contact', [...$message, 'website' => 'spam.example'])->assertSessionHasErrors('website');
        $this->post('/contact', [...$message, 'email' => 'not-an-email', 'message' => 'hi'])->assertSessionHasErrors(['email', 'message']);
        // A US phone number only, ten digits (S23.8).
        $this->post('/contact', [...$message, 'phone' => '713-abc-0188'])->assertSessionHasErrors(['phone' => 'Enter a 10-digit US phone number, such as (713) 555-0188.']);
        $this->post('/contact', [...$message, 'phone' => '12345678901234567890'])->assertSessionHasErrors('phone');

        expect(SiteLead::query()->count())->toBe(0);
    });

    it('is rate-limited', function () use ($message) {
        Notification::fake();
        foreach (range(1, 5) as $ignored) {
            $this->post('/contact', $message);
        }

        $this->post('/contact', $message)->assertTooManyRequests();
    });
});
