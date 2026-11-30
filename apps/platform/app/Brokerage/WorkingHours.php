<?php

declare(strict_types=1);

namespace App\Brokerage;

use App\Models\Organisation;
use Carbon\CarbonImmutable;

/**
 * Working hours for the approvals fallback (A15.3): 8 AM to 6 PM, Monday to
 * Friday, in Texas. An item sent on Friday evening hasn't waited the
 * weekend.
 */
final class WorkingHours
{
    /** Texas Central: the default, and every brokerage's zone until it picks one. */
    public const TIMEZONE = 'America/Chicago';

    /**
     * The US zones a brokerage can work in (A21.3), with their label keys.
     * El Paso and Hudspeth County are on Mountain time.
     */
    public const ZONES = [
        'America/New_York' => 'eastern',
        'America/Chicago' => 'central',
        'America/Denver' => 'mountain',
        'America/Phoenix' => 'arizona',
        'America/Los_Angeles' => 'pacific',
        'America/Anchorage' => 'alaska',
        'Pacific/Honolulu' => 'hawaii',
    ];

    /** A brokerage's (or a team's brokerage's) time zone. */
    public static function zoneOf(?Organisation $organisation): string
    {
        if ($organisation === null) {
            return self::TIMEZONE;
        }

        $zone = $organisation->timezone ?? $organisation->parent?->timezone;

        return is_string($zone) && array_key_exists($zone, self::ZONES) ? $zone : self::TIMEZONE;
    }

    private const START = 8;

    private const END = 18;

    /** Working hours between two moments (whole and partial hours), 8 AM to 6 PM on weekdays in the zone. */
    public static function between(CarbonImmutable $from, CarbonImmutable $to, string $zone = self::TIMEZONE): float
    {
        $from = $from->setTimezone($zone);
        $to = $to->setTimezone($zone);

        if ($to->lessThanOrEqualTo($from)) {
            return 0.0;
        }

        $minutes = 0;
        $day = $from->startOfDay();

        // At most 60 days back: older items are overdue whatever the count.
        for ($i = 0; $i < 60 && $day->lessThan($to); $i++, $day = $day->addDay()) {
            if ($day->isWeekend()) {
                continue;
            }

            $open = $day->setTime(self::START, 0);
            $close = $day->setTime(self::END, 0);
            $start = $from->greaterThan($open) ? $from : $open;
            $end = $to->lessThan($close) ? $to : $close;

            if ($end->greaterThan($start)) {
                $minutes += (int) $start->diffInMinutes($end, true);
            }
        }

        return round($minutes / 60, 2);
    }
}
