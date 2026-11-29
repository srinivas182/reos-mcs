<?php

declare(strict_types=1);

use App\Certification\CertificationSuite;
use App\Integrations\IntegrationMode;
use App\Models\AuditEvent;
use App\Models\CertificationRun;
use App\Models\Connection;
use App\Models\IntegrationReview;
use App\Models\IntegrationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* Integration certification (B18.3, ADR 0095). */

beforeEach(function () {
    $this->ops = User::factory()->superAdmin()->create(['name' => 'Ops Srini']);
});

it('passes every connector on its simulator, and leaves nothing behind (the done-when, in CI)', function () {
    $suite = app(CertificationSuite::class);
    $before = [Connection::query()->count(), DB::table('simulator_records')->count()];

    $this->artisan('reos:integrations:certify', ['--all' => true])->assertSuccessful();

    $runs = CertificationRun::query()->get();
    expect($runs)->toHaveCount(count($suite->certifiable()))
        ->and($runs->where('status', 'failed')->pluck('integration_id')->all())->toBe([])
        ->and($suite->certifiable())->toContain('follow-up-boss', 'skyslope', 'docusign', 'google-calendar', 'tiktok')
        ->and([Connection::query()->count(), DB::table('simulator_records')->count()])->toBe($before);

    $fub = $runs->firstWhere('integration_id', 'follow-up-boss');
    expect(array_column($fub->steps, 'outcome', 'step'))->toBe(['connect' => 'passed', 'read' => 'passed', 'write' => 'passed', 'webhooks' => 'passed', 'disconnect' => 'passed'])
        ->and($fub->evidence)->toHaveKeys(['driver', 'records', 'version', 'ms', 'at']);
    // Polling tools say so instead of pretending to have webhooks.
    expect(collect($runs->firstWhere('integration_id', 'lofty')->steps)->firstWhere('step', 'webhooks')['outcome'])->toBe('skipped');
});

it('needs a pilot account for sandbox and live', function () {
    expect(fn () => app(CertificationSuite::class)->run('follow-up-boss', 'sandbox', $this->ops))->toThrow(ValidationException::class)
        ->and(fn () => app(CertificationSuite::class)->run('not-a-tool', 'simulator', $this->ops))->toThrow(ValidationException::class);
});

it('shows the board, runs a suite from the back office, and tracks the partner review to approval', function () {
    $admin = fn () => $this->actingAs($this->ops)->withSession(['auth.password_confirmed_at' => time()]);
    $admin()->post('/admin/integrations/follow-up-boss/certification', ['level' => 'simulator'])->assertRedirect();
    expect(CertificationRun::query()->sole())->status->toBe('passed')->run_by->toBe($this->ops->id)
        ->and(AuditEvent::query()->where('action', 'integration.certified')->sole()->properties['level'])->toBe('simulator');

    $admin()->get('/admin/integrations/certification')->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/integrations/certification')
        ->where('rows', fn ($rows) => collect($rows)->firstWhere('id', 'follow-up-boss')['certified'] === 'simulator'));

    // A sandbox pass and the partner's approval: certified for the pilot (decision 5).
    IntegrationSetting::query()->updateOrCreate(['integration_id' => 'follow-up-boss'], ['mode' => IntegrationMode::Sandbox]);
    CertificationRun::query()->create(['uuid' => (string) Str::uuid7(), 'integration_id' => 'follow-up-boss', 'level' => 'sandbox', 'status' => 'passed', 'steps' => [], 'evidence' => [], 'run_by' => $this->ops->id]);
    $admin()->put('/admin/integrations/follow-up-boss/review', ['status' => 'approved', 'decided_on' => '2026-11-28', 'submitted_on' => '2026-11-30'])->assertSessionHasErrors('decided_on');
    $admin()->put('/admin/integrations/follow-up-boss/review', ['status' => 'approved', 'reference' => 'FUB-SYS-REOS', 'submitted_on' => '2026-11-02', 'decided_on' => '2026-11-20'])->assertRedirect();

    expect(IntegrationReview::query()->find('follow-up-boss'))->status->toBe('approved')->reference->toBe('FUB-SYS-REOS')
        ->and(AuditEvent::query()->where('action', 'integration.review_updated')->sole()->properties['after'])->toBe('approved');
    $admin()->get('/admin/integrations/certification')->assertInertia(fn (Assert $page) => $page
        ->where('rows', fn ($rows) => collect($rows)->firstWhere('id', 'follow-up-boss')['certified'] === 'pilot')
        ->where('totals.pilot', 1));

    $this->actingAs(User::factory()->create())->get('/admin/integrations/certification')->assertForbidden();
});
