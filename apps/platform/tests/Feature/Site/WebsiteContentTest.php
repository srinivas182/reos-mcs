<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Models\AuditEvent;
use App\Models\SiteLead;
use App\Models\SiteMedia;
use App\Models\SitePage;
use App\Models\SitePost;
use App\Models\User;
use App\Site\SitePosts;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * Website requests, images and the blog (S22, A22.3).
 */

beforeEach(function () {
    Storage::fake();
    $this->ops = User::factory()->superAdmin()->create(['name' => 'Ops Srini']);
    $this->agent = User::factory()->withRole(Role::Agent)->withTwoFactor()->create();
});

/** Uploads a photo with alt text and returns it. */
function uploadPhoto(object $test, int $width = 1600, int $height = 900): SiteMedia
{
    $test->actingAs($test->ops)->post('/admin/website/media', [
        'image' => UploadedFile::fake()->image('team.png', $width, $height),
        'alt' => ['en' => 'Agents meeting in a bright office', 'es' => 'Agentes reunidos en una oficina luminosa'],
    ])->assertSessionHasNoErrors();

    return SiteMedia::query()->latest('id')->firstOrFail();
}

describe('website requests', function () {
    it('moves a request from new to closed with a note (the done-when)', function () {
        $lead = SiteLead::query()->create(['topic' => 'demo', 'name' => 'Linda Park', 'email' => 'linda@example.com', 'message' => 'We would like a demo.', 'locale' => 'en', 'status' => 'new']);

        $this->actingAs($this->ops)->get('/admin/website/requests')->assertInertia(fn (Assert $page) => $page
            ->component('admin/website/requests')
            ->where('counts.new', 1)
            ->where('requests.0.name', 'Linda Park'));

        $this->actingAs($this->ops)->patch("/admin/website/requests/{$lead->id}", ['status' => 'closed', 'note' => 'Demo booked for Tuesday.'])->assertRedirect();

        expect($lead->refresh()->status)->toBe('closed')
            ->and($lead->note)->toBe('Demo booked for Tuesday.')
            ->and($lead->handled_by)->toBe($this->ops->id)
            ->and(AuditEvent::query()->where('action', 'site.lead_updated')->count())->toBe(1);
        $this->actingAs($this->ops)->get('/admin/website/requests?status=closed')->assertInertia(fn (Assert $page) => $page->has('requests', 1));
    });

    it('is for super admins only', function () {
        $this->actingAs($this->agent)->get('/admin/website/requests')->assertForbidden();
    });
});

describe('the media library', function () {
    it('re-draws an upload as WebP, keeps its alt text and serves it', function () {
        $media = uploadPhoto($this, 3000, 1500);

        expect($media->width)->toBe(2400)
            ->and($media->height)->toBe(1200)
            ->and($media->path)->toEndWith('.webp')
            ->and($media->alt['es'])->toBe('Agentes reunidos en una oficina luminosa');
        Storage::assertExists($media->path);

        $this->get("/site/media/{$media->id}")->assertOk()->assertHeader('Content-Type', 'image/webp');
    });

    it('refuses images too small, files that are not images and missing alt text', function () {
        $this->actingAs($this->ops)->post('/admin/website/media', ['image' => UploadedFile::fake()->image('small.png', 400, 300), 'alt' => ['en' => 'Small']])
            ->assertSessionHasErrors('image');
        $this->actingAs($this->ops)->post('/admin/website/media', ['image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'), 'alt' => ['en' => 'Notes']])
            ->assertSessionHasErrors('image');
        $this->actingAs($this->ops)->post('/admin/website/media', ['image' => UploadedFile::fake()->image('team.png', 1200, 800), 'alt' => ['en' => '']])
            ->assertSessionHasErrors('alt.en');

        expect(SiteMedia::query()->count())->toBe(0);
    });

    it('shows a photo in an opening section, and keeps a used photo from being removed (the done-when)', function () {
        $media = uploadPhoto($this);
        $this->actingAs($this->ops)->get('/admin/website');
        $home = SitePage::query()->where('slug', 'home')->sole();
        $blocks = $home->blocks;
        $blocks[0]['settings']['image'] = (string) $media->id;

        $this->actingAs($this->ops)->put("/admin/website/pages/{$home->id}", ['title' => $home->title, 'description' => $home->description, 'blocks' => $blocks])->assertSessionHasNoErrors();
        $this->actingAs($this->ops)->post("/admin/website/pages/{$home->id}/publish");
        auth()->logout();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->where('blocks.0.settings.image', (string) $media->id)
            ->where("media.{$media->id}.alt.en", 'Agents meeting in a bright office'));

        $this->actingAs($this->ops)->delete("/admin/website/media/{$media->id}")->assertSessionHasErrors('image');
        expect(SiteMedia::query()->whereKey($media->id)->exists())->toBeTrue();
    });

    it('removes an unused photo and can bring it back', function () {
        $media = uploadPhoto($this);

        $this->actingAs($this->ops)->delete("/admin/website/media/{$media->id}")->assertRedirect();
        expect(SiteMedia::query()->whereKey($media->id)->exists())->toBeFalse();
        $this->get("/site/media/{$media->id}")->assertNotFound();

        $this->actingAs($this->ops)->post("/admin/website/media/{$media->id}/restore")->assertRedirect();
        expect(SiteMedia::query()->whereKey($media->id)->exists())->toBeTrue();
    });

    it('refuses a section photo that is not in the library', function () {
        $this->actingAs($this->ops)->get('/admin/website');
        $home = SitePage::query()->where('slug', 'home')->sole();
        $blocks = $home->blocks;
        $blocks[0]['settings']['image'] = '99999';

        $this->actingAs($this->ops)->put("/admin/website/pages/{$home->id}", ['title' => $home->title, 'description' => $home->description, 'blocks' => $blocks])
            ->assertSessionHasErrors('blocks.0.settings.image');
    });
});

