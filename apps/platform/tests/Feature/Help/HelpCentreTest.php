<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Help\HelpCentre;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* The help centre on web and phone (B20.2a, ADR 0102). */

it('has every article in English and Spanish, each with a title, a summary and text', function () {
    $help = app(HelpCentre::class);

    expect($help->slugs())->toHaveCount(17);
    foreach (HelpCentre::LOCALES as $locale) {
        foreach ($help->slugs() as $slug) {
            $article = $help->article($slug, $locale);
            expect($article)->not->toBeNull()
                ->and($article['title'])->not->toBe('')->not->toStartWith('#')
                ->and($article['summary'])->not->toBe('')
                ->and($article['blocks'])->not->toBeEmpty();
        }
    }
});

it('has articles of its own for every role people sign in as', function () {
    $help = app(HelpCentre::class);

    // Super admins are the REOS team: docs/operations is theirs.
    foreach (array_filter(Role::cases(), static fn (Role $r): bool => $r !== Role::SuperAdmin) as $role) {
        $own = array_filter($help->index($role, 'en')['mine'], static fn (array $a): bool => in_array($role->value, $a['roles'], true));
        expect($own)->not->toBeEmpty("{$role->value} has no help article of its own");
    }
});

it('lists the role’s own articles first, then everyone’s, then the rest', function () {
    $help = app(HelpCentre::class);
    $candidate = $help->index(Role::Candidate, 'en');

    expect(array_slice(array_column($candidate['mine'], 'slug'), 0, 2))->toBe(['exam-prep', 'license-journey'])
        ->and(array_column($candidate['mine'], 'slug'))->toContain('getting-started')->not->toContain('deals')
        ->and(array_column($candidate['others'], 'slug'))->toContain('deals', 'ce-reporting');
});

it('searches in either language, ignoring accents and case, best match first', function () {
    $help = app(HelpCentre::class);

    expect($help->search('two-step', 'en')[0]['slug'] ?? null)->toBe('two-step-sign-in')
        ->and($help->search('VERIFICACION dos pasos', 'es')[0]['slug'] ?? null)->toBe('two-step-sign-in')
        ->and(array_column($help->search('cartera CE', 'es'), 'slug'))->toContain('ce-wallet')
        ->and($help->search('zzzz nothing', 'en'))->toBe([])
        ->and($help->search(' ', 'en'))->toBe([]);
});

it('turns an article into headings, paragraphs and lists with bold names, never HTML', function () {
    $blocks = app(HelpCentre::class)->article('two-step-sign-in', 'en')['blocks'];

    expect($blocks[0])->toBe(['type' => 'heading', 'text' => 'Turning it on'])
        ->and($blocks[1]['type'])->toBe('list')
        ->and($blocks[1]['ordered'])->toBeTrue()
        ->and($blocks[1]['items'][0])->toContain(['text' => 'Settings › Security', 'bold' => true]);
    expect(json_encode($blocks))->not->toContain('<');
});

it('serves help on the web, in the person’s language, for signed-in people', function () {
    $sofia = User::factory()->withRole(Role::Candidate)->create(['locale' => 'es']);

    $this->actingAs($sofia)->get('/help?q=examen')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('help/index')
        ->where('query', 'examen')
        ->where('results.0.slug', 'exam-prep')
        ->where('mine.0.slug', 'exam-prep')
        ->where('mine.0.title', 'Prepararse para el examen'));
    $this->actingAs($sofia)->get('/help/license-journey')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('help/show')->where('article.title', 'Su camino a la licencia')->has('article.blocks'));
    $this->actingAs($sofia)->get('/help/no-such-article')->assertNotFound();

    auth()->logout();
    $this->get('/help')->assertRedirect('/login');
});

it('serves help on the phone', function () {
    $james = User::factory()->withRole(Role::Agent)->create();

    $this->actingAs($james, 'sanctum')->getJson('/api/v1/help')->assertOk()
        ->assertJsonPath('data.mine.0.slug', 'today-and-contacts')
        ->assertJsonPath('data.results', null);
    $this->actingAs($james, 'sanctum')->getJson('/api/v1/help?q=documents')->assertOk()->assertJsonPath('data.results.0.slug', 'deals');
    $this->actingAs($james, 'sanctum')->getJson('/api/v1/help/deals')->assertOk()
        ->assertJsonPath('data.title', 'Deals and your calendar')
        ->assertJsonPath('data.blocks.0', ['type' => 'heading', 'text' => 'Deadlines'])
        ->assertJsonMissingPath('data.html');
    $this->actingAs($james, 'sanctum')->getJson('/api/v1/help/Robots.txt')->assertNotFound();
    $this->actingAs($james, 'sanctum')->getJson('/api/v1/help?q='.str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q');
});
