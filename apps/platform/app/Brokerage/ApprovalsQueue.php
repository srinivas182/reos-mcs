<?php

declare(strict_types=1);

namespace App\Brokerage;

use App\Authorization\Role;
use App\Coordinators\DealShares;
use App\Enums\OrganisationType;
use App\Mls\AgentPages;
use App\Models\BrokerQuestion;
use App\Models\Organisation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Authorization\ActiveRole;
use App\Services\Authorization\Memberships;
use App\Social\PostApprovals;
use App\VirtualBroker\VirtualBroker;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * One approvals queue (A15.3, broker journey screens 7–12, ADR 0072): posts
 * and public pages waiting for approval and agents' escalated questions,
 * oldest first, each with its checks.
 *
 * - **Who sees what:** the designated broker everything; an office admin
 *   the kinds their duties cover (approve posts: posts and pages; answer
 *   escalations: questions); a team leader the same for their team's
 *   agents only.
 * - **Overdue:** an item that has waited longer than the brokerage's limit
 *   in working hours (default 4) is marked, and the fallback passes it to
 *   the office admins (ApprovalFallbacks).
 *
 * - **Coordinator requests** (A21.1, ADR 0105): where the brokerage asks for
 *   it, an agent's share of a deal with a transaction coordinator waits here
 *   for whoever holds the "approve coordinators" duty.
 *
 * @phpstan-type Item array{kind: 'post'|'page'|'question'|'coordinator', id: string, agent: string, summary: string, waiting_since: string|null, hours: float, overdue: bool, detail: array<string, mixed>}
 * @phpstan-type Queue array{brokerage: string, scope: 'brokerage'|'team', team: string|null, fallback_hours: int, timezone: string, coordinator_approval: bool, can: array{posts: bool, questions: bool, coordinators: bool, settings: bool}, counts: array{posts: int, pages: int, questions: int, coordinators: int, overdue: int}, items: list<Item>}
 */
