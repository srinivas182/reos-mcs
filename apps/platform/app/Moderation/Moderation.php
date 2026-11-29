<?php

declare(strict_types=1);

namespace App\Moderation;

use App\Models\AgentFeedback;
use App\Models\ProviderProfile;
use App\Models\ProviderReview;
use App\Models\User;
use App\Notifications\ReportDecided;
use App\Services\Audit\AuditLogger;
use App\Tenancy\Tenancy;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Moderation (B18.1a, ADR 0092, back-office screen Moderation): reported
 * provider reviews and agent feedback, decided by REOS's team.
 *
 * - **Keep:** the report is turned down; the rating counts again and can't
 *   be reported a second time.
 * - **Remove:** hidden from everyone but its author and left out of
 *   averages.
 *
 * The person who reported hears the outcome; every decision is audited.
 *
 * @phpstan-type Row array{kind: 'provider_review'|'agent_feedback', id: string, about: string, author: string, rating: float, text: string|null, reason: string|null, reported_at: string|null, decision: 'kept'|'removed'|null, note: string|null, decided_at: string|null}
 */
final readonly class Moderation
{
    public const KINDS = ['provider_review', 'agent_feedback'];

    public function __construct(private AuditLogger $audit, private Tenancy $tenancy) {}

    /** @return array{waiting: list<Row>, decided: list<Row>} */
    public function queue(): array
    {
        return $this->tenancy->asPlatform(function (): array {
            $reviews = ProviderReview::query()->whereNotNull('reported_at')->with('agent:id,name')->latest('reported_at')->limit(200)->get();
            $profiles = ProviderProfile::query()->whereIn('id', $reviews->pluck('provider_profile_id'))->with('user:id,name')->get()->keyBy('id');
            $feedback = AgentFeedback::query()->whereNotNull('reported_at')->latest('reported_at')->limit(200)->get();
            $names = [];
            foreach (User::query()->whereIn('id', $feedback->pluck('rater_id')->merge($feedback->pluck('ratee_id'))->unique())->get(['id', 'name']) as $u) {
                $names[$u->id] = $u->name ?? '';
            }
            $rows = [];

            foreach ($reviews as $r) {
                $profile = $profiles->get($r->provider_profile_id);
                $rows[] = [
                    'kind' => 'provider_review', 'id' => $r->uuid, 'about' => $profile === null ? '' : ($profile->business_name ?? $profile->user->name ?? ''), 'author' => (string) $r->agent->name,
                    'rating' => (float) $r->rating, 'text' => $r->body, 'reason' => $r->report_reason, 'reported_at' => $r->reported_at?->toIso8601String(),
                    'decision' => self::decision($r->moderation), 'note' => $r->moderation_note, 'decided_at' => $r->moderated_at?->toIso8601String(),
                ];
            }

            foreach ($feedback as $f) {
                $rows[] = [
                    'kind' => 'agent_feedback', 'id' => $f->uuid, 'about' => $names[$f->ratee_id] ?? '', 'author' => $names[$f->rater_id] ?? '',
                    'rating' => round(($f->communication + $f->responsiveness + $f->professionalism) / 3, 1), 'text' => $f->comment, 'reason' => $f->report_reason,
                    'reported_at' => $f->reported_at?->toIso8601String(), 'decision' => self::decision($f->moderation), 'note' => $f->moderation_note, 'decided_at' => $f->moderated_at?->toIso8601String(),
                ];
            }

            usort($rows, static fn (array $a, array $b): int => strcmp((string) $a['reported_at'], (string) $b['reported_at']));
            $waiting = array_values(array_filter($rows, static fn (array $r): bool => $r['decision'] === null));
            $decided = array_values(array_filter($rows, static fn (array $r): bool => $r['decision'] !== null));
            usort($decided, static fn (array $a, array $b): int => strcmp((string) $b['decided_at'], (string) $a['decided_at']));

            return ['waiting' => $waiting, 'decided' => array_slice($decided, 0, 50)];
        });
    }

    /**
     * Keep or remove a reported item.
     *
     * @throws ValidationException
     */
    public function decide(string $kind, string $id, bool $remove, ?string $note, User $actor): void
    {
        $this->tenancy->asPlatform(function () use ($kind, $id, $remove, $note, $actor): void {
            $item = match ($kind) {
                'provider_review' => ProviderReview::query()->where('uuid', $id)->whereNotNull('reported_at')->first(),
                'agent_feedback' => AgentFeedback::query()->where('uuid', $id)->whereNotNull('reported_at')->first(),
                default => null,
            } ?? throw new NotFoundHttpException;

            if ($item->moderation !== null) {
                throw ValidationException::withMessages(['decision' => __('moderation.errors.decided')]);
            }

            $decision = $remove ? 'removed' : 'kept';
            $item->forceFill(['moderation' => $decision, 'moderated_by' => $actor->id, 'moderated_at' => now(), 'moderation_note' => $note])->save();
            $this->audit->record('moderation.decided', $kind, $id, ['after' => $decision], $actor);

            $reporter = $item instanceof ProviderReview
                ? ProviderProfile::query()->with('user')->find($item->provider_profile_id)?->user
                : User::query()->find($item->ratee_id);
            $reporter?->notify(new ReportDecided($kind, $decision, $note));
        });
    }

    /** @return 'kept'|'removed'|null */
    private static function decision(?string $value): ?string
    {
        return match ($value) {
            'kept' => 'kept',
            'removed' => 'removed',
            default => null,
        };
    }
}
