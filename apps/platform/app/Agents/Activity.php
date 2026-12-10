<?php

declare(strict_types=1);

namespace App\Agents;

use App\Models\CalendarEvent;
use App\Models\CeCompletion;
use App\Models\Contact;
use App\Models\ContactActivity;
use App\Models\ContactNote;
use App\Models\SocialPost;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * An agent's own activity in a window, counted the same way everywhere:
 * the weekly scorecard (A11), pods and challenges (A13.2) and daily goals
 * and points (A13.3). Only the agent's own work counts; never anything
 * about choosing or recommending a service provider (RESPA).
 */
final class Activity
{
    public const METRICS = ['conversations', 'appointments', 'ce_hours', 'posts'];

    /** Calls, emails and texts logged with the agent's contacts, and notes they wrote. */
    public static function conversations(User $user, CarbonImmutable $from, CarbonImmutable $to): int
    {
        $contacts = Contact::query()->where('owner_type', 'user')->where('owner_id', $user->id)->select('id');

        return ContactActivity::query()->whereIn('contact_id', $contacts)->whereIn('kind', ['call', 'email', 'text'])->whereBetween('occurred_at', [$from->utc(), $to->utc()])->count()
            + ContactNote::query()->where('author_id', $user->id)->whereBetween('created_at', [$from->utc(), $to->utc()])->count();
    }

    /**
     * Conversations plus appointments for many agents at once (the broker's
     * oversight board): three queries for the whole list, not three each.
     *
     * @param  list<int>  $userIds
     * @return array<int, int> by user id; agents with none are left out
     */
    public static function workedMany(array $userIds, CarbonImmutable $from, CarbonImmutable $to): array
    {
        $worked = [];
        $add = static function (iterable $rows) use (&$worked): void {
            foreach ($rows as $row) {
                $id = is_numeric($row->who) ? (int) $row->who : 0;
                $worked[$id] = ($worked[$id] ?? 0) + (is_numeric($row->n) ? (int) $row->n : 0);
            }
        };

        $add(ContactActivity::query()->join('contacts', 'contacts.id', '=', 'contact_activities.contact_id')
            ->where('contacts.owner_type', 'user')->whereIn('contacts.owner_id', $userIds)
            ->whereIn('contact_activities.kind', ['call', 'email', 'text'])->whereBetween('contact_activities.occurred_at', [$from->utc(), $to->utc()])
            ->groupBy('contacts.owner_id')->selectRaw('contacts.owner_id as who, count(*) as n')->toBase()->get());
        $add(ContactNote::query()->whereIn('author_id', $userIds)->whereBetween('created_at', [$from->utc(), $to->utc()])
            ->groupBy('author_id')->selectRaw('author_id as who, count(*) as n')->toBase()->get());
        $add(CalendarEvent::query()->whereIn('user_id', $userIds)->whereIn('kind', ['appointment', 'showing'])->where('status', '!=', 'cancelled')
            ->whereBetween('starts_at', [$from->utc(), $to->utc()])->groupBy('user_id')->selectRaw('user_id as who, count(*) as n')->toBase()->get());

        return $worked;
    }

    public static function appointments(User $user, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return CalendarEvent::query()->where('user_id', $user->id)->whereIn('kind', ['appointment', 'showing'])->where('status', '!=', 'cancelled')
            ->whereBetween('starts_at', [$from->utc(), $to->utc()])->count();
    }

    public static function ceHours(User $user, CarbonImmutable $from, CarbonImmutable $to): float
    {
        return (float) CeCompletion::query()->where('user_id', $user->id)->whereBetween('completed_on', [$from->toDateString(), $to->subSecond()->toDateString()])->sum('hours');
    }

    public static function posts(User $user, CarbonImmutable $from, CarbonImmutable $to): int
    {
        return SocialPost::query()->where('user_id', $user->id)->whereNotNull('published_at')->whereBetween('published_at', [$from->utc(), $to->utc()])->count();
    }

    /** One metric's value in the window. */
    public static function value(string $metric, User $user, CarbonImmutable $from, CarbonImmutable $to): float
    {
        return match ($metric) {
            'conversations' => self::conversations($user, $from, $to),
            'appointments' => self::appointments($user, $from, $to),
            'ce_hours' => self::ceHours($user, $from, $to),
            'posts' => self::posts($user, $from, $to),
            default => 0,
        };
    }
}
