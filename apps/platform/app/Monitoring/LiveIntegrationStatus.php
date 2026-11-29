<?php

declare(strict_types=1);

namespace App\Monitoring;

use App\Catalogue\CatalogueStatus;
use App\Jobs\BroadcastIntegrationStatus;
use App\Models\CatalogueSetting;
use App\Models\IntegrationSetting;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Cache\Repository as Cache;

/**
 * Which tools are paused right now, for the apps (B18.2, ADR 0094;
 * S18 decision 4).
 *
 * A tool is paused when a super admin used the kill switch (catalogue
 * status Paused) or health checks paused it after repeated failures. Apps
 * read this list with a 30-second cache, and every change is pushed to
 * signed-in phones as a silent update, so a pause shows in under a minute
 * whether or not the app is open.
 *
 * @phpstan-type Live array{paused: list<string>, changed_at: string, ttl: int}
 */
final readonly class LiveIntegrationStatus
{
    public const TTL = 30;

    private const KEY = 'reos:integrations:live';

    public function __construct(private Cache $cache) {}

    /** @return Live */
    public function current(): array
    {
        /** @var Live */
        return $this->cache->remember(self::KEY, self::TTL, static fn (): array => [
            'paused' => self::compute(),
            'changed_at' => CarbonImmutable::now()->toIso8601String(),
            'ttl' => self::TTL,
        ]);
    }

    /** Settings changed: drop the cache and tell the phones when the paused list is different. */
    public function changed(): void
    {
        $before = $this->cache->get(self::KEY);
        $this->cache->forget(self::KEY);
        $now = $this->current();
        $was = is_array($before) && is_array($before['paused'] ?? null) ? $before['paused'] : null;

        if ($was !== $now['paused']) {
            BroadcastIntegrationStatus::dispatch($now['paused']);
        }
    }

    /** @return list<string> */
    private static function compute(): array
    {
        $paused = CatalogueSetting::query()->where('status', CatalogueStatus::Paused->value)->pluck('integration_id')
            ->merge(IntegrationSetting::query()->whereNotNull('paused_at')->pluck('integration_id'))
            ->map(static fn (mixed $id): string => is_string($id) ? $id : '')->filter()->unique()->sort()->values()->all();

        return array_values($paused);
    }
}
