<?php

declare(strict_types=1);

namespace App\ProviderNetwork;

use App\Models\Conversation;
use App\Models\DealShare;
use App\Models\Message;
use App\Models\ProviderProfile;
use App\Models\ProviderRequest;
use App\Models\ProviderReview;
use App\Models\User;
use Carbon\CarbonImmutable;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * What a provider's profile and work bring them (B21.4, ADR 0108): results
 * over the last six months, from REOS's own records.
 *
 * - **Requests you sent:** how many, and how agents answered (yes, no, no
 *   answer). Pending ones count once they're answered or expire.
 * - **Agents who connected with you** from the directory.
 * - **Connections:** agents you work with now.
 * - **Your replies:** the median time to answer an agent's first message.
 * - **Files shared with you** (transaction coordinators) and **your rating**.
 *
 * Never referral fees, closings or anything paid per referral (RESPA §8;
 * the network's rules, B15.1): providers pay a flat fee for their profile,
 * and results never suggest otherwise.
 *
 * @phpstan-type Month array{month: string, sent: int, accepted: int, connected: int}
 * @phpstan-type Results array{since: string, totals: array{sent: int, accepted: int, declined: int, no_answer: int, waiting: int, connected: int, connections: int, files: int}, rate: int|null, reply_minutes: int|null, rating: array{average: float|null, count: int}, months: list<Month>}
 */
final readonly class ProviderResults
{
    public const MONTHS = 6;

    /** Replies are measured over this many days. */
    public const REPLY_DAYS = 90;

    /** @return Results */
    public function for(User $provider, ?CarbonImmutable $now = null): array
    {
        // Only a provider's own: someone without a provider profile has no results.
        if (! ProviderProfile::query()->where('user_id', $provider->id)->exists()) {
            throw new NotFoundHttpException;
        }

        $now ??= CarbonImmutable::now();
        $since = $now->startOfMonth()->subMonths(self::MONTHS - 1);
        $requests = ProviderRequest::query()->where('provider_id', $provider->id)->where('created_at', '>=', $since)->get(['status', 'initiated_by', 'expires_at', 'created_at']);
        $sent = $requests->where('initiated_by', ProviderRequest::BY_PROVIDER);
        $state = static fn (ProviderRequest $r): string => $r->state();

        $accepted = $sent->filter(static fn (ProviderRequest $r): bool => $state($r) === ProviderRequest::ACCEPTED)->count();
        $declined = $sent->filter(static fn (ProviderRequest $r): bool => $state($r) === ProviderRequest::DECLINED)->count();
        $noAnswer = $sent->filter(static fn (ProviderRequest $r): bool => $state($r) === ProviderRequest::EXPIRED)->count();
        $answered = $accepted + $declined + $noAnswer;

        $months = [];
        for ($i = 0; $i < self::MONTHS; $i++) {
            $start = $since->addMonths($i);
            $in = $requests->filter(static fn (ProviderRequest $r): bool => $r->created_at !== null && $r->created_at->greaterThanOrEqualTo($start) && $r->created_at->lessThan($start->addMonth()));
            $months[] = [
                'month' => $start->format('Y-m'),
                'sent' => $in->where('initiated_by', ProviderRequest::BY_PROVIDER)->count(),
                'accepted' => $in->where('initiated_by', ProviderRequest::BY_PROVIDER)->filter(static fn (ProviderRequest $r): bool => $state($r) === ProviderRequest::ACCEPTED)->count(),
                'connected' => $in->where('initiated_by', ProviderRequest::BY_AGENT)->count(),
            ];
        }

        $reviews = ProviderReview::query()->whereIn('provider_profile_id', ProviderProfile::query()->where('user_id', $provider->id)->select('id'))->where(static fn ($q) => $q->whereNull('moderation')->orWhere('moderation', '!=', 'removed'));
        $count = (clone $reviews)->count();
        $average = $count === 0 ? null : (clone $reviews)->avg('rating');

        return [
            'since' => $since->toDateString(),
            'totals' => [
                'sent' => $sent->count(),
                'accepted' => $accepted,
                'declined' => $declined,
                'no_answer' => $noAnswer,
                'waiting' => $sent->count() - $answered,
                'connected' => $requests->where('initiated_by', ProviderRequest::BY_AGENT)->count(),
                'connections' => ProviderRequest::query()->where('provider_id', $provider->id)->where('status', ProviderRequest::ACCEPTED)->distinct()->count('agent_id'),
                'files' => DealShare::query()->where('coordinator_id', $provider->id)->whereIn('status', ['active', 'ended'])->where('created_at', '>=', $since)->count(),
            ],
            // Of the requests agents answered, how many said yes.
            'rate' => $answered === 0 ? null : (int) round(100 * $accepted / $answered),
            'reply_minutes' => $this->replyMinutes($provider, $now),
            'rating' => ['average' => is_numeric($average) ? round((float) $average, 1) : null, 'count' => $count],
            'months' => $months,
        ];
    }

    /**
     * The median minutes from an agent's first message to the provider's
     * first answer, over recent two-person conversations. Null with none.
     */
    private function replyMinutes(User $provider, CarbonImmutable $now): ?int
    {
        $minutes = [];
        $conversations = Conversation::query()->where('kind', 'direct')->where('created_at', '>=', $now->subDays(self::REPLY_DAYS))
            ->whereHas('participants', static fn ($q) => $q->where('user_id', $provider->id))->latest('id')->limit(200)->pluck('id');

        foreach ($conversations as $id) {
            $messages = Message::query()->where('conversation_id', $id)->whereNull('deleted_at')->whereNotNull('user_id')->orderBy('id')->limit(50)->get(['user_id', 'created_at']);
            $asked = $messages->first(static fn (Message $m): bool => $m->user_id !== $provider->id);
            $answer = $asked === null ? null : $messages->first(static fn (Message $m): bool => $m->user_id === $provider->id && $m->created_at->greaterThanOrEqualTo($asked->created_at));

            if ($asked !== null && $answer !== null) {
                $minutes[] = (int) $asked->created_at->diffInMinutes($answer->created_at, true);
            }
        }

        if ($minutes === []) {
            return null;
        }

        sort($minutes);
        $middle = intdiv(count($minutes), 2);

        return count($minutes) % 2 === 1 ? $minutes[$middle] : intdiv($minutes[$middle - 1] + $minutes[$middle], 2);
    }
}
