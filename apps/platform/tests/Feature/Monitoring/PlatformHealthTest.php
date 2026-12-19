<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Connections\ConnectorRegistry;
use App\Integrations\IntegrationMode;
use App\Jobs\BroadcastIntegrationStatus;
use App\Models\PlatformAlert;
use App\Models\PushDevice;
use App\Models\User;
use App\Monitoring\PlatformAlerts;
use App\Notifications\Centre\Push\SimulatorPushSender;
use App\Notifications\PlatformAlertRaised;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* Platform health, paused tools reaching the apps, and alerts (B18.2, ADR 0094). */

beforeEach(function () {
    $this->ops = User::factory()->superAdmin()->create(['name' => 'Ops Srini']);
    $this->james = User::factory()->withRole(Role::Agent)->create(['name' => 'James Miller']);
});

function healthRow(bool $database, int $minutesAgo): void
{
    DB::table('health_checks')->insert(['checked_at' => now()->subMinutes($minutesAgo), 'ok' => $database, 'parts' => json_encode([
        'database' => ['ok' => $database, 'ms' => 3], 'cache' => ['ok' => true, 'ms' => 1], 'queue' => ['ok' => true, 'ms' => 1], 'storage' => ['ok' => true, 'ms' => 9],
    ])]);
}

it('shows a pause in the apps in under a minute (the done-when)', function () {
    Queue::fake([BroadcastIntegrationStatus::class]);
    $this->actingAs($this->james, 'sanctum')->getJson('/api/v1/integrations/live')->assertOk()->assertJsonPath('data.paused', [])->assertJsonPath('data.ttl', 30);

    $this->actingAs($this->ops)->withSession(['auth.password_confirmed_at' => time()])->put('/admin/integrations/google-calendar/pause', ['paused' => true])->assertRedirect();

    // The cache is dropped at once, and phones get a silent update.
    $this->actingAs($this->james, 'sanctum')->getJson('/api/v1/integrations/live')->assertOk()->assertJsonPath('data.paused', ['google-calendar']);
    Queue::assertPushed(BroadcastIntegrationStatus::class, fn (BroadcastIntegrationStatus $job) => $job->paused === ['google-calendar']);
    // Syncs and writes stop at once: the connector's run mode is Off while paused.
    expect(app(ConnectorRegistry::class)->mode('google-calendar'))->toBe(IntegrationMode::Off);
    $this->actingAs($this->james, 'sanctum')->getJson('/api/v1/catalogue')->assertOk();

    $this->actingAs($this->ops)->withSession(['auth.password_confirmed_at' => time()])->put('/admin/integrations/google-calendar/pause', ['paused' => false]);
    $this->actingAs($this->james, 'sanctum')->getJson('/api/v1/integrations/live')->assertJsonPath('data.paused', []);
    Queue::assertPushed(BroadcastIntegrationStatus::class, 2);
});

it('sends the update to every phone as a silent push', function () {
    PushDevice::query()->create(['user_id' => $this->james->id, 'token' => 'ExponentPushToken[jamesIphone0001]', 'platform' => 'ios', 'name' => "James's iPhone"]);

    app()->call([new BroadcastIntegrationStatus(['skyslope']), 'handle']);

    $sent = app(SimulatorPushSender::class)->outbox()[0] ?? null;
    expect($sent)->not->toBeNull()
        ->and($sent['data'])->toBe(['kind' => 'integrations', 'paused' => ['skyslope']])
        ->and($sent['_contentAvailable'] ?? false)->toBeTrue()
        ->and($sent)->not->toHaveKey('title');
});

it('shows services, queues, errors and integrations to super admins only', function () {
    healthRow(true, 1);
    DB::table('request_metrics')->insert(['minute' => now()->subMinutes(5)->startOfMinute(), 'requests' => 400, 'errors' => 2]);

    $this->actingAs($this->ops)->get('/admin/health')->assertOk()->assertInertia(fn (Assert $page) => $page->component('admin/health/index')
        ->where('health.services.ok', true)
        ->where('health.errors.requests', 400)
        ->where('health.errors.rate', 0.5)
        ->has('health.queues.waiting', 6)
        ->where('health.integrations.0.paused', null)
        ->where('health.live.ttl', 30));
    $this->actingAs($this->james)->get('/admin/health')->assertForbidden();
});

it('alerts super admins once when a service fails twice, and closes the alert when it recovers', function () {
    Notification::fake();
    healthRow(true, 3);
    healthRow(false, 2);
    expect(app(PlatformAlerts::class)->evaluate())->toBe(['opened' => 0, 'resolved' => 0]);

    healthRow(false, 1);
    expect(app(PlatformAlerts::class)->evaluate())->toBe(['opened' => 1, 'resolved' => 0])
        ->and(app(PlatformAlerts::class)->evaluate())->toBe(['opened' => 0, 'resolved' => 0]);
    Notification::assertSentToTimes($this->ops, PlatformAlertRaised::class, 1);
    expect(PlatformAlert::query()->sole())->kind->toBe('service')->subject->toBe('database');

    healthRow(true, 0);
    expect(app(PlatformAlerts::class)->evaluate())->toBe(['opened' => 0, 'resolved' => 1])
        ->and(PlatformAlert::query()->sole()->resolved_at)->not->toBeNull();
});

it('alerts on a high error rate and on a paused tool', function () {
    Notification::fake();
    Queue::fake([BroadcastIntegrationStatus::class]);
    DB::table('request_metrics')->insert(['minute' => now()->subMinutes(3)->startOfMinute(), 'requests' => 200, 'errors' => 30]);
    $this->actingAs($this->ops)->withSession(['auth.password_confirmed_at' => time()])->put('/admin/integrations/google-calendar/pause', ['paused' => true]);

    app(PlatformAlerts::class)->evaluate();

    expect(PlatformAlert::query()->orderBy('kind')->get(['kind', 'subject', 'detail'])->toArray())->toBe([
        ['kind' => 'errors', 'subject' => 'requests', 'detail' => '15%'],
        ['kind' => 'integration', 'subject' => 'google-calendar', 'detail' => null],
    ]);
    $this->actingAs($this->ops)->get('/admin/health')->assertInertia(fn (Assert $page) => $page->has('health.alerts', 2)->where('health.live.paused', ['google-calendar']));
});

// S23.13, B314: failed jobs are listed with what went wrong, and can go back on their queue.
it('lists failed jobs and retries one', function () {
    $uuid = (string) Str::uuid();
    DB::table('failed_jobs')->insert(['uuid' => $uuid, 'connection' => 'database', 'queue' => 'content', 'payload' => json_encode(['displayName' => 'App\\Jobs\\ReviewContract', 'job' => 'Illuminate\\Queue\\CallQueuedHandler@call', 'data' => []]),
        'exception' => "RuntimeException: The PDF has no text\n#0 trace", 'failed_at' => now()]);

    $this->actingAs($this->ops)->get('/admin/health')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('health.queues.failed', 1)
        ->where('health.queues.failed_jobs.0.job', 'ReviewContract')
        ->where('health.queues.failed_jobs.0.error', 'RuntimeException: The PDF has no text'));

    $this->actingAs($this->ops)->post("/admin/health/failed-jobs/{$uuid}/retry")->assertRedirect();
    expect(DB::table('failed_jobs')->count())->toBe(0);
    $this->actingAs($this->james)->post("/admin/health/failed-jobs/{$uuid}/retry")->assertForbidden();
});
