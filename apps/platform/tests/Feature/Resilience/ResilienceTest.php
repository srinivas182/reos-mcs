<?php

declare(strict_types=1);

use App\Models\BackupRun;
use App\Models\PlatformAlert;
use App\Models\User;
use App\Monitoring\PlatformAlerts;
use App\Notifications\PlatformAlertRaised;
use App\Resilience\DatabaseFingerprint;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/* Backups, restore drills, their alerts and the scheduler heartbeat (B19.3, ADR 0099). */

beforeEach(function () {
    $this->path = tempnam(sys_get_temp_dir(), 'reos-fp-');
});

afterEach(function () {
    @unlink($this->path);
});

describe('fingerprints and restore checks', function () {
    beforeEach(function () {
        // Fingerprints read PostgreSQL's catalogue; the pre-push hook runs on SQLite.
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Fingerprints need PostgreSQL.');
        }
    });

    it('records every table but the ones the running app always writes', function () {
        User::factory()->count(3)->create();
        $print = app(DatabaseFingerprint::class)->take();

        expect($print['tables']['users']['rows'])->toBe(3)
            ->and($print['tables']['users']['max_id'])->toBe(User::query()->max('id'))
            ->and($print['tables']['users']['latest'])->not->toBeNull()
            ->and($print['migrations'])->toBeGreaterThan(100)
            ->and($print['tables'])->not->toHaveKeys(['cache', 'sessions', 'jobs', 'health_checks', 'backup_runs']);
    });

    it('passes a complete copy and names what a broken one is missing', function () {
        $users = User::factory()->count(3)->create();
        $this->artisan('reos:dr:fingerprint', ['--out' => $this->path])->assertSuccessful();

        $this->artisan('reos:dr:verify', ['fingerprint' => $this->path, '--exact' => true])
            ->expectsOutputToContain('Restore checked:')->assertSuccessful();

        // A newer copy is fine unless it must be exact.
        User::factory()->create();
        $this->artisan('reos:dr:verify', ['fingerprint' => $this->path])->assertSuccessful();
        $this->artisan('reos:dr:verify', ['fingerprint' => $this->path, '--exact' => true])->expectsOutputToContain('users: 4 rows, expected 3')->assertFailed();

        // Lost rows always fail.
        User::query()->whereKey([$users[0]->id, $users[1]->id])->delete();
        $this->artisan('reos:dr:verify', ['fingerprint' => $this->path])->expectsOutputToContain('users: 2 rows, expected 3')->assertFailed();
    });

    it('fails on a missing table, a lower id or fewer migrations', function () {
        $fingerprint = app(DatabaseFingerprint::class);
        $expected = ['taken_at' => '', 'database' => 'a', 'migrations' => 10, 'tables' => [
            'deals' => ['rows' => 5, 'max_id' => 9, 'latest' => null],
            'gone' => ['rows' => 1, 'max_id' => 1, 'latest' => null],
        ]];
        $actual = ['taken_at' => '', 'database' => 'b', 'migrations' => 9, 'tables' => [
            'deals' => ['rows' => 5, 'max_id' => 7, 'latest' => null],
        ]];

        expect($fingerprint->compare($expected, $actual))->toBe([
            'migrations: 9, expected 10',
            'deals: highest id 7, expected 9',
            'gone: missing',
        ]);
    });

    it('refuses a file that isn’t a fingerprint', function () {
        file_put_contents($this->path, '{"nope": true}');
        $this->artisan('reos:dr:verify', ['fingerprint' => $this->path])->expectsOutputToContain('isn\'t a fingerprint')->assertFailed();
    });
});

describe('backup runs', function () {
    it('records a drill with its recovery time and data loss', function () {
        $this->artisan('reos:backup:record', ['kind' => 'drill', '--started' => '2026-11-29T10:00:00Z', '--size' => '2048', '--location' => 'local:reos_drill', '--detail' => '{"rto_seconds": 412, "rpo_seconds": 60}'])
            ->assertSuccessful();

        $run = BackupRun::lastGood('drill');
        expect($run?->detail)->toBe(['rto_seconds' => 412, 'rpo_seconds' => 60])
            ->and($run?->size_bytes)->toBe(2048)
            ->and($run?->started_at->toIso8601String())->toBe('2026-11-29T10:00:00+00:00');

        $this->artisan('reos:backup:record', ['kind' => 'database', '--failed' => true])->assertSuccessful();
        expect(BackupRun::lastGood('database'))->toBeNull();
    });

    it('refuses an unknown kind or detail that isn’t JSON', function () {
        $this->artisan('reos:backup:record', ['kind' => 'tapes'])->assertFailed();
        $this->artisan('reos:backup:record', ['kind' => 'drill', '--detail' => 'fast'])->assertFailed();
        expect(BackupRun::query()->count())->toBe(0);
    });
});

describe('alerts', function () {
    beforeEach(function () {
        Notification::fake();
        $this->ops = User::factory()->superAdmin()->create();
    });

    it('opens a backup alert where backups run and none is recent, and closes it after one', function () {
        $alerts = app(PlatformAlerts::class);

        // Developer machines and previews don't back up: no alert.
        expect($alerts->evaluate()['opened'])->toBe(0);

        config(['reos.backups.expected' => true]);
        BackupRun::query()->create(['kind' => 'database', 'ok' => true, 'started_at' => now()->subHours(30), 'finished_at' => now()->subHours(30)]);
        expect($alerts->evaluate()['opened'])->toBe(1);
        $alert = PlatformAlert::query()->where('kind', 'backup')->sole();
        expect($alert->detail)->toBe('26');
        Notification::assertSentTo($this->ops, PlatformAlertRaised::class, fn (PlatformAlertRaised $n) => $n->inbox($this->ops)['title'] === 'No good database backup in the last 26 hours');

        $this->artisan('reos:backup:record', ['kind' => 'database', '--location' => 'rds:reos-prod-2026-11-29'])->assertSuccessful();
        expect($alerts->evaluate()['resolved'])->toBe(1);
    });

    it('opens a failed-jobs alert above 25 in an hour', function () {
        $fail = fn (int $count, int $minutesAgo) => DB::table('failed_jobs')->insert(array_map(static fn () => [
            'uuid' => (string) Str::uuid(), 'connection' => 'redis', 'queue' => 'default', 'payload' => '{}', 'exception' => 'x', 'failed_at' => now()->subMinutes($minutesAgo),
        ], range(1, $count)));

        $fail(20, 90);
        $fail(25, 10);
        expect(app(PlatformAlerts::class)->evaluate()['opened'])->toBe(0);

        $fail(1, 5);
        app(PlatformAlerts::class)->evaluate();
        expect(PlatformAlert::query()->where('kind', 'failed_jobs')->sole()->detail)->toBe('26');
    });
});

describe('scheduler heartbeat', function () {
    it('answers 200 while the minute health check runs and 503 once it stops', function () {
        $this->getJson('/api/v1/health/scheduler')->assertStatus(503)->assertExactJson(['status' => 'stale', 'checked_at' => null]);

        DB::table('health_checks')->insert(['checked_at' => now()->subMinute(), 'ok' => true, 'parts' => '{}']);
        $this->getJson('/api/v1/health/scheduler')->assertOk()->assertJsonPath('status', 'ok');

        $this->travelTo(CarbonImmutable::now()->addMinutes(3));
        $this->getJson('/api/v1/health/scheduler')->assertStatus(503)->assertJsonPath('status', 'stale');
    });
});
