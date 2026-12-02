<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Enums\OrganisationType;
use App\Integrations\Catalogue;
use App\Integrations\IntegrationMode;
use App\Models\BackupRun;
use App\Models\IntegrationSetting;
use App\Models\Organisation;
use App\Models\PlatformAlert;
use App\Models\ProblemReport;
use App\Models\User;
use App\Monitoring\LaunchReadiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

/* Go or no-go for launch, from production's own state (C20.3, ADR 0104). */

/** Production as it should be on launch day. */
function launchReady(): string
{
    Notification::fake();
    config([
        'app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://realpod.app', 'reos.tenancy.base_domain' => 'realpod.app',
        'session.secure' => true, 'mail.default' => 'ses', 'queue.default' => 'redis', 'reos.backups.expected' => true,
        // Tests have no Redis cache; a file cache is the closest that works here.
        'cache.default' => 'file',
        // Invite links open the app (C21.6): the store accounts' public values.
        'reos.mobile.apple_team_id' => 'A1B2C3D4E5', 'reos.mobile.android_sha256' => '14:6D:E9:83:C5:73:06:50:D8:EE:B9:95:2F:34:FC:64:16:A0:83:42:E6:1D:BE:A8:8A:04:96:B2:3F:CF:44:E5',
    ]);

    DB::table('health_checks')->insert(['checked_at' => now(), 'ok' => true, 'parts' => json_encode(['database' => ['ok' => true, 'ms' => 2]])]);
    foreach (['database', 'files'] as $kind) {
        BackupRun::query()->create(['kind' => $kind, 'ok' => true, 'started_at' => now()->subHours(3), 'finished_at' => now()->subHours(2)]);
    }
    BackupRun::query()->create(['kind' => 'drill', 'ok' => true, 'started_at' => now()->subDays(3), 'finished_at' => now()->subDays(3), 'detail' => ['rto_seconds' => 2580, 'rpo_seconds' => 140]]);

    User::factory()->count(2)->withRole(Role::SuperAdmin)->withTwoFactor()->create();
    test()->artisan('reos:review:accounts', ['--password' => 'review-password-2027'])->assertSuccessful();

    foreach (app(Catalogue::class)->all() as $definition) {
        $mode = match ($definition->launch) {
            'enabled' => IntegrationMode::Live,
            'beta' => IntegrationMode::Sandbox,
            default => null,
        };
        if ($mode !== null) {
            IntegrationSetting::query()->updateOrCreate(['integration_id' => $definition->id], ['mode' => $mode]);
        }
    }

    // One pilot tenant, with an admin who accepted.
    $tenant = Organisation::factory()->ofType(OrganisationType::School)->create(['name' => 'Texas Realty School', 'slug' => 'texas-realty-school']);
    User::factory()->withRole(Role::SchoolAdmin, $tenant)->create();
    $dir = storage_path('framework/testing/launch-'.bin2hex(random_bytes(4)));
    File::ensureDirectoryExists($dir);
    File::put("{$dir}/texas-realty-school.json", (string) json_encode(['name' => 'Texas Realty School', 'type' => 'school', 'plan' => 'school', 'states' => ['TX']]));
    File::put("{$dir}/brokerage.template.json", (string) json_encode(['name' => 'Example Realty', 'type' => 'brokerage']));

    return $dir;
}

/** @return array<string, array{result: string, detail: string}> */
function launchChecks(string $dir): array
{
    return collect(app(LaunchReadiness::class)->checks($dir))->keyBy('check')->all();
}

it('says GO when production is ready, with the warnings for the meeting', function () {
    if (DB::getDriverName() !== 'pgsql') {
        $this->markTestSkipped('Tenant isolation is checked on PostgreSQL.');
    }
    $dir = launchReady();

    $checks = launchChecks($dir);
    expect(collect($checks)->where('result', 'fail')->keys()->all())->toBe([])
        // Tests run on the array cache; production's is Redis.
        ->and($checks['Cache']['result'])->toBe('warn')
        ->and($checks['Texas Realty School']['detail'])->toBe('Ready at texas-realty-school.realpod.app')
        ->and($checks['Region failover']['detail'])->toContain('RTO 43 min 0 s, RPO 2 min 20 s')
        ->and($checks)->not->toHaveKey('Example Realty');

    $this->artisan('reos:launch:check', ['--pilot' => $dir])->expectsOutputToContain('GO (1 warnings for the meeting to accept)')->assertSuccessful();
});

