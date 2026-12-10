<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Authorization\Role;
use App\Beta\ProblemReports;
use App\Console\Commands\CheckTenancy;
use App\Console\Commands\IndexCheck;
use App\Console\Commands\ReviewAccounts;
use App\Integrations\Catalogue;
use App\Integrations\IntegrationMode;
use App\Mobile\AppLinksCheck;
use App\Models\BackupRun;
use App\Models\Organisation;
use App\Models\PlatformAlert;
use App\Models\User;
use App\Services\Authorization\Memberships;
use App\Services\Integrations\IntegrationHub;
use App\Services\Tenancy\TenantDomains;
use App\Services\Tenancy\Tenants;
use App\Support\SearchIndexing;
use App\Tenancy\TenantStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;

/**
 * Go or no-go for launch, read from production itself (C20.3, ADR 0104).
 *
 * Each check says what it found and points to the runbook that fixes it.
 * A failed check is a no-go; a warning is for the go or no-go meeting to
 * decide. It reads only: nothing here changes production, sends anything
 * or calls a vendor.
 *
 * @phpstan-type Check array{area: string, check: string, result: 'pass'|'warn'|'fail', detail: string, runbook: string|null}
 */
final readonly class LaunchReadiness
{
    /** The weekly restore drill (docs/operations/dr-plan.md §5), with a day's grace. */
    public const DRILL_MAX_AGE_DAYS = 8;

    /** The region failover drill's targets (RTO 1 hour, RPO 5 minutes). */
    public const RTO_SECONDS = 3600;

    public const RPO_SECONDS = 300;

    /** On-call needs at least two people who can act in the back office. */
    public const MIN_SUPER_ADMINS = 2;

    public function __construct(
        private HealthChecks $health,
        private ProblemReports $problems,
        private Memberships $memberships,
        private Catalogue $catalogue,
        private IntegrationHub $hub,
        private Tenants $tenants,
        private TenantDomains $domains,
        private Migrator $migrator,
    ) {}

    /**
     * Every check, in the order the meeting reads them.
     *
     * @return list<Check>
     */
    public function checks(?string $pilotDir = null, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        return [
            ...$this->configuration(),
            ...$this->platform(),
            ...$this->backups($now),
            ...$this->people(),
            ...$this->beta(),
            ...$this->integrations(),
            ...$this->pilot($pilotDir),
        ];
    }

    /**
     * @param  list<Check>  $checks
     * @return array{go: bool, failed: int, warnings: int}
     */
    public static function verdict(array $checks): array
    {
        $failed = count(array_filter($checks, static fn (array $c): bool => $c['result'] === 'fail'));

        return ['go' => $failed === 0, 'failed' => $failed, 'warnings' => count(array_filter($checks, static fn (array $c): bool => $c['result'] === 'warn'))];
    }

    /** @return list<Check> */
    private function configuration(): array
    {
        $base = config()->string('reos.tenancy.base_domain');
        $url = config()->string('app.url');
        $host = (string) parse_url($url, PHP_URL_HOST);
        $mail = config()->string('mail.default');
        $queue = config()->string('queue.default');
        $cache = config()->string('cache.default');
        $links = app(AppLinksCheck::class)->run();

        return [
            self::check('Configuration', 'Production mode', config('app.env') === 'production' && ! config()->boolean('app.debug'), 'APP_ENV is '.config()->string('app.env').', debug '.(config()->boolean('app.debug') ? 'on' : 'off'), 'deploy-rollback'),
            self::check('Configuration', 'Address', str_starts_with($url, 'https://') && ($host === $base || str_ends_with($host, '.'.$base)), "APP_URL is {$url}; tenants are on {$base}", 'deploy-rollback'),
            self::check('Configuration', 'Secure cookies', config()->boolean('session.secure'), config()->boolean('session.secure') ? 'Session cookies are HTTPS only' : 'SESSION_SECURE_COOKIE is off', 'deploy-rollback'),
            self::check('Configuration', 'Email is sent', ! in_array($mail, ['log', 'array'], true), "Mail goes through {$mail}", 'integration'),
            self::check('Configuration', 'Queues', $queue === 'redis' ? 'pass' : ($queue === 'sync' ? 'fail' : 'warn'), "Jobs run on {$queue}".($queue === 'redis' ? '' : '; production uses redis'), 'queue'),
            self::check('Configuration', 'Cache', $cache === 'redis' ? 'pass' : ($cache === 'array' ? 'fail' : 'warn'), "Cache is {$cache}".($cache === 'redis' ? '' : '; production uses redis'), 'service'),
            // Search engines (ADR 0113): the live site must be open to them.
            self::check('Configuration', 'Search engines', SearchIndexing::allowed() ? 'pass' : 'warn', SearchIndexing::allowed() ? 'Search engines may index the site' : 'Search engines are told not to index the site (not production, a preview, or REOS_SEARCH_INDEXING=false)', 'deploy-rollback'),
            // Invite links open the app (C21.6): a warning until the store accounts' values are set.
            self::check('Configuration', 'App links', $links['result'], $links['result'] === 'pass' ? 'Invite links open the app on realpod.app and tenant addresses' : $links['notes'][0], 'deploy-rollback'),
        ];
    }

    /** @return list<Check> */
    private function platform(): array
    {
        $pending = $this->pendingMigrations();
        $latest = HealthChecks::latest();
        $scheduler = $this->health->schedulerRunning();
        $alerts = PlatformAlert::query()->whereNull('resolved_at')->orderBy('opened_at')->get();
        $isolation = DB::getDriverName() === 'pgsql' ? CheckTenancy::inspect()['problems'] : ['Production runs on PostgreSQL, where tenant isolation is enforced; this database is '.DB::getDriverName()];
        $indexes = IndexCheck::problems();

        return [
            self::check('Platform', 'Migrations', $pending === [] ? 'pass' : 'fail', $pending === [] ? 'None pending' : count($pending).' pending: '.implode(', ', array_slice($pending, 0, 3)), 'deploy-rollback'),
            self::check('Platform', 'Tenant isolation', $isolation === [], $isolation === [] ? 'Row-level security is forced on every tenant table (reos:tenancy:check)' : $isolation[0], 'service'),
            self::check('Platform', 'Indexes', $indexes === [], $indexes === [] ? 'Every foreign key has an index' : count($indexes).' missing: '.$indexes[0], 'service'),
            self::check('Platform', 'Scheduler', $scheduler['ok'], $scheduler['checked_at'] === null ? 'No health check has run' : 'Last health check '.$scheduler['checked_at']->diffForHumans(), 'scheduler'),
            self::check('Platform', 'Services', $latest !== null && $latest['ok'], $latest === null ? 'No health check yet' : ($latest['ok'] ? 'Database, cache, queue and storage answer' : 'Failing: '.implode(', ', array_keys(array_filter($latest['parts'], static fn (array $p): bool => ! $p['ok'])))), 'service'),
            self::check('Platform', 'Open alerts', $alerts->isEmpty(), $alerts->isEmpty() ? 'None' : $alerts->map(static fn (PlatformAlert $a): string => "{$a->kind}: {$a->subject}")->implode('; '), $alerts->isEmpty() ? null : str_replace('_', '-', (string) $alerts->first()->kind)),
        ];
    }

    /** @return list<Check> */
    private function backups(CarbonImmutable $now): array
    {
        $expected = config()->boolean('reos.backups.expected');
        $hours = config()->integer('reos.backups.max_age_hours');
        $age = static fn (?BackupRun $run): string => $run === null ? 'never' : $run->finished_at->diffForHumans();
        $database = BackupRun::lastGood('database');
        $files = BackupRun::lastGood('files');
        $drill = BackupRun::lastGood('drill');
        $failover = BackupRun::query()->where('kind', 'drill')->where('ok', true)->latest('finished_at')->get()->first(static function (BackupRun $run): bool {
            $rto = $run->detail['rto_seconds'] ?? null;
            $rpo = $run->detail['rpo_seconds'] ?? null;

            return is_int($rto) && is_int($rpo) && $rto <= self::RTO_SECONDS && $rpo <= self::RPO_SECONDS;
        });
        $fresh = static fn (?BackupRun $run): bool => $run !== null && $run->finished_at->greaterThan($now->subHours($hours));

        return [
            self::check('Backups', 'Backups expected', $expected, $expected ? 'REOS_BACKUPS_EXPECTED is on, so a missing backup raises an alert' : 'REOS_BACKUPS_EXPECTED is off', 'backup'),
            self::check('Backups', 'Database backup', $fresh($database), "Last good one {$age($database)} (within {$hours} hours)", 'backup'),
            self::check('Backups', 'Files backup', $fresh($files), "Last good one {$age($files)} (within {$hours} hours)", 'backup'),
            self::check('Backups', 'Restore drill', $drill !== null && $drill->finished_at->greaterThan($now->subDays(self::DRILL_MAX_AGE_DAYS)), "Last good one {$age($drill)} (weekly)", 'restore'),
            self::check('Backups', 'Region failover', $failover !== null, $failover === null ? 'No drill has met RTO 1 hour and RPO 5 minutes' : 'Met on '.$failover->finished_at->toDateString().' (RTO '.self::seconds($failover->detail['rto_seconds'] ?? 0).', RPO '.self::seconds($failover->detail['rpo_seconds'] ?? 0).')', 'region-failover'),
        ];
    }

    /** @return list<Check> */
    private function people(): array
    {
        $admins = $this->memberships->holders(Role::SuperAdmin);
        $ready = $admins->filter(static fn (User $u): bool => $u->two_factor_confirmed_at !== null && ! $u->sandbox)->count();
        $reviewers = User::query()->whereIn('email', array_map(ReviewAccounts::email(...), array_keys(ReviewAccounts::ACCOUNTS)))->get();
        $sandboxed = $reviewers->filter(static fn (User $u): bool => $u->sandbox)->count();
        $wanted = count(ReviewAccounts::ACCOUNTS);

        return [
            self::check('People', 'On-call super admins', $ready >= self::MIN_SUPER_ADMINS, "{$ready} with two-step (at least ".self::MIN_SUPER_ADMINS.')', 'on-call'),
            self::check('People', 'Store review accounts', $sandboxed === $wanted, "{$sandboxed} of {$wanted}, sandboxed (reos:review:accounts)", null),
        ];
    }

    /** @return list<Check> */
    private function beta(): array
    {
        $summary = $this->problems->summary();
        ['fixed' => $fixed, 'total' => $total] = $summary['ease'];

        return [
            self::check('Closed beta', 'Open blockers', $summary['open_blockers'] === 0, $summary['open_blockers'] === 0 ? 'None' : "{$summary['open_blockers']} open on the beta fix list", null),
            self::check('Closed beta', 'Top ease-of-use issues', $fixed === $total ? 'pass' : 'fail', "{$fixed} of {$total} fixed", null),
            self::check('Closed beta', 'Open reports', $summary['open'] === 0 ? 'pass' : 'warn', "{$summary['open']} open", null),
        ];
    }

    /**
     * Every integration the register says is on at launch is live, and
     * beta ones at least on their test system.
     *
     * @return list<Check>
     */
    private function integrations(): array
    {
        $notLive = [];
        $betaOff = [];

        foreach ($this->catalogue->all() as $definition) {
            $mode = $this->hub->mode($definition);
            if ($definition->launch === 'enabled' && $mode !== IntegrationMode::Live) {
                $notLive[] = "{$definition->name} ({$mode->value})";
            } elseif ($definition->launch === 'beta' && ! in_array($mode, [IntegrationMode::Live, IntegrationMode::Sandbox], true)) {
                $betaOff[] = "{$definition->name} ({$mode->value})";
            }
        }

        return [
            self::check('Integrations', 'On at launch', $notLive === [], $notLive === [] ? 'Every integration the register enables at launch is live' : count($notLive).' not live: '.implode(', ', array_slice($notLive, 0, 5)).(count($notLive) > 5 ? ', …' : ''), 'integration'),
            self::check('Integrations', 'In beta', $betaOff === [] ? 'pass' : 'warn', $betaOff === [] ? 'Beta integrations are on' : implode(', ', $betaOff), 'integration'),
        ];
    }

    /**
     * The pilot tenants in docs/pilot/tenants: there, active or on trial,
     * an admin who has accepted, and their own domain live when they have one.
     *
     * @return list<Check>
     */
    private function pilot(?string $dir): array
    {
        $files = $dir === null ? [] : array_values(array_filter(glob("{$dir}/*.json") ?: [], static fn (string $f): bool => ! str_ends_with($f, '.template.json')));

        if ($files === []) {
            return [self::check('Pilot', 'Pilot tenants', 'warn', 'No pilot tenant files found; pass --pilot=<folder>', null)];
        }

        $checks = [];
        foreach ($files as $file) {
            $spec = json_decode((string) file_get_contents($file), true);
            $name = is_array($spec) && is_string($spec['name'] ?? null) ? $spec['name'] : basename($file);
            $type = is_array($spec) && is_string($spec['type'] ?? null) ? $spec['type'] : '';
            $tenant = Organisation::query()->where('name', $name)->where('type', $type)->first();

            if ($tenant === null) {
                $checks[] = self::check('Pilot', $name, 'fail', 'Not provisioned (reos:tenants:provision)', null);

                continue;
            }

            $problems = [];
            if (! in_array($tenant->status, [TenantStatus::Active, TenantStatus::Trial], true)) {
                $problems[] = "status {$tenant->status->value}";
            }
            if ($this->tenants->owner($tenant) === null) {
                $problems[] = 'no admin has accepted their invitation';
            }
            $domain = $this->domains->of($tenant);
            if (is_array($spec) && is_string($spec['domain'] ?? null) && ($domain === null || ! $domain->live())) {
                $problems[] = 'its domain isn\'t live'.($domain === null ? '' : " ({$domain->status})");
            }

            $checks[] = self::check('Pilot', $name, $problems === [], $problems === [] ? "Ready at {$tenant->slug}.".config()->string('reos.tenancy.base_domain').($domain?->live() ? " and {$domain->hostname}" : '') : ucfirst(implode('; ', $problems)), null);
        }

        return $checks;
    }

    /** @return list<string> */
    private function pendingMigrations(): array
    {
        if (! $this->migrator->repositoryExists()) {
            return ['the migrations table'];
        }

        $files = $this->migrator->getMigrationFiles([database_path('migrations'), ...$this->migrator->paths()]);

        return array_values(array_diff(array_keys($files), $this->migrator->getRepository()->getRan()));
    }

    private static function seconds(mixed $seconds): string
    {
        $s = is_int($seconds) ? $seconds : 0;

        return $s >= 60 ? intdiv($s, 60).' min '.($s % 60).' s' : "{$s} s";
    }

    /**
     * @param  bool|'pass'|'warn'|'fail'  $result
     * @return Check
     */
    private static function check(string $area, string $check, bool|string $result, string $detail, ?string $runbook): array
    {
        return [
            'area' => $area,
            'check' => $check,
            'result' => is_bool($result) ? ($result ? 'pass' : 'fail') : $result,
            'detail' => $detail,
            // The on-call guide sits beside the runbooks.
            'runbook' => match ($runbook) {
                null => null,
                'on-call' => 'docs/operations/on-call.md',
                default => "docs/operations/runbooks/{$runbook}.md",
            },
        ];
    }
}