describe('the blog', function () {
    $post = fn (array $overrides = []): array => [
        'slug' => 'spring-market-update',
        'title' => ['en' => 'Spring market update', 'es' => 'Actualización del mercado de primavera'],
        'summary' => ['en' => 'What changed this spring.', 'es' => 'Qué cambió esta primavera.'],
        'body' => ['en' => "Prices held steady.\n\n## What it means\n\n- Fewer bidding wars\n- More time to decide <script>alert(1)</script>", 'es' => 'Los precios se mantuvieron.'],
        'cover_media_id' => null,
        'status' => 'published',
        'published_at' => null,
        ...$overrides,
    ];

    it('ships the starter guides as drafts, once', function () {
        expect(app(SitePosts::class)->installStarters())->toHaveCount(3);
        SitePost::query()->where('slug', 'fair-housing-ad-checklist')->firstOrFail()->delete();

        expect(app(SitePosts::class)->installStarters())->toBe([])
            ->and(SitePost::query()->where('status', 'draft')->count())->toBe(2);
        $this->get('/blog')->assertOk()->assertInertia(fn (Assert $page) => $page->component('site/blog')->has('posts', 0));
        $this->get('/blog/texas-license-steps')->assertNotFound();
    });

    it('publishes a post to the blog and the sitemap, and keeps drafts and future posts off (the done-when)', function () use ($post) {
        $this->actingAs($this->ops)->post('/admin/website/posts', $post())->assertRedirect();
        $this->actingAs($this->ops)->post('/admin/website/posts', $post(['slug' => 'draft-notes', 'status' => 'draft']));
        $this->actingAs($this->ops)->post('/admin/website/posts', $post(['slug' => 'next-month', 'published_at' => now()->addMonth()->toDateTimeString()]));
        auth()->logout();

        $this->get('/blog')->assertInertia(fn (Assert $page) => $page->has('posts', 1)->where('posts.0.slug', 'spring-market-update'));
        $this->get('/blog/spring-market-update')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('site/post')
            ->where('post.title.es', 'Actualización del mercado de primavera')
            ->where('post.body.en', "Prices held steady.\n\n## What it means\n\n- Fewer bidding wars\n- More time to decide alert(1)"));
        $this->get('/blog/draft-notes')->assertNotFound();
        $this->get('/blog/next-month')->assertNotFound();
        $this->get('/sitemap.xml')->assertSee(url('/blog/spring-market-update'), false)->assertDontSee('draft-notes', false);

        expect(AuditEvent::query()->where('action', 'site.post_published')->count())->toBe(2);
    });

    it('checks the web address', function () use ($post) {
        $this->actingAs($this->ops)->post('/admin/website/posts', $post());
        $this->actingAs($this->ops)->post('/admin/website/posts', $post())->assertSessionHasErrors('slug');
        $this->actingAs($this->ops)->post('/admin/website/posts', $post(['slug' => 'Bad Slug!']))->assertSessionHasErrors('slug');
    });

    it('removes a post and can bring it back', function () use ($post) {
        $this->actingAs($this->ops)->post('/admin/website/posts', $post());
        $saved = SitePost::query()->sole();

        $this->actingAs($this->ops)->delete("/admin/website/posts/{$saved->id}")->assertRedirect('/admin/website/posts');
        $this->get('/blog/spring-market-update')->assertNotFound();
        $this->actingAs($this->ops)->post("/admin/website/posts/{$saved->id}/restore")->assertRedirect();
        $this->get('/blog/spring-market-update')->assertOk();
    });

    it('is for super admins only', function () use ($post) {
        $this->actingAs($this->agent)->get('/admin/website/posts')->assertForbidden();
        $this->actingAs($this->agent)->post('/admin/website/posts', $post())->assertForbidden();
        $this->actingAs($this->agent)->post('/admin/website/media', [])->assertForbidden();
    });
});