final readonly class ApprovalsQueue
{
    public const DEFAULT_HOURS = 4;

    public function __construct(
        private ActiveRole $roles,
        private Memberships $memberships,
        private BrokerageStaff $staff,
        private PostApprovals $posts,
        private AgentPages $pages,
        private VirtualBroker $broker,
        private AuditLogger $audit,
        private DealShares $shares,
    ) {}

    /** @return array{0: Organisation, 1: Organisation|null} the brokerage, and the team for a team leader */
    public function place(User $user): array
    {
        $membership = $this->roles->for($user);

        if ($membership === null || $membership->role !== Role::Broker) {
            throw new NotFoundHttpException;
        }

        $org = $membership->organisation;

        if ($org->type === OrganisationType::Team && $org->parent !== null && $org->parent->type === OrganisationType::Brokerage) {
            return [$org->parent, $org];
        }

        if ($org->type !== OrganisationType::Brokerage) {
            throw new NotFoundHttpException;
        }

        return [$org, null];
    }

    public static function fallbackHours(Organisation $brokerage): int
    {
        $hours = $brokerage->approval_settings['fallback_hours'] ?? null;

        return is_int($hours) && $hours >= 1 ? $hours : self::DEFAULT_HOURS;
    }

    /** Whether sharing a deal with a coordinator needs approval (A21.1). Off unless the brokerage turns it on. */
    public static function coordinatorApproval(Organisation $brokerage): bool
    {
        return ($brokerage->approval_settings['coordinator_approval'] ?? false) === true;
    }

    /** @return Queue */
    public function for(User $user): array
    {
        [$brokerage, $team] = $this->place($user);
        $canPosts = $this->staff->can($user, $brokerage, 'approve_posts');
        $canQuestions = $this->staff->can($user, $brokerage, 'answer_escalations');
        $canCoordinators = $this->staff->can($user, $brokerage, 'approve_coordinators');
        $limit = self::fallbackHours($brokerage);
        $items = $this->items($brokerage, $team, $canPosts, $canQuestions, $limit, $canCoordinators);

        // Oldest first: working hours waited, then the time it came in, so two that came in
        // outside office hours still go in order (S23.15, Usha 6).
        usort($items, static fn (array $a, array $b): int => [$b['hours'], $a['waiting_since']] <=> [$a['hours'], $b['waiting_since']]);

        return [
            'brokerage' => $brokerage->name, 'scope' => $team === null ? 'brokerage' : 'team', 'team' => $team?->name, 'fallback_hours' => $limit, 'timezone' => WorkingHours::zoneOf($brokerage),
            'coordinator_approval' => self::coordinatorApproval($brokerage),
            'can' => ['posts' => $canPosts, 'questions' => $canQuestions, 'coordinators' => $canCoordinators, 'settings' => $team === null && $this->staff->isDesignated($brokerage, $user)],
            'counts' => [
                'posts' => count(array_filter($items, static fn (array $i): bool => $i['kind'] === 'post')),
                'pages' => count(array_filter($items, static fn (array $i): bool => $i['kind'] === 'page')),
                'questions' => count(array_filter($items, static fn (array $i): bool => $i['kind'] === 'question')),
                'coordinators' => count(array_filter($items, static fn (array $i): bool => $i['kind'] === 'coordinator')),
                'overdue' => count(array_filter($items, static fn (array $i): bool => $i['overdue'])),
            ],
            'items' => $items,
        ];
    }

    /**
     * Every waiting item in a brokerage (or one team), for the queue and the fallback.
     *
     * @return list<Item>
     */
    public function items(Organisation $brokerage, ?Organisation $team, bool $posts, bool $questions, int $limit, bool $coordinators = false): array
    {
        $now = CarbonImmutable::now();
        $zone = WorkingHours::zoneOf($brokerage);
        $agents = $team === null ? null : $this->memberships->holdersIn(Role::Agent, $team)->pluck('id')->all();

        $items = [];

        if ($posts) {
            $names = $team === null ? null : $this->memberships->holdersIn(Role::Agent, $team)->pluck('name')->all();

            foreach ($this->posts->pending($brokerage) as $post) {
                if ($names === null || in_array($post['agent'], $names, true)) {
                    $items[] = self::item('post', $post['id'], $post['agent'], mb_strimwidth($post['body'], 0, 140, '…'), $post['requested_at'], $post, $now, $limit, $zone);
                }
            }

            foreach ($this->pages->pending($brokerage) as $page) {
                if ($names !== null && ! in_array($page['agent'], $names, true)) {
                    continue;
                }

                $items[] = self::item('page', $page['id'], $page['agent'], mb_strimwidth((string) $page['bio'], 0, 140, '…'), $page['requested_at'], $page, $now, $limit, $zone);
            }
        }

        if ($questions) {
            $waiting = BrokerQuestion::query()->where('organisation_id', $brokerage->id)->where('status', BrokerQuestion::WAITING)
                ->when($agents !== null, static fn ($q) => $q->whereIn('user_id', $agents))
                ->with(['user:id,name', 'deal:id,uuid,property', 'answerer:id,name'])->orderBy('escalated_at')->limit(100)->get();

            foreach ($waiting as $question) {
                $row = VirtualBroker::row($question);
                $items[] = self::item('question', $question->uuid, (string) $question->user->name, mb_strimwidth($question->question, 0, 140, '…'), $question->escalated_at?->toIso8601String(), $row, $now, $limit, $zone);
            }
        }

        if ($coordinators) {
            foreach ($this->shares->pending($brokerage, $agents === null ? null : array_values(array_map(static fn (mixed $id): int => is_numeric($id) ? (int) $id : 0, $agents))) as $share) {
                $items[] = self::item('coordinator', $share['id'], $share['agent'], "{$share['business']} · {$share['property']}", $share['requested_at'], $share, $now, $limit, $zone);
            }
        }

        return $items;
    }

    /**
     * @param  'post'|'page'|'question'|'coordinator'  $kind
     * @param  array<string, mixed>  $detail
     * @return Item
     */
    private static function item(string $kind, string $id, string $agent, string $summary, ?string $since, array $detail, CarbonImmutable $now, int $limit, string $zone): array
    {
        $hours = $since === null ? 0.0 : WorkingHours::between(CarbonImmutable::parse($since), $now, $zone);

        return ['kind' => $kind, 'id' => $id, 'agent' => $agent, 'summary' => $summary, 'waiting_since' => $since, 'hours' => $hours, 'overdue' => $hours >= $limit, 'detail' => $detail];
    }

    /**
     * Clear one item: approve or return a post or page (a note to return),
     * answer a question (optionally adding the answer to the brokerage's knowledge).
     *
     * @param  'approve'|'return'|'answer'  $action
     * @return Queue
     */
    public function act(User $user, string $kind, string $id, string $action, ?string $text, bool $addToKnowledge): array
    {
        [$brokerage] = $this->place($user);
        $queue = $this->for($user);
        $mine = array_filter($queue['items'], static fn (array $i): bool => $i['kind'] === $kind && $i['id'] === $id);

        if ($mine === []) {
            throw new NotFoundHttpException;
        }

        $valid = match ($kind) {
            'post', 'page', 'coordinator' => in_array($action, ['approve', 'return'], true),
            default => $action === 'answer',
        };

        if (! $valid) {
            throw ValidationException::withMessages(['action' => __('brokerage.approvals.errors.action')]);
        }

        if (($action === 'return' || $action === 'answer') && trim((string) $text) === '') {
            throw ValidationException::withMessages(['text' => __($action === 'return' ? 'brokerage.approvals.errors.note' : 'brokerage.approvals.errors.answer')]);
        }

        match (true) {
            $kind === 'post' && $action === 'approve' => $this->posts->approve($user, $brokerage, $id),
            $kind === 'post' => $this->posts->sendBack($user, $brokerage, $id, trim((string) $text)),
            $kind === 'page' => $this->pages->decide($user, $brokerage, $id, $action === 'approve', $action === 'return' ? trim((string) $text) : null),
            $kind === 'coordinator' => $this->shares->decide($user, $brokerage, $id, $action === 'approve', $action === 'return' ? trim((string) $text) : null),
            default => $this->broker->reply(
                BrokerQuestion::query()->where('organisation_id', $brokerage->id)->where('uuid', $id)->firstOrFail(),
                $user, trim((string) $text), $addToKnowledge,
            ),
        };

        return $this->for($user);
    }

    /**
     * Whether sharing a deal with a coordinator needs approval (A21.1). The
     * designated broker only; shares already waiting stay in the queue.
     *
     * @return Queue
     */
    public function setCoordinatorApproval(User $user, bool $on): array
    {
        [$brokerage, $team] = $this->place($user);

        if ($team !== null) {
            throw new NotFoundHttpException;
        }

        $this->staff->designatedOnly($brokerage, $user);
        $before = self::coordinatorApproval($brokerage);
        $brokerage->approval_settings = [...($brokerage->approval_settings ?? []), 'coordinator_approval' => $on];
        $brokerage->save();
        $this->audit->record('approvals.settings', 'organisation', (string) $brokerage->id, ['before' => ['coordinator_approval' => $before], 'after' => ['coordinator_approval' => $on]], $user, $brokerage->id);

        return $this->for($user);
    }

    /**
     * The brokerage's time zone (A21.3): its working hours, lead routing and
     * morning brief. The designated broker only.
     *
     * @return Queue
     */
    public function setTimezone(User $user, string $zone): array
    {
        [$brokerage, $team] = $this->place($user);

        if ($team !== null) {
            throw new NotFoundHttpException;
        }

        $this->staff->designatedOnly($brokerage, $user);
        $before = WorkingHours::zoneOf($brokerage);
        $brokerage->forceFill(['timezone' => $zone])->save();
        $this->audit->record('approvals.settings', 'organisation', (string) $brokerage->id, ['before' => ['timezone' => $before], 'after' => ['timezone' => $zone]], $user, $brokerage->id);

        return $this->for($user);
    }

    /**
     * The working hours an item may wait before the office admins are told
     * (1 to 40). The designated broker only.
     *
     * @return Queue
     */
    public function setFallbackHours(User $user, int $hours): array
    {
        [$brokerage, $team] = $this->place($user);

        if ($team !== null) {
            throw new NotFoundHttpException;
        }

        $this->staff->designatedOnly($brokerage, $user);
        $before = self::fallbackHours($brokerage);
        $brokerage->approval_settings = [...($brokerage->approval_settings ?? []), 'fallback_hours' => $hours];
        $brokerage->save();
        $this->audit->record('approvals.settings', 'organisation', (string) $brokerage->id, ['before' => $before, 'after' => $hours], $user, $brokerage->id);

        return $this->for($user);
    }
}
