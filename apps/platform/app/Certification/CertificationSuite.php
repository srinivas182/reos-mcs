<?php

declare(strict_types=1);

namespace App\Certification;

use App\Connections\AcceptsDocuments;
use App\Connections\Calendar\CalendarDriver;
use App\Connections\Calendar\EventDraft;
use App\Connections\ConnectionStatus;
use App\Connections\ConnectorDriver;
use App\Connections\ConnectorRegistry;
use App\Connections\ConnectsWithApiKey;
use App\Connections\Crm\CrmDriver;
use App\Connections\Drivers\DocuSign\DocuSignDriver;
use App\Connections\Drivers\Dotloop\DotloopDriver;
use App\Connections\Drivers\FollowUpBoss\WebhookTarget;
use App\Connections\PublishesPosts;
use App\Connections\SendsForSignature;
use App\Connections\SimulatorSignature;
use App\Integrations\IntegrationMode;
use App\Models\CertificationRun;
use App\Models\Connection;
use App\Models\Deal;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Connections\ConnectionAuthorizer;
use App\Services\Integrations\IntegrationHub;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * The certification suite for an integration (B18.3, ADR 0095; S18
 * decision 5): connect, read, write back, webhooks and disconnect, run
 * through the connector's own driver.
 *
 * - **Simulator:** the whole suite against the simulator, inside a
 *   transaction that's rolled back, so nothing is left behind. CI runs it
 *   for every connector (`reos:integrations:certify --all`).
 * - **Sandbox or live:** against a pilot account already connected in that
 *   mode. Connect is a token refresh or account check, read is the same,
 *   write back runs only in a sandbox, and the pilot account is never
 *   disconnected.
 *
 * Each run keeps its evidence: every step's outcome and time, the driver,
 * the app version and the connection used. An integration is certified for
 * the pilot once a sandbox or live run passes and its partner review is
 * approved or not needed.
 *
 * @phpstan-type Step array{step: string, outcome: 'passed'|'failed'|'skipped', ms: int, detail: string|null}
 */
