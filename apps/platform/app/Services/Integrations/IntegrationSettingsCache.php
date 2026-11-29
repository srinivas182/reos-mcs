<?php

declare(strict_types=1);

namespace App\Services\Integrations;

use App\Models\IntegrationSetting;
use Illuminate\Database\Eloquent\Collection;

/**
 * Every integration's run settings, read once per request or job (A19.1).
 * Screens that show many tools asked for each one separately (up to 160
 * queries). Any save or delete of a setting drops the copy.
 */
final class IntegrationSettingsCache
{
    /** @var Collection<string, IntegrationSetting>|null */
    private ?Collection $settings = null;

    public function find(string $integrationId): ?IntegrationSetting
    {
        return $this->all()->get($integrationId);
    }

    /** @return Collection<string, IntegrationSetting> */
    public function all(): Collection
    {
        return $this->settings ??= IntegrationSetting::query()->get()->keyBy('integration_id');
    }

    public function flush(): void
    {
        $this->settings = null;
    }
}
