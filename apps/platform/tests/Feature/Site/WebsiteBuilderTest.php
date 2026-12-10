<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Models\AuditEvent;
use App\Models\SitePage;
use App\Models\User;
use App\Site\DefaultSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * The website builder (S22, A22.2): super admins edit realpod.app's pages
 * as drafts, preview them and publish. Visitors never see a draft.
 */

beforeEach(function () {
    $this->ops = User::factory()->superAdmin()->create(['name' => 'Ops Srini']);
    $this->get('/admin/website')->assertRedirect();
    $this->actingAs($this->ops)->get('/admin/website')->assertOk();
    $this->home = SitePage::query()->where('slug', 'home')->sole();
});

/** The home page's sections with a new English and Spanish headline. */
function retitled(SitePage $page, string $en, string $es): array
{
    $blocks = $page->blocks;
    $blocks[0]['text']['en']['title'] = $en;
    $blocks[0]['text']['es']['title'] = $es;

    return $blocks;
}

it('lists every page of the website, ready to edit', function () {
    $this->actingAs($this->ops)->get('/admin/website')->assertInertia(fn (Assert $page) => $page
        ->component('admin/website/index')
        ->has('pages', count(DefaultSite::slugs()))
        ->where('pages.0.slug', 'home')
        ->where('pages.0.path', '/')
        ->where('pages.0.draft', false));

    $this->actingAs($this->ops)->get("/admin/website/pages/{$this->home->id}")->assertInertia(fn (Assert $page) => $page
        ->component('admin/website/edit')
        ->where('page.slug', 'home')
        ->has('schema', 11)
        ->where('options.tone', ['plain', 'blueprint', 'ink']));
});

it('keeps a draft from visitors until it is published (the done-when)', function () {
    $this->actingAs($this->ops)->put("/admin/website/pages/{$this->home->id}", [
        'title' => ['en' => 'RealPod', 'es' => 'RealPod'],
        'description' => ['en' => 'Real estate careers', 'es' => 'Carreras inmobiliarias'],
        'blocks' => retitled($this->home, 'Grow your Texas career.', 'Haga crecer su carrera en Texas.'),
    ])->assertRedirect()->assertSessionHasNoErrors();

    // Visitors still see the published headline; the preview shows the draft.
    auth()->logout();
    $this->get('/')->assertInertia(fn (Assert $page) => $page->where('blocks.0.text.en.title', 'Your whole real estate career, in one place.'));
    $this->actingAs($this->ops)->get("/admin/website/pages/{$this->home->id}/preview")->assertInertia(fn (Assert $page) => $page
        ->component('site/page')
        ->where('blocks.0.text.en.title', 'Grow your Texas career.')
        ->has('draftPreview.back'));

    $this->actingAs($this->ops)->post("/admin/website/pages/{$this->home->id}/publish")->assertRedirect();
    auth()->logout();

    $this->get('/')->assertInertia(fn (Assert $page) => $page
        ->missing('draftPreview')
        ->where('page.title.en', 'RealPod')
        ->where('blocks.0.text.en.title', 'Grow your Texas career.')
        ->where('blocks.0.text.es.title', 'Haga crecer su carrera en Texas.'));
    expect($this->home->refresh()->draft_blocks)->toBeNull()
        ->and(AuditEvent::query()->whereIn('action', ['site.draft_saved', 'site.page_published'])->where('subject_id', 'home')->pluck('action')->all())
        ->toBe(['site.draft_saved', 'site.page_published']);
});

it('refuses unsafe links and points at the field', function () {
    $blocks = $this->home->blocks;
    $blocks[0]['settings']['primary_href'] = 'javascript:alert(1)';

    $this->actingAs($this->ops)->from("/admin/website/pages/{$this->home->id}")->put("/admin/website/pages/{$this->home->id}", [
        'title' => ['en' => 'RealPod', 'es' => ''], 'description' => ['en' => '', 'es' => ''], 'blocks' => $blocks,
    ])->assertSessionHasErrors('blocks.0.settings.primary_href');

    expect($this->home->refresh()->draft_blocks)->toBeNull();
});

it('discards a draft, and resets a page to the default as a draft', function () {
    $blocks = retitled($this->home, 'Draft headline', 'Titular borrador');
    $this->actingAs($this->ops)->put("/admin/website/pages/{$this->home->id}", ['title' => $this->home->title, 'description' => $this->home->description, 'blocks' => $blocks]);
    $this->actingAs($this->ops)->delete("/admin/website/pages/{$this->home->id}/draft")->assertRedirect();
    expect($this->home->refresh()->draft_blocks)->toBeNull();

    // Publish an edit, then reset: the default comes back as a draft to review.
    $this->actingAs($this->ops)->put("/admin/website/pages/{$this->home->id}", ['title' => $this->home->title, 'description' => $this->home->description, 'blocks' => $blocks]);
    $this->actingAs($this->ops)->post("/admin/website/pages/{$this->home->id}/publish");
    $this->actingAs($this->ops)->post("/admin/website/pages/{$this->home->id}/reset")->assertRedirect();

    $home = $this->home->refresh();
    expect($home->blocks[0]['text']['en']['title'])->toBe('Draft headline')
        ->and($home->draft_blocks[0]['text']['en']['title'])->toBe('Your whole real estate career, in one place.');
});

it('is for super admins only', function () {
    $agent = User::factory()->withRole(Role::Agent)->withTwoFactor()->create();

    $this->actingAs($agent)->get('/admin/website')->assertForbidden();
    $this->actingAs($agent)->put("/admin/website/pages/{$this->home->id}", ['title' => ['en' => 'x'], 'description' => [], 'blocks' => []])->assertForbidden();
    $this->actingAs($agent)->get("/admin/website/pages/{$this->home->id}/preview")->assertForbidden();
});
