<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/**
 * The time zone a person's screen is in, for "today" on the website. The web
 * app writes the browser's zone to the `reos_tz` cookie; before it has, and
 * for anything that isn't a real zone, REOS uses Texas time (the pilot).
 */
final class PersonTimezone
{
    public const COOKIE = 'reos_tz';

    public const DEFAULT = 'America/Chicago';

    public static function of(Request $request): string
    {
        return self::valid($request->cookie(self::COOKIE)) ?? self::DEFAULT;
    }

    /**
     * A real zone in its current name, or null. Browsers still report some old names
     * ("Asia/Calcutta" in Chrome), which PHP's plain list leaves out, so India fell
     * back to Texas time (S23.6, B090).
     */
    public static function valid(mixed $zone): ?string
    {
        if (! is_string($zone) || $zone === '') {
            return null;
        }

        $zone = self::RENAMED[$zone] ?? $zone;

        if (in_array($zone, timezone_identifiers_list(), true)) {
            return $zone;
        }

        return in_array($zone, timezone_identifiers_list(\DateTimeZone::ALL_WITH_BC), true) ? $zone : null;
    }

    /** Old zone names browsers still send, and their current names. */
    private const RENAMED = [
        'Asia/Calcutta' => 'Asia/Kolkata',
        'Asia/Saigon' => 'Asia/Ho_Chi_Minh',
        'Asia/Katmandu' => 'Asia/Kathmandu',
        'Asia/Rangoon' => 'Asia/Yangon',
        'Asia/Dacca' => 'Asia/Dhaka',
        'Europe/Kiev' => 'Europe/Kyiv',
        'America/Buenos_Aires' => 'America/Argentina/Buenos_Aires',
        'Africa/Asmera' => 'Africa/Asmara',
        'Atlantic/Faeroe' => 'Atlantic/Faroe',
        'Pacific/Ponape' => 'Pacific/Pohnpei',
        'Pacific/Truk' => 'Pacific/Chuuk',
        'US/Central' => 'America/Chicago',
        'US/Eastern' => 'America/New_York',
        'US/Mountain' => 'America/Denver',
        'US/Pacific' => 'America/Los_Angeles',
    ];

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} Local midnight to the next. */
    public static function today(Request $request): array
    {
        $start = CarbonImmutable::now(self::of($request))->startOfDay();

        return [$start, $start->addDay()];
    }
}
