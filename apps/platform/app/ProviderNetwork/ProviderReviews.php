<?php

declare(strict_types=1);

namespace App\ProviderNetwork;

use App\Models\ProviderProfile;
use App\Models\ProviderReview;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Tenancy\Tenancy;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A provider's own reviews (B18.1a, provider journey): what agents said,
 * and Report for one that breaks the rules. A reported review stays up
 * until REOS decides, so a provider can't hide criticism on their own.
 *
 * @phpstan-type Row array{id: string, rating: int, body: string|null, agent: string, at: string|null, reported: bool, decision: 'kept'|'removed'|null}
 */
final readonly class ProviderReviews
{
    public function __construct(private AuditLogger $audit, private Tenancy $tenancy) {}

    /** @return array{average: float|null, count: int, reviews: list<Row>} */
    public function mine(User $provider): array
    {
        $profile = $this->profile($provider);

        if ($profile === null) {
            return ['average' => null, 'count' => 0, 'reviews' => []];
        }

        $rows = $this->tenancy->asPlatform(static fn () => ProviderReview::query()->where('provider_profile_id', $profile->id)->with('agent:id,name')->latest('id')->limit(100)->get());
        $counted = $rows->filter(static fn (ProviderReview $r): bool => $r->moderation !== 'removed');

        return [
            'average' => $counted->isEmpty() ? null : round((float) $counted->avg('rating'), 1),
            'count' => $counted->count(),
            'reviews' => array_values(array_map(self::row(...), $rows->all())),
        ];
    }

    /**
     * Reports a review with a reason, or takes the report back (null) while REOS hasn't decided.
     *
     * @throws ValidationException
     */
    public function report(User $provider, string $id, ?string $reason): void
    {
        $profile = $this->profile($provider) ?? throw new NotFoundHttpException;

        $this->tenancy->asPlatform(function () use ($profile, $id, $reason, $provider): void {
            $review = ProviderReview::query()->where('provider_profile_id', $profile->id)->where('uuid', $id)->first() ?? throw new NotFoundHttpException;

            if ($review->moderation !== null) {
                throw ValidationException::withMessages(['review' => __('moderation.errors.decided')]);
            }

            $review->forceFill($reason === null ? ['reported_at' => null, 'report_reason' => null] : ['reported_at' => now(), 'report_reason' => mb_substr(trim($reason), 0, 300)])->save();
            $this->audit->record($reason === null ? 'provider_review.unreported' : 'provider_review.reported', 'provider_review', $review->uuid, $reason === null ? [] : ['reason' => $review->report_reason], $provider);
        });
    }

    /** @return Row */
    private static function row(ProviderReview $r): array
    {
        return [
            'id' => $r->uuid, 'rating' => $r->rating, 'body' => $r->body, 'agent' => AgentsInArea::shortName($r->agent->name ?? ''), 'at' => $r->created_at?->toIso8601String(),
            'reported' => $r->reported_at !== null, 'decision' => match ($r->moderation) {
                'kept' => 'kept', 'removed' => 'removed', default => null,
            },
        ];
    }

    private function profile(User $provider): ?ProviderProfile
    {
        return ProviderProfile::query()->where('user_id', $provider->id)->first();
    }
}
