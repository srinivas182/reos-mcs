<?php

declare(strict_types=1);

namespace App\Communities;

use App\Models\Community;
use App\Models\CommunityEvent;
use App\Models\CommunityMember;
use App\Models\CommunityPoint;
use App\Models\CommunityPost;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;

/**
 * Community points and leaderboards (B21.5, ADR 0109).
 *
 * Members earn points for taking part: a post that passes the check (up to
 * three a day count) and coming to an expert session. Each community has a
 * leaderboard for this month and all time. The owner doesn't earn, and a
 * member can leave the leaderboard and still earn.
 *
 * Points here are a score, never money: they can't be redeemed, moved or
 * paid out, so a provider-led community never gives agents anything of
 * value (RESPA §8). They're separate from REOS points (the ledger).
 *
 * @phpstan-type Leader array{rank: int, name: string, points: int, me: bool}
 * @phpstan-type Board array{month: list<Leader>, all_time: list<Leader>, me: array{month: int, all_time: int, rank: int|null, on_leaderboard: bool}|null, rules: array{post: int, posts_a_day: int, attended: int}}
 */
final readonly class CommunityPoints
{
    public const POST = 2;

    public const POSTS_A_DAY = 3;

    public const ATTENDED = 10;

    public const TOP = 10;

    /** A post that went up earns points, up to the day's limit. */
    public function posted(Community $community, CommunityPost $post): void
    {
        if ($community->owner_id === $post->author_id) {
            return;
        }

        $today = CarbonImmutable::now()->startOfDay();
        $earned = CommunityPoint::query()->where('community_id', $community->id)->where('user_id', $post->author_id)->where('reason', 'post')->where('created_at', '>=', $today)->count();

        if ($earned < self::POSTS_A_DAY) {
            $this->earn($community->id, $post->author_id, 'post', self::POST, "post:{$post->id}");
        }
    }

    /** A post taken down takes its points with it. */
    public function removed(CommunityPost $post): void
    {
        CommunityPoint::query()->where('community_id', $post->community_id)->where('reference', "post:{$post->id}")->delete();
    }

    /**
     * The host marked who came: they earn; anyone unmarked loses what they
     * earned for this session.
     *
     * @param  list<int>  $userIds
     */
    public function attended(CommunityEvent $event, array $userIds): void
    {
        $community = $event->community;
        $keep = [];

        foreach ($userIds as $id) {
            if ($id !== $community->owner_id) {
                $this->earn($community->id, $id, 'attended', self::ATTENDED, "session:{$event->id}:{$id}");
                $keep[] = "session:{$event->id}:{$id}";
            }
        }

        CommunityPoint::query()->where('community_id', $community->id)->where('reason', 'attended')->where('reference', 'like', "session:{$event->id}:%")->whereNotIn('reference', $keep)->delete();
    }

    /** @return Board */
    public function board(Community $community, User $viewer, ?CarbonImmutable $now = null): array
    {
        $month = ($now ?? CarbonImmutable::now())->startOfMonth();
        $member = CommunityMember::query()->where('community_id', $community->id)->where('user_id', $viewer->id)->whereNull('left_at')->first();
        $monthly = $this->ranking($community, $month);
        $mine = $member === null || $member->role === 'owner' ? null : [
            'month' => (int) CommunityPoint::query()->where('community_id', $community->id)->where('user_id', $viewer->id)->where('created_at', '>=', $month)->sum('points'),
            'all_time' => (int) CommunityPoint::query()->where('community_id', $community->id)->where('user_id', $viewer->id)->sum('points'),
            'rank' => null,
            'on_leaderboard' => $member->on_leaderboard,
        ];

        if ($mine !== null && $member->on_leaderboard) {
            foreach ($monthly as $i => $row) {
                if ($row['user_id'] === $viewer->id) {
                    $mine['rank'] = $i + 1;
                }
            }
        }

        /**
         * @param  list<array{user_id: int, name: string, points: int}>  $rows
         * @return list<Leader>
         */
        $top = static function (array $rows) use ($viewer): array {
            $out = [];

            foreach (array_slice($rows, 0, self::TOP) as $i => $row) {
                $out[] = ['rank' => $i + 1, 'name' => $row['name'], 'points' => $row['points'], 'me' => $row['user_id'] === $viewer->id];
            }

            return $out;
        };

        return [
            'month' => $top($monthly),
            'all_time' => $top($this->ranking($community, null)),
            'me' => $mine,
            'rules' => ['post' => self::POST, 'posts_a_day' => self::POSTS_A_DAY, 'attended' => self::ATTENDED],
        ];
    }

    /** A member shows on, or leaves, the leaderboard. */
    public function show(CommunityMember $member, bool $on): void
    {
        $member->forceFill(['on_leaderboard' => $on])->save();
    }

    /**
     * Members on the leaderboard with points, most first (ties by who got there first).
     *
     * @return list<array{user_id: int, name: string, points: int}>
     */
    private function ranking(Community $community, ?CarbonImmutable $since): array
    {
        $shown = CommunityMember::query()->where('community_id', $community->id)->whereNull('left_at')->where('role', 'member')->where('on_leaderboard', true)->select('user_id');
        $rows = CommunityPoint::query()->where('community_id', $community->id)->whereIn('user_id', $shown)
            ->when($since !== null, static fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('user_id')->selectRaw('user_id, sum(points) as total, max(id) as last')->orderByDesc('total')->orderBy('last')->limit(200)->get();
        $names = User::query()->whereKey($rows->pluck('user_id')->all())->pluck('name', 'id');
        $out = [];

        foreach ($rows as $row) {
            $id = is_numeric($row->getAttribute('user_id')) ? (int) $row->getAttribute('user_id') : 0;
            $total = $row->getAttribute('total');
            $out[] = ['user_id' => $id, 'name' => is_string($names[$id] ?? null) ? $names[$id] : '', 'points' => is_numeric($total) ? (int) $total : 0];
        }

        return $out;
    }

    private function earn(int $communityId, int $userId, string $reason, int $points, string $reference): void
    {
        try {
            CommunityPoint::query()->firstOrCreate(['community_id' => $communityId, 'reference' => $reference], ['user_id' => $userId, 'reason' => $reason, 'points' => $points]);
        } catch (UniqueConstraintViolationException) {
            // Counted already (two requests at once).
        }
    }
}
