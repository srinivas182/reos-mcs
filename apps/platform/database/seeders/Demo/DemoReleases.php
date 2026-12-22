<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Enums\OrganisationType;
use App\Features\FlagCatalogue;
use App\Features\RolloutStage;
use App\Models\FeatureFlag;
use App\Models\Organisation;
use App\Models\Release;
use Illuminate\Support\Facades\DB;

/**
 * Features and releases as on screen 70 (A6.2): Messages tried by Lone Star
 * Realty, Video rooms tried by Lone Star Realty and Texas Realty School
 * (B6.3), a release with notes per role, and a week of uses for the error
 * column.
 */
final readonly class DemoReleases
{
    public function seed(): void
    {
        foreach (FlagCatalogue::FLAGS as $key => $flag) {
            FeatureFlag::query()->firstOrCreate(['key' => $key], [
                'name' => $flag['name'], 'description' => $flag['description'], 'owner' => $flag['owner'],
                'tenant_feature' => $flag['tenant'], 'stage' => $flag['stage'], 'stage_changed_at' => now()->subDays(6),
            ]);
        }

        // Every demo organisation (S23.1): the preview is a demo of the whole product,
        // so messages, video rooms, the provider network, recruiting and the
        // notification centre are on for all of them, for every role that has them.
        $tenants = Organisation::query()->where('type', '!=', OrganisationType::Platform->value)->orderBy('id')->pluck('id')->all();

        FeatureFlag::query()->where('key', 'messages')->update([
            'stage' => RolloutStage::Tenants->value,
            'tenant_ids' => json_encode(array_values(array_filter($tenants, is_int(...))), JSON_THROW_ON_ERROR),
            'roles' => json_encode(['agent', 'broker', 'mentor', 'instructor', 'candidate', 'school_admin', 'provider', 'association_admin'], JSON_THROW_ON_ERROR),
            'stage_changed_at' => now()->subDays(3),
        ]);

        foreach (['video_rooms', 'provider_network', 'recruiting_agents', 'notification_centre'] as $key) {
            FeatureFlag::query()->where('key', $key)->update([
                'stage' => RolloutStage::Tenants->value,
                'tenant_ids' => json_encode(array_values(array_filter($tenants, is_int(...))), JSON_THROW_ON_ERROR),
                'stage_changed_at' => now()->subDays(1),
            ]);
        }

        // Each feature its own believable traffic, and the notification center too (S23.15, B377).
        $traffic = ['messages' => [9, 0], 'spanish_ui' => [55, 0], 'virtual_broker' => [23, 12], 'notification_centre' => [31, 0], 'video_rooms' => [6, 24], 'provider_network' => [4, 0]];
        $flags = FeatureFlag::query()->whereIn('key', array_keys($traffic))->pluck('id', 'key');

        foreach ($traffic as $key => [$uses, $errorEvery]) {
            $id = $flags[$key] ?? null;

            if ($id === null) {
                continue;
            }

            for ($hour = 1; $hour <= 48; $hour++) {
                DB::table('feature_flag_metrics')->updateOrInsert(
                    ['feature_flag_id' => $id, 'minute' => now()->subHours($hour)->startOfMinute()->toDateTimeString()],
                    ['uses' => $uses + ($hour * 7 + strlen($key)) % 5, 'errors' => $errorEvery > 0 && $hour % $errorEvery === 0 ? 1 : 0],
                );
            }
        }

        Release::query()->firstOrCreate(['version' => '6.1.0'], [
            'released_on' => now()->subDays(2)->toDateString(),
            'published_at' => now()->subDays(2),
            'notes' => [
                'agent' => 'Brokerages and schools can now sign up and pay on realpod.app, and your calendar shows on Today.',
                'broker' => 'You can start a new brokerage on realpod.app and pay on the web; its agents join with your link.',
                'school_admin' => 'Your school can sign up and pay on realpod.app. Sales and payouts show what each course earns.',
                'super_admin' => 'Platform overview, provider categories and AI and credits are live in the back office.',
            ],
            'flags' => null,
        ]);
    }
}