final readonly class CertificationSuite
{
    public const STEPS = ['connect', 'read', 'write', 'webhooks', 'disconnect'];

    public const LEVELS = ['simulator', 'sandbox', 'live'];

    /** Webhook formats each simulator signs the way its vendor does; the rest poll on a schedule. */
    private const WEBHOOKS = ['follow-up-boss' => 'simulator', 'google-calendar' => 'simulator', 'outlook-calendar' => 'simulator', 'dotloop' => 'dotloop', 'docusign' => 'docusign'];

    public function __construct(private ConnectorRegistry $registry, private AuditLogger $audit, private Tenancy $tenancy) {}

    /** @return list<string> Integrations the suite can run: every connector in the register. */
    public function certifiable(): array
    {
        return array_values(array_filter(ConnectorRegistry::ids(), fn (string $id): bool => $this->registry->definition($id) !== null));
    }

    /**
     * Runs the suite and keeps the evidence.
     *
     * @throws ValidationException
     */
    public function run(string $integrationId, string $level, ?User $actor, ?int $connectionId = null): CertificationRun
    {
        if (! in_array($integrationId, $this->certifiable(), true) || ! in_array($level, self::LEVELS, true)) {
            throw ValidationException::withMessages(['integration' => __('certification.errors.unknown')]);
        }

        $started = microtime(true);
        [$steps, $evidence] = $level === 'simulator'
            ? $this->simulator($integrationId, $actor)
            : $this->pilot($integrationId, $level, $connectionId);
        $passed = array_filter($steps, static fn (array $s): bool => $s['outcome'] === 'failed') === [];

        $run = CertificationRun::query()->create([
            'uuid' => (string) Str::uuid7(), 'integration_id' => $integrationId, 'level' => $level, 'status' => $passed ? 'passed' : 'failed', 'steps' => $steps,
            'evidence' => [...$evidence, 'version' => config('reos.version', 'dev'), 'ms' => (int) round((microtime(true) - $started) * 1000), 'at' => CarbonImmutable::now()->toIso8601String()],
            'run_by' => $actor?->id,
        ]);
        $this->audit->record('integration.certified', IntegrationHub::AUDIT_SUBJECT, $integrationId, ['level' => $level, 'status' => $run->status, 'run' => $run->uuid], $actor);

        return $run;
    }

    /** @return array{0: list<Step>, 1: array<string, mixed>} */
    private function simulator(string $integrationId, ?User $actor): array
    {
        $driver = $this->registry->driver($integrationId, IntegrationMode::Simulator);
        $steps = [];
        $counts = [];

        DB::beginTransaction();

        try {
            $this->tenancy->asPlatform(function () use ($driver, $integrationId, $actor, &$steps, &$counts): void {
                $owner = $actor ?? User::query()->firstOrFail();
                $connection = null;
                $token = '';

                $steps[] = $this->step('connect', function () use ($driver, $integrationId, $owner, &$connection, &$token): string {
                    if ($driver instanceof ConnectsWithApiKey) {
                        // A key and secret where the tool needs both (SkySlope), as people paste them.
                        $token = ConnectorRegistry::usesKeyAndSecret($integrationId) ? 'reos-certification-key:reos-certification-secret' : 'reos-certification-key';
                        $account = $driver->accountForKey($token);
                        $refresh = null;
                    } else {
                        // The real sign-in path with PKCE; the code is what the simulator's consent screen issues on Allow.
                        $verifier = Str::random(64);
                        $challenge = ConnectionAuthorizer::challenge($verifier);
                        $redirect = url("integrations/{$integrationId}/callback");
                        $url = $driver->authorizationUrl('cert-state', $challenge, $redirect);
                        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
                            throw new \RuntimeException('No sign-in link.');
                        }
                        $code = SimulatorSignature::seal(['account' => 'certification@realpod.app', 'challenge' => $challenge, 'redirect_uri' => $redirect]);
                        $tokens = $driver->exchangeCode($code, $verifier, $redirect);
                        $account = $driver->account($tokens);
                        $token = $tokens->accessToken;
                        $refresh = $tokens->refreshToken;
                    }
                    $connection = Connection::query()->create([
                        'integration_id' => $integrationId, 'owner_type' => 'user', 'owner_id' => $owner->id, 'connected_by' => $owner->id, 'mode' => IntegrationMode::Simulator,
                        'external_account_id' => $account->externalId, 'account_label' => $account->label, 'status' => ConnectionStatus::Active, 'access_token' => $token, 'refresh_token' => $refresh,
                    ]);

                    return $account->label ?? $account->externalId;
                });

                if (! $connection instanceof Connection) {
                    foreach (['read', 'write', 'webhooks', 'disconnect'] as $name) {
                        $steps[] = self::skip($name, 'certification.skip.noConnection');
                    }

                    return;
                }

                $ids = [];
                $steps[] = $this->step('read', function () use ($driver, $connection, $token, &$ids, &$counts): string {
                    foreach (array_keys($driver->streams()) as $stream) {
                        $page = $driver->fetch($connection, $token, $stream, null, CarbonImmutable::now()->subDays(30));
                        $counts[$stream] = count($page->records);
                        $ids[$stream] = array_values(array_filter(array_map(static fn (array $r): ?string => is_scalar($r['external_id'] ?? null) ? (string) $r['external_id'] : null, $page->records)));
                    }

                    return implode(', ', array_map(static fn (string $s, int $n): string => "{$s}: {$n}", array_keys($counts), $counts));
                });
                $steps[] = $this->write($driver, $connection, $token, $ids, $owner, true);
                $steps[] = $this->webhooks($integrationId, $driver, $connection);
                $steps[] = $this->step('disconnect', function () use ($driver, $connection, $token): string {
                    $driver->revoke($connection->refresh_token ?? $token);
                    foreach ($driver->streams() as $store) {
                        app($store)->forget($connection);
                    }
                    $connection->delete();

                    return 'revoked';
                });
            });
        } finally {
            DB::rollBack();
        }

        return [$steps, ['driver' => $driver::class, 'connection' => null, 'records' => $counts]];
    }

    /** @return array{0: list<Step>, 1: array<string, mixed>} */
    private function pilot(string $integrationId, string $level, ?int $connectionId): array
    {
        $mode = $level === 'live' ? IntegrationMode::Live : IntegrationMode::Sandbox;
        $connection = $connectionId === null ? null : $this->tenancy->asPlatform(static fn () => Connection::query()->where('integration_id', $integrationId)->where('mode', $mode->value)->find($connectionId));

        if (! $connection instanceof Connection) {
            throw ValidationException::withMessages(['connection' => __('certification.errors.connection', ['level' => $level])]);
        }

        $driver = $this->registry->driver($integrationId, $mode);
        $counts = [];
        $token = (string) $connection->access_token;
        $steps = [];
        $steps[] = $this->step('connect', function () use ($driver, $connection, &$token): string {
            if ($connection->refresh_token !== null && ! $driver instanceof ConnectsWithApiKey) {
                $tokens = $driver->refresh($connection->refresh_token);
                $token = $tokens->accessToken;
            }

            return (string) $connection->account_label;
        });
        $ids = [];
        $steps[] = $this->step('read', function () use ($driver, $connection, $token, &$counts, &$ids): string {
            foreach (array_keys($driver->streams()) as $stream) {
                $page = $driver->fetch($connection, $token, $stream, null, CarbonImmutable::now()->subDays(30));
                $counts[$stream] = count($page->records);
                $ids[$stream] = array_values(array_filter(array_map(static fn (array $r): ?string => is_scalar($r['external_id'] ?? null) ? (string) $r['external_id'] : null, $page->records)));
            }

            return implode(', ', array_map(static fn (string $s, int $n): string => "{$s}: {$n}", array_keys($counts), $counts));
        });
        $steps[] = $level === 'sandbox'
            ? $this->write($driver, $connection, $token, $ids, null, false)
            : self::skip('write', 'certification.skip.liveWrite');
        $steps[] = self::skip('webhooks', 'certification.skip.pilotWebhooks');
        $steps[] = self::skip('disconnect', 'certification.skip.pilotKept');

        return [$steps, ['driver' => $driver::class, 'connection' => $connection->id, 'account' => $connection->account_label, 'records' => $counts]];
    }

    /**
     * Writes back the way the connector does in the product, then tidies up where it can.
     *
     * @param  array<string, list<string>>  $ids
     * @return Step
     */
    private function write(ConnectorDriver $driver, Connection $connection, string $token, array $ids, ?User $owner, bool $simulated): array
    {
        $first = static fn (string ...$streams): ?string => collect($streams)->map(static fn (string $s): ?string => $ids[$s][0] ?? null)->filter()->first();

        return match (true) {
            $driver instanceof CrmDriver => ($person = $first('people', 'contacts', 'leads')) === null
                ? self::skip('write', 'certification.skip.noPerson')
                : $this->step('write', fn (): string => 'note '.$driver->createNote($connection, $token, $person, 'RealPod certification check. Safe to delete.')),
            $driver instanceof CalendarDriver => $this->step('write', function () use ($driver, $connection, $token): string {
                $calendar = $driver->calendars($connection, $token)[0]->id ?? throw new \RuntimeException('No calendar.');
                $start = CarbonImmutable::now()->addDay()->startOfHour();
                $event = $driver->insertEvent($connection, $token, $calendar, new EventDraft('RealPod certification check', $start, $start->addMinutes(15), false, null, 'Safe to delete.', [], false, 0, 'cert-'.Str::random(8)));
                $driver->deleteEvent($connection, $token, $calendar, is_string($event['id'] ?? null) ? $event['id'] : '');

                return 'event added and removed';
            }),
            $driver instanceof SendsForSignature => $this->step('write', function () use ($driver, $connection, $token, $owner): string {
                $id = $driver->draft($connection, $token, 'RealPod certification check', [['name' => 'certification.pdf', 'contents' => "%PDF-1.4\n%RealPod\n"]], [['name' => $owner->name ?? 'RealPod', 'email' => $owner->email ?? 'certification@realpod.app', 'routing_order' => 1]], null);
                $driver->envelope($connection, $token, $id);

                return 'draft envelope '.$id;
            }),
            $driver instanceof PublishesPosts => $simulated
                ? $this->step('write', function () use ($driver, $connection, $token): string {
                    $target = $driver->targets($connection, $token)[0] ?? throw new \RuntimeException('No page or profile to post to.');
                    // Video channels (YouTube Shorts, TikTok) post only video.
                    $media = in_array($connection->integration_id, ['youtube', 'tiktok'], true) ? [['url' => url('/certification/sample.mp4'), 'kind' => 'video']] : [];
                    $post = $driver->publish($connection, $token, $target, ['text' => 'RealPod certification check.', 'link' => null, 'media' => $media]);

                    return 'post '.$post['id'];
                })
                : self::skip('write', 'certification.skip.publicPost'),
            $driver instanceof AcceptsDocuments => $this->step('write', function () use ($driver, $connection, $token, $ids, $owner): string {
                $deal = Deal::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $owner->id ?? $connection->owner_id, 'source' => $connection->integration_id, 'connection_id' => $connection->id,
                    'external_id' => $ids['transactions'][0] ?? $ids['deals'][0] ?? $ids[array_key_first($ids) ?? ''][0] ?? 'cert', 'property' => 'RealPod certification', 'side' => 'sell', 'stage' => 'active', 'parties' => [], 'documents' => []]);

                return $driver->uploadDocument($connection, $token, $deal, 'certification.pdf', "%PDF-1.4\n%RealPod\n") ? 'document uploaded' : throw new \RuntimeException('Upload refused.');
            }),
            default => self::skip('write', 'certification.skip.readOnly'),
        };
    }

    /**
     * A delivery signed the vendor's way is accepted and names the connection; a forged one isn't.
     *
     * @return Step
     */
    private function webhooks(string $integrationId, ConnectorDriver $driver, Connection $connection): array
    {
        $format = self::WEBHOOKS[$integrationId] ?? null;

        if ($format === null) {
            return self::skip('webhooks', 'certification.skip.polls');
        }

        return $this->step('webhooks', function () use ($format, $driver, $connection): string {
            [$good, $forged] = match ($format) {
                'simulator' => self::simulatorDelivery($connection),
                'dotloop' => self::dotloopDelivery($connection),
                default => self::docusignDelivery($connection),
            };
            $delivery = $driver->verifyWebhook($good);

            if ($delivery === null || ! in_array($connection->id, $delivery->connectionIds, true)) {
                throw new \RuntimeException('A signed delivery was refused.');
            }
            if ($driver->verifyWebhook($forged) !== null) {
                throw new \RuntimeException('A forged delivery was accepted.');
            }

            return 'signed accepted, forged refused';
        });
    }

    /** @return array{0: Request, 1: Request} */
    private static function simulatorDelivery(Connection $connection): array
    {
        $body = (string) json_encode(['connection_id' => $connection->id, 'delivery_id' => 'cert-'.Str::random(8)]);
        $make = static fn (string $signature): Request => Request::create('/webhook', 'POST', [], [], [], ['HTTP_X_REOS_SIMULATOR_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], $body);

        return [$make(SimulatorSignature::sign($body)), $make('forged')];
    }

    /** @return array{0: Request, 1: Request} */
    private static function dotloopDelivery(Connection $connection): array
    {
        $body = (string) json_encode(['eventId' => 'cert-'.Str::random(8)]);
        $time = (string) time();
        $make = static fn (string $signature): Request => Request::create('/webhook?c='.urlencode(WebhookTarget::seal($connection->id, 'dotloop-webhook')), 'POST', [], [], [], [
            'HTTP_X_DOTLOOP_WEBHOOK_SIGNATURE' => $signature, 'HTTP_X_DOTLOOP_WEBHOOK_TIMESTAMP' => $time, 'CONTENT_TYPE' => 'application/json',
        ], $body);

        return [$make(hash_hmac('sha1', $time.'.'.$body, DotloopDriver::signingKey($connection->id))), $make('forged')];
    }

    /** @return array{0: Request, 1: Request} */
    private static function docusignDelivery(Connection $connection): array
    {
        $body = (string) json_encode(['event' => 'envelope-sent', 'data' => ['envelopeId' => (string) Str::uuid()]]);
        $make = static fn (string $target): Request => Request::create('/webhook?c='.urlencode($target), 'POST', [], [], [], ['CONTENT_TYPE' => 'application/json'], $body);

        return [$make(WebhookTarget::seal($connection->id, DocuSignDriver::PURPOSE)), $make('forged')];
    }

    /** @return Step */
    private static function skip(string $name, string $key): array
    {
        $why = __($key);

        return ['step' => $name, 'outcome' => 'skipped', 'ms' => 0, 'detail' => is_string($why) ? $why : $key];
    }

    /**
     * @param  callable(): string  $work
     * @return Step
     */
    private function step(string $name, callable $work): array
    {
        $started = microtime(true);

        try {
            $detail = $work();
            $outcome = 'passed';
        } catch (Throwable $e) {
            $detail = Str::limit($e->getMessage(), 300);
            $outcome = 'failed';
        }

        return ['step' => $name, 'outcome' => $outcome, 'ms' => (int) round((microtime(true) - $started) * 1000), 'detail' => $detail];
    }
}