it('says NO-GO for each thing that isn’t ready, pointing at its runbook', function () {
    $dir = launchReady();
    config(['app.debug' => true, 'app.url' => 'http://reos.test', 'mail.default' => 'log', 'queue.default' => 'sync']);
    BackupRun::query()->where('kind', 'database')->update(['finished_at' => now()->subHours(30)]);
    BackupRun::query()->where('kind', 'drill')->update(['detail' => ['rto_seconds' => 5400, 'rpo_seconds' => 140]]);
    PlatformAlert::query()->create(['kind' => 'failed_jobs', 'subject' => 'default', 'detail' => '31', 'opened_at' => now()]);
    (new ProblemReport)->forceFill(['uuid' => (string) Str::uuid(), 'user_id' => User::factory()->create()->id, 'kind' => 'broken', 'body' => 'The lesson video stops.', 'context' => [], 'severity' => 'blocker', 'status' => 'new'])->save();
    IntegrationSetting::query()->where('integration_id', collect(app(Catalogue::class)->all())->firstWhere('launch', 'enabled')?->id)->update(['mode' => IntegrationMode::Simulator]);
    Organisation::query()->create(['name' => 'Texas REALTORS®', 'type' => OrganisationType::Association, 'states' => ['TX']]);
    File::put("{$dir}/texas-realtors.json", (string) json_encode(['name' => 'Texas REALTORS®', 'type' => 'association', 'domain' => 'learn.texasrealtors.com']));
    File::put("{$dir}/gulf-coast.json", (string) json_encode(['name' => 'Gulf Coast REALTORS®', 'type' => 'association']));

    $checks = launchChecks($dir);
    foreach (['Production mode', 'Address', 'Email is sent', 'Queues', 'Database backup', 'Region failover', 'Open alerts', 'Open blockers', 'On at launch', 'Texas REALTORS®', 'Gulf Coast REALTORS®'] as $check) {
        expect($checks[$check]['result'])->toBe('fail', $check);
    }
    expect($checks['Open alerts'])->toMatchArray(['detail' => 'failed_jobs: default', 'runbook' => 'docs/operations/runbooks/failed-jobs.md'])
        ->and($checks['Texas REALTORS®']['detail'])->toBe("No admin has accepted their invitation; its domain isn't live")
        ->and($checks['Gulf Coast REALTORS®']['detail'])->toBe('Not provisioned (reos:tenants:provision)')
        ->and($checks['Open reports']['result'])->toBe('warn');

    $this->artisan('reos:launch:check', ['--pilot' => $dir, '--json' => true])->expectsOutputToContain('"go": false')->assertFailed();
});

it('needs two on-call super admins with two-step, and the store review accounts', function () {
    $dir = launchReady();
    User::query()->whereNotNull('two_factor_confirmed_at')->limit(1)->update(['two_factor_confirmed_at' => null]);
    User::query()->where('email', 'like', 'review.%')->limit(1)->update(['sandbox' => false]);

    $checks = launchChecks($dir);
    expect($checks['On-call super admins'])->toMatchArray(['result' => 'fail', 'detail' => '1 with two-step (at least 2)', 'runbook' => 'docs/operations/on-call.md'])
        ->and($checks['Store review accounts'])->toMatchArray(['result' => 'fail', 'detail' => '5 of 6, sandboxed (reos:review:accounts)']);
});

it('reads production without changing it', function () {
    $dir = launchReady();
    Notification::fake();
    $tables = ['organisations', 'users', 'backup_runs', 'platform_alerts', 'health_checks', 'integration_settings', 'audit_events', 'problem_reports'];
    $before = array_map(static fn (string $t): int => DB::table($t)->count(), $tables);

    app(LaunchReadiness::class)->checks($dir);

    expect(array_map(static fn (string $t): int => DB::table($t)->count(), $tables))->toBe($before);
    Notification::assertNothingSent();
});
