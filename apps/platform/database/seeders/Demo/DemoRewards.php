<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Billing\Ledger\Points;
use App\Models\DailyGoalDay;
use App\Models\Organisation;
use App\Models\PointsCampaign;
use App\Models\User;
use App\Rewards\DailyGoals;
use App\Rewards\PointRates;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Goals and rewards (A13.3a): Lone Star Realty runs "Double points on CE
 * this month" with a 50,000-point budget, and James Miller is on a
 * four-day streak of meeting his daily goals, with the points those days earned.
 */
final readonly class DemoRewards
{
    public function seed(): void
    {
        $lone = Organisation::query()->where('name', 'Lone Star Realty')->first();
        $linda = User::query()->where('email', 'linda.park@'.Personas::DOMAIN)->first();
        $james = User::query()->where('email', 'james.miller@'.Personas::DOMAIN)->first();

        if ($lone === null || $linda === null || $james === null || PointsCampaign::query()->where('organisation_id', $lone->id)->exists()) {
            return;
        }

        $today = CarbonImmutable::today('America/Chicago');
        PointsCampaign::query()->create([
            'uuid' => (string) Str::uuid7(), 'organisation_id' => $lone->id, 'title' => 'Double points on CE this month', 'goal' => 'ce_lesson', 'multiplier' => 2,
            'starts_on' => $today->startOfMonth()->toDateString(), 'ends_on' => $today->endOfMonth()->toDateString(), 'budget' => 50000, 'created_by' => $linda->id,
        ]);

        $rates = app(PointRates::class)->current();
        $points = app(Points::class);

        foreach (range(1, 4) as $back) {
            $day = $today->subDays($back)->toDateString();
            // The streak's days earned their points, as settling them would (S23.13, Usha 23).
            $earned = 0;

            // Only the goals James's mode has (no CE lesson goal), dated on their own day (S23.15, B344).
            // Grow: James is licensed over a year, which other demo data settles after this runs.
            $mode = 'grow';
            $goals = array_filter(app(DailyGoals::class)->targets($mode, $lone), static fn (int $n): bool => $n > 0);
            $keys = [...array_keys($goals), 'all_done'];

            foreach ($keys as $key) {
                $award = min($key === 'all_done' ? $rates['all_done'] : ($rates['points'][$key] ?? 0), max(0, $rates['daily_cap'] - $earned));

                if ($award > 0 && $points->award($james, $award, "goal:{$day}:{$key}")) {
                    $earned += $award;
                }
            }
            DB::table('ledger_entries')->where('reference_type', 'milestone')->where('reference_id', 'like', $james->id.":goal:{$day}:%")->update(['created_at' => $today->subDays($back)->setTime(19, 30)->utc()]);

            DailyGoalDay::query()->firstOrCreate(['user_id' => $james->id, 'day' => $day], [
                'mode' => $mode, 'met' => count($keys) - 1, 'total' => count($keys) - 1, 'points' => $earned, 'completed' => true,
                'goals' => array_map(static fn (string $key, int $target): array => ['key' => $key, 'done' => $target, 'target' => $target, 'met' => true], array_keys($goals), array_values($goals)),
            ]);
        }
    }
}
