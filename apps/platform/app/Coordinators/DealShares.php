<?php

declare(strict_types=1);

namespace App\Coordinators;

use App\Authorization\Role;
use App\Brokerage\ApprovalsQueue;
use App\Brokerage\BrokerageStaff;
use App\Enums\OrganisationType;
use App\Messaging\Conversations;
use App\Models\Deal;
use App\Models\DealShare;
use App\Models\Organisation;
use App\Models\ProviderRequest;
use App\Models\User;
use App\Notifications\CoordinatorFileLink;
use App\Notifications\CoordinatorShareDecided;
use App\Notifications\CoordinatorShareRequested;
use App\Notifications\DealShared;
use App\Sandbox\Sandbox;
use App\Services\Audit\AuditLogger;
use App\Services\Authorization\Memberships;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Coordinators (B17.1, ADR 0085; provider screens 14–15, agent "share with
 * a coordinator").
 *
 * - **Who:** an agent shares their own deal with a transaction coordinator
 *   they're connected with (B16), never anyone else.
 * - **Switches:** dates, documents, parties and messages; documents and
 *   dates on by default (decision 4). The coordinator sees only what's on.
 * - **Access ends at closing** (or when the deal is cancelled, or the agent
 *   removes the coordinator): at once when the stage changes (Deal saved),
 *   with a daily sweep as a backstop. After that the coordinator sees
 *   nothing of the deal.
 * - **My files:** the coordinator's board of active files, the next
 *   deadline, missing documents and progress; ticking an item shows the
 *   agent; a drafted message goes to the agent's chat with them, so the
 *   agent is copied. Every action is audited for the deal's brokerage.
 * - Coordinators handle paperwork and scheduling; negotiation and advice
 *   stay with the licensed agent.
 *
 * @phpstan-type Switches array{dates: bool, documents: bool, parties: bool, messages: bool}
 * @phpstan-type FileCard array{id: string, agent: string, property: string, stage: string, shared_on: string, next: array{label: string, due_on: string}|null, missing: int, progress: array{done: int, total: int}}
 * @phpstan-type FileDetail array{id: string, agent: string, property: string, city: string|null, stage: string, shared_on: string, switches: Switches, dates: list<array{id: string, label: string, due_on: string, done: bool}>|null, documents: list<array{name: string, status: string, done: bool}>|null, parties: list<array{name: string, role: string}>|null, draft: string, conversation: string|null}
 */
final readonly class DealShares
{
    /** How long a link for a coordinator outside REOS works, unused (A21.2). */
    public const GUEST_LINK_DAYS = 14;

    public function __construct(
        private Tenancy $tenancy,
        private Conversations $conversations,
        private AuditLogger $audit,
        private Memberships $memberships,
        private BrokerageStaff $staff,
        private Sandbox $sandbox,
    ) {}

    /**
     * Providers the agent can share with: any provider they're connected with (B16). A transaction
     * coordinator usually gets the paperwork; a lender or title officer often only the dates (S23.5 B098).
     * Still never anyone the agent isn't connected with.
     *
     * @return list<array{id: int, name: string, business: string}>
     */
    public function coordinatorsFor(User $agent): array
    {
        $out = [];

        foreach (ProviderRequest::query()->where('agent_id', $agent->id)->where('status', ProviderRequest::ACCEPTED)
            ->with(['provider', 'profile.category'])->orderBy('id')->get() as $r) {
            if (in_array($r->provider_id, array_column($out, 'id'), true)) {
                continue;
            }
            $out[] = ['id' => $r->provider_id, 'name' => (string) $r->provider->name, 'business' => (string) ($r->profile->business_name ?? $r->provider->name)];
        }

        return $out;
    }

    /**
     * The deal's shares, for its agent.
     *
     * @return array{coordinators: list<array{id: int, name: string, business: string}>, approval: bool, shares: list<array{id: string, coordinator: string, guest: bool, email: string|null, switches: Switches, status: string, end_reason: string|null, ended_at: string|null, note: string|null}>}
     */
    public function forDeal(User $agent, string $dealUuid): array
    {
        $deal = $this->ownDeal($agent, $dealUuid);
        $shares = [];

        foreach (DealShare::query()->where('deal_id', $deal->id)->with('coordinator')->latest('id')->get() as $s) {
            $shares[] = ['id' => $s->uuid, 'coordinator' => $s->coordinatorName(), 'guest' => $s->guest(), 'email' => $s->guest_email, 'switches' => self::switches($s), 'status' => $s->status, 'end_reason' => $s->end_reason, 'ended_at' => $s->ended_at?->toIso8601String(), 'note' => $s->decision_note];
        }

        $brokerage = $this->brokerageOf($deal);

        return ['coordinators' => $this->coordinatorsFor($agent), 'approval' => $brokerage !== null && ApprovalsQueue::coordinatorApproval($brokerage), 'shares' => $shares];
    }

    /** @param array<string, bool> $switches */
    public function share(User $agent, string $dealUuid, int $coordinatorId, array $switches): DealShare
    {
        $deal = $this->ownDeal($agent, $dealUuid);

        if (! in_array($coordinatorId, array_column($this->coordinatorsFor($agent), 'id'), true)) {
            throw ValidationException::withMessages(['coordinator_id' => __('coordinators.errors.notConnected')]);
        }

        if (in_array($deal->stage, ['closed', 'cancelled'], true)) {
            throw ValidationException::withMessages(['deal' => __('coordinators.errors.closed')]);
        }

        // A21.1: where the brokerage asks for it, a new share waits for the broker.
        $brokerage = $this->brokerageOf($deal);
        $approval = $brokerage !== null && ApprovalsQueue::coordinatorApproval($brokerage);
        $existing = DealShare::query()->where('deal_id', $deal->id)->where('coordinator_id', $coordinatorId)->whereIn('status', DealShare::OPEN)->first();
        $share = $existing ?? DealShare::query()->create(['uuid' => (string) Str::uuid7(), 'deal_id' => $deal->id, 'agent_id' => $agent->id, 'coordinator_id' => $coordinatorId, 'switches' => DealShare::DEFAULTS, 'status' => $approval ? 'pending' : 'active']);
        $share->forceFill(['switches' => self::clean($switches)])->save();

        if ($existing !== null) {
            return $share;
        }

        if ($share->status === 'pending' && $brokerage !== null) {
            foreach ($this->approvers($brokerage) as $broker) {
                $broker->notify(new CoordinatorShareRequested($share->load('deal', 'agent', 'coordinator')));
            }
            $this->record('coordinator.requested', $share->uuid, ['coordinator_id' => $coordinatorId, 'switches' => $share->switches], $agent, $deal->organisation_id);

            return $share;
        }

        User::query()->findOrFail($coordinatorId)->notify(new DealShared($share->load('deal', 'agent')));
        $this->record('coordinator.shared', $share->uuid, ['coordinator_id' => $coordinatorId, 'switches' => $share->switches], $agent, $deal->organisation_id);

        return $share;
    }

    /** @param array<string, bool> $switches */
    public function setSwitches(User $agent, string $uuid, array $switches): DealShare
    {
        $share = DealShare::query()->where('agent_id', $agent->id)->where('uuid', $uuid)->whereIn('status', DealShare::OPEN)->with('deal')->first() ?? throw new NotFoundHttpException;
        $before = self::switches($share);
        $share->forceFill(['switches' => self::clean($switches)])->save();
        $this->record('coordinator.switches', $share->uuid, ['before' => $before, 'after' => $share->switches], $agent, $share->deal->organisation_id);

        return $share;
    }

    public function remove(User $agent, string $uuid): void
    {
        $share = DealShare::query()->where('agent_id', $agent->id)->where('uuid', $uuid)->whereIn('status', DealShare::OPEN)->with('deal')->first() ?? throw new NotFoundHttpException;
        $this->end($share, 'removed', $agent);
    }

    /** The deal closed or was cancelled: every active share ends (called when a deal is saved). */
    public function dealChanged(Deal $deal): void
    {
        if (! in_array($deal->stage, ['closed', 'cancelled'], true)) {
            return;
        }

        foreach (DealShare::query()->where('deal_id', $deal->id)->whereIn('status', DealShare::OPEN)->with('deal')->get() as $share) {
            $this->end($share, $deal->stage === 'closed' ? 'closed' : 'cancelled', null);
        }
    }

    /** Daily backstop: shares on deals that closed some other way. Returns how many ended. */
    public function sweep(): int
    {
        $count = 0;

        foreach (DealShare::query()->whereIn('status', DealShare::OPEN)->with('deal')->get() as $share) {
            $deal = $this->tenancy->asPlatform(static fn () => Deal::query()->find($share->deal_id));

            if ($deal === null || in_array($deal->stage, ['closed', 'cancelled'], true)) {
                $this->end($share, $deal?->stage === 'cancelled' ? 'cancelled' : 'closed', null);
                $count++;
            }
        }

        return $count;
    }

    /**
     * My files (coordinator): active files, nearest deadline first.
     *
     * @return array{counts: array{active: int, due_this_week: int, missing: int}, files: list<FileCard>}
     */
    public function board(User $coordinator, ?CarbonImmutable $today = null): array
    {
        $today ??= CarbonImmutable::today();
        $cards = [];

        foreach (DealShare::query()->where('coordinator_id', $coordinator->id)->where('status', 'active')->with('agent')->get() as $share) {
            $deal = $this->dealOf($share);
            $sw = self::switches($share);
            $dates = $sw['dates'] ? $deal->dates->sortBy('due_on')->values() : collect();
            // The next date still to come; a past one isn't "next" (S23.6, B102, as on the agent's deal).
            $next = $dates->first(static fn ($d): bool => $d->done_at === null && $d->due_on->toDateString() >= $today->toDateString() && ! in_array((string) $d->id, $share->checklist ?? [], true));
            $docs = $sw['documents'] ? ($deal->documents ?? []) : [];
            $missing = count(array_filter($docs, static fn (array $d): bool => $d['status'] === 'missing' && ! in_array('doc:'.$d['name'], $share->checklist ?? [], true)));
            $total = count($docs) + $dates->count();
            $cards[] = [
                'id' => $share->uuid, 'agent' => (string) $share->agent->name, 'property' => $deal->property, 'stage' => $deal->stage, 'shared_on' => $share->created_at?->toDateString() ?? '',
                'next' => $next === null ? null : ['label' => $next->label ?? $next->kind, 'due_on' => $next->due_on->toDateString()],
                'missing' => $missing, 'progress' => ['done' => min($total, count($share->checklist ?? []) + $dates->whereNotNull('done_at')->count()), 'total' => $total],
            ];
        }

        usort($cards, static fn (array $a, array $b): int => [$a['next']['due_on'] ?? '9999'] <=> [$b['next']['due_on'] ?? '9999']);
        $week = $today->addDays(7)->toDateString();

        return [
            'counts' => ['active' => count($cards), 'due_this_week' => count(array_filter($cards, static fn (array $c): bool => $c['next'] !== null && $c['next']['due_on'] <= $week)), 'missing' => array_sum(array_column($cards, 'missing'))],
            'files' => $cards,
        ];
    }

    /** @return FileDetail */
    public function file(User $coordinator, string $uuid): array
    {
        $share = $this->activeFor($coordinator, $uuid);
        $deal = $this->dealOf($share);
        $sw = self::switches($share);
        $done = $share->checklist ?? [];
        $missing = array_values(array_map(static fn (array $d): string => $d['name'], array_filter($deal->documents ?? [], static fn (array $d): bool => $d['status'] === 'missing' && ! in_array('doc:'.$d['name'], $done, true))));
        $today = CarbonImmutable::today()->toDateString();
        $next = $deal->dates->sortBy('due_on')->first(static fn ($d): bool => $d->done_at === null && $d->due_on->toDateString() >= $today);
        $draft = __('coordinators.draft', [
            'coordinator' => (string) $coordinator->name, 'agent' => (string) $share->agent->name, 'property' => $deal->property,
            'missing' => $missing === [] || ! $sw['documents'] ? __('coordinators.nothingMissing') : implode(', ', $missing),
            'next' => $next === null || ! $sw['dates'] ? '—' : ($next->label ?? $next->kind).' '.$next->due_on->toDateString(),
        ]);

        return [
            'id' => $share->uuid, 'agent' => (string) $share->agent->name, 'property' => $deal->property, 'city' => $deal->city, 'stage' => $deal->stage,
            'shared_on' => $share->created_at?->toDateString() ?? '', 'switches' => $sw,
            'dates' => $sw['dates'] ? array_values($deal->dates->sortBy('due_on')->map(static fn ($d): array => ['id' => (string) $d->id, 'label' => (string) ($d->label ?? $d->kind), 'due_on' => $d->due_on->toDateString(), 'done' => $d->done_at !== null || in_array((string) $d->id, $done, true)])->all()) : null,
            'documents' => $sw['documents'] ? (array_map(static fn (array $d): array => ['name' => $d['name'], 'status' => $d['status'], 'done' => $d['status'] === 'complete' || in_array('doc:'.$d['name'], $done, true)], $deal->documents ?? [])) : null,
            'parties' => $sw['parties'] ? (array_map(static fn (array $p): array => ['name' => $p['name'], 'role' => $p['role']], $deal->parties)) : null,
            'draft' => is_string($draft) ? $draft : '', 'conversation' => null,
        ];
    }

    /** Ticks an item (a document name as `doc:<name>`, or a date's id); the agent sees progress. */
    public function tick(User $coordinator, string $uuid, string $item, bool $done): void
    {
        $share = $this->activeFor($coordinator, $uuid);
        $list = $share->checklist ?? [];
        $list = $done ? array_values(array_unique([...$list, $item])) : array_values(array_diff($list, [$item]));
        $share->forceFill(['checklist' => $list])->save();
        $this->record('coordinator.ticked', $share->uuid, ['item' => $item, 'done' => $done], $coordinator, $this->dealOf($share)->organisation_id);
    }

    /** Sends a message about the file to the agent (the agent is always copied). Needs the messages switch. */
    public function message(User $coordinator, string $uuid, string $body): string
    {
        $share = $this->activeFor($coordinator, $uuid);

        if (! self::switches($share)['messages']) {
            throw ValidationException::withMessages(['body' => __('coordinators.errors.messagesOff')]);
        }

        $conversation = $this->conversations->start($coordinator, [$share->agent_id], trim($body));
        $this->record('coordinator.messaged', $share->uuid, [], $coordinator, $this->dealOf($share)->organisation_id);

        return $conversation->uuid;
    }

    /** @return Switches */
    public static function switches(DealShare $share): array
    {
        return self::clean($share->switches);
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return Switches
     */
    private static function clean(array $input): array
    {
        $out = DealShare::DEFAULTS;

        foreach (DealShare::SWITCHES as $key) {
            if (array_key_exists($key, $input)) {
                $out[$key] = (bool) $input[$key];
            }
        }

        return $out;
    }

    /**
     * Shares waiting for a brokerage's broker (A21.1), oldest first, for the
     * approvals queue: who asked, which coordinator, which deal and parts.
     *
     * @param  list<int>|null  $agents  only these agents' shares (a team leader's team)
     * @return list<array{id: string, agent: string, requested_at: string|null, coordinator: string, business: string, guest: bool, property: string, stage: string, switches: Switches}>
     */
    public function pending(Organisation $brokerage, ?array $agents = null): array
    {
        $rows = [];
        $shares = DealShare::query()->where('status', 'pending')->when($agents !== null, static fn ($q) => $q->whereIn('agent_id', $agents))
            ->with(['agent:id,name', 'coordinator:id,name'])->oldest('created_at')->limit(100)->get();

        foreach ($shares as $share) {
            $deal = $this->dealOf($share);
            if ($this->brokerageOf($deal)?->id !== $brokerage->id) {
                continue;
            }
            $business = $share->guest() ? null : ProviderRequest::query()->where('agent_id', $share->agent_id)->where('provider_id', $share->coordinator_id)->with('profile')->first()?->profile?->business_name;
            $rows[] = [
                'id' => $share->uuid,
                'agent' => (string) $share->agent->name,
                'requested_at' => $share->created_at?->toIso8601String(),
                'coordinator' => $share->coordinatorName(),
                'business' => (string) ($business ?? ($share->guest() ? $share->guest_email : $share->coordinatorName())),
                'guest' => $share->guest(),
                'property' => (string) $deal->property,
                'stage' => (string) $deal->stage,
                'switches' => self::switches($share),
            ];
        }

        return $rows;
    }

    /**
     * The broker's decision (A21.1): approved, the coordinator gets the file
     * as if it had been shared then; sent back, it ends with the note, which
     * the agent sees.
     */
    public function decide(User $broker, Organisation $brokerage, string $uuid, bool $approve, ?string $note): DealShare
    {
        $share = DealShare::query()->where('uuid', $uuid)->where('status', 'pending')->with(['agent', 'coordinator'])->first() ?? throw new NotFoundHttpException;
        $deal = $this->dealOf($share);

        if ($this->brokerageOf($deal)?->id !== $brokerage->id) {
            throw new NotFoundHttpException;
        }

        if (in_array($deal->stage, ['closed', 'cancelled'], true)) {
            $this->end($share, $deal->stage === 'closed' ? 'closed' : 'cancelled', null);

            throw ValidationException::withMessages(['action' => __('coordinators.errors.closed')]);
        }

        $share->forceFill([
            'status' => $approve ? 'active' : 'declined',
            'decided_by' => $broker->id,
            'decided_at' => now(),
            'decision_note' => $approve ? null : $note,
            ...($approve ? [] : ['ended_at' => now(), 'end_reason' => 'declined']),
        ])->save();
        $share->setRelation('deal', $deal);

        if ($approve) {
            $share->guest() ? $this->sendGuestLink($share) : $share->coordinator?->notify(new DealShared($share));
        }
        $share->agent->notify(new CoordinatorShareDecided($share));
        $this->record($approve ? 'coordinator.approved' : 'coordinator.declined', $share->uuid, ['note' => $share->decision_note], $broker, $deal->organisation_id);

        return $share;
    }

    /**
     * Shares a deal with a coordinator who isn't on REOS (A21.2, ADR 0106),
     * by email. They get a link to this one file, read-only, with only the
     * parts that are on; messages need an account, so they stay off. The
     * brokerage's approval (A21.1) applies as for any share. A sandboxed
     * agent can't reach an address outside the sandbox (A20.1).
     *
     * @param  array<string, bool>  $switches
     */
    public function shareByEmail(User $agent, string $dealUuid, string $name, string $email, array $switches, string $locale): DealShare
    {
        $deal = $this->ownDeal($agent, $dealUuid);
        $email = mb_strtolower(trim($email));
        $this->sandbox->guard($agent, null, 'email');

        if (in_array($deal->stage, ['closed', 'cancelled'], true)) {
            throw ValidationException::withMessages(['deal' => __('coordinators.errors.closed')]);
        }

        // Someone already on REOS as a connected coordinator is shared with as such.
        $onReos = User::query()->whereRaw('lower(email) = ?', [$email])->value('id');
        if (is_int($onReos) && in_array($onReos, array_column($this->coordinatorsFor($agent), 'id'), true)) {
            throw ValidationException::withMessages(['email' => __('coordinators.errors.onReos')]);
        }

        $brokerage = $this->brokerageOf($deal);
        $approval = $brokerage !== null && ApprovalsQueue::coordinatorApproval($brokerage);
        $clean = [...self::clean($switches), 'messages' => false];
        $existing = DealShare::query()->where('deal_id', $deal->id)->whereNull('coordinator_id')->where('guest_email', $email)->whereIn('status', DealShare::OPEN)->first();

        if ($existing !== null) {
            $existing->forceFill(['switches' => $clean, 'guest_name' => trim($name)])->save();

            return $existing;
        }

        $share = DealShare::query()->create([
            'uuid' => (string) Str::uuid7(), 'deal_id' => $deal->id, 'agent_id' => $agent->id, 'coordinator_id' => null,
            'guest_name' => trim($name), 'guest_email' => $email, 'guest_locale' => $locale === 'es' ? 'es' : 'en',
            'switches' => $clean, 'status' => $approval ? 'pending' : 'active',
        ])->setRelation('deal', $deal)->setRelation('agent', $agent);

        if ($share->status === 'pending' && $brokerage !== null) {
            foreach ($this->approvers($brokerage) as $broker) {
                $broker->notify(new CoordinatorShareRequested($share));
            }
            $this->record('coordinator.requested', $share->uuid, ['guest' => true, 'switches' => $share->switches], $agent, $deal->organisation_id);

            return $share;
        }

        $this->sendGuestLink($share);
        $this->record('coordinator.shared', $share->uuid, ['guest' => true, 'switches' => $share->switches], $agent, $deal->organisation_id);

        return $share;
    }

    /**
     * A new one-time link, emailed to the address the agent gave (never any
     * other). Only its hash is kept; it lasts GUEST_LINK_DAYS.
     */
    public function sendGuestLink(DealShare $share): void
    {
        if (! $share->guest() || $share->status !== 'active' || $share->guest_email === null) {
            return;
        }

        $token = Str::random(48);
        $share->forceFill(['guest_token_hash' => hash('sha256', $token), 'guest_token_expires_at' => now()->addDays(self::GUEST_LINK_DAYS), 'guest_link_sent_at' => now()])->save();
        $agent = $share->agent()->first();
        Notification::route('mail', $share->guest_email)->notify(new CoordinatorFileLink($share, route('shared-files.open', ['share' => $share->uuid, 'token' => $token]), (string) $agent?->name, $agent));
    }

    /**
     * Opens a link: the right file, open, unexpired and unused. The link is
     * spent at once, so a forwarded copy no longer works; every open is
     * audited.
     */
    public function openGuestLink(string $uuid, string $token): ?DealShare
    {
        if (preg_match('/^[A-Za-z0-9]{48}$/', $token) !== 1) {
            return null;
        }

        $share = DealShare::query()->where('uuid', $uuid)->whereNull('coordinator_id')->where('guest_token_hash', hash('sha256', $token))->first();

        if ($share === null || $share->guest_token_expires_at === null || $share->guest_token_expires_at->isPast() || $this->guestEnded($share)) {
            return null;
        }

        $share->forceFill(['guest_token_hash' => null, 'guest_opened_at' => now()])->save();
        $this->record('coordinator.guest_opened', $share->uuid, [], null, $this->dealOf($share)->organisation_id);

        return $share;
    }

    /**
     * The file for a coordinator outside REOS who opened their link: read-only, the parts that are on.
     *
     * @return array{id: string, coordinator: string, locale: 'en'|'es', agent: array{name: string, email: string}, property: string, city: string|null, stage: string, switches: Switches, dates: list<array{label: string, due_on: string, done: bool}>|null, documents: list<array{name: string, status: string}>|null, parties: list<array{name: string, role: string}>|null}|null
     */
    public function guestFile(string $uuid): ?array
    {
        $share = DealShare::query()->where('uuid', $uuid)->whereNull('coordinator_id')->where('status', 'active')->with('agent')->first();

        if ($share === null || $this->guestEnded($share)) {
            return null;
        }

        $deal = $this->dealOf($share);
        $sw = self::switches($share);

        return [
            'id' => $share->uuid, 'coordinator' => (string) $share->guest_name, 'locale' => $share->guest_locale === 'es' ? 'es' : 'en',
            'agent' => ['name' => (string) $share->agent->name, 'email' => (string) $share->agent->email],
            'property' => (string) $deal->property, 'city' => $deal->city, 'stage' => (string) $deal->stage, 'switches' => $sw,
            'dates' => $sw['dates'] ? array_values($deal->dates->sortBy('due_on')->map(static fn ($d): array => ['label' => (string) ($d->label ?? $d->kind), 'due_on' => $d->due_on->toDateString(), 'done' => $d->done_at !== null])->all()) : null,
            'documents' => $sw['documents'] ? array_map(static fn (array $d): array => ['name' => $d['name'], 'status' => $d['status']], $deal->documents ?? []) : null,
            'parties' => $sw['parties'] ? array_map(static fn (array $p): array => ['name' => $p['name'], 'role' => $p['role']], $deal->parties) : null,
        ];
    }

    /**
     * "Send me a new link": only to the address on the share, and only while
     * it's open. Says nothing either way, so an address can't be probed.
     */
    public function resendGuestLink(string $uuid, string $email): void
    {
        $share = DealShare::query()->where('uuid', $uuid)->whereNull('coordinator_id')->where('status', 'active')->where('guest_email', mb_strtolower(trim($email)))->first();

        if ($share !== null && ! $this->guestEnded($share)) {
            $this->sendGuestLink($share);
        }
    }

    /** The deal closed some other way: access ends now, as for coordinators on REOS. */
    private function guestEnded(DealShare $share): bool
    {
        $deal = $this->dealOf($share);

        if (! in_array($deal->stage, ['closed', 'cancelled'], true)) {
            return false;
        }

        if ($share->status === 'active') {
            $this->end($share, $deal->stage === 'closed' ? 'closed' : 'cancelled', null);
        }

        return true;
    }

    /** The brokerage a deal belongs to: its own organisation, or a team's brokerage. */
    private function brokerageOf(Deal $deal): ?Organisation
    {
        $org = $this->tenancy->asPlatform(static fn () => Organisation::query()->with('parent')->find($deal->organisation_id));

        return match (true) {
            $org?->type === OrganisationType::Brokerage => $org,
            $org?->type === OrganisationType::Team && $org->parent?->type === OrganisationType::Brokerage => $org->parent,
            default => null,
        };
    }

    /** @return list<User> the brokers who can decide coordinator shares */
    private function approvers(Organisation $brokerage): array
    {
        return array_values($this->memberships->holdersIn(Role::Broker, $brokerage)
            ->filter(fn (User $u): bool => $this->staff->can($u, $brokerage, 'approve_coordinators'))->all());
    }

    private function end(DealShare $share, string $reason, ?User $actor): void
    {
        // A coordinator outside REOS also loses any link not yet used.
        $share->forceFill(['status' => 'ended', 'ended_at' => now(), 'end_reason' => $reason, 'guest_token_hash' => null])->save();
        $this->record('coordinator.access_ended', $share->uuid, ['reason' => $reason], $actor, $this->dealOf($share)->organisation_id);
    }

    /**
     * Audited for the deal's brokerage (B17.1). A coordinator works outside
     * that tenant, so the event is written at platform level.
     *
     * @param  array<string, mixed>  $properties
     */
    private function record(string $action, string $uuid, array $properties, ?User $actor, ?int $organisationId): void
    {
        $this->tenancy->asPlatform(fn () => $this->audit->record($action, 'deal_share', $uuid, $properties, $actor, $organisationId));
    }

    private function activeFor(User $coordinator, string $uuid): DealShare
    {
        $share = DealShare::query()->where('coordinator_id', $coordinator->id)->where('uuid', $uuid)->where('status', 'active')->with('agent')->first() ?? throw new NotFoundHttpException;
        $deal = $this->dealOf($share);

        // Closed some other way since: access ends now.
        if (in_array($deal->stage, ['closed', 'cancelled'], true)) {
            $this->end($share, $deal->stage === 'closed' ? 'closed' : 'cancelled', null);

            throw new NotFoundHttpException;
        }

        return $share;
    }

    private function dealOf(DealShare $share): Deal
    {
        return $this->tenancy->asPlatform(static fn () => Deal::query()->with('dates')->find($share->deal_id)) ?? throw new NotFoundHttpException;
    }

    private function ownDeal(User $agent, string $uuid): Deal
    {
        return $this->tenancy->asPlatform(static fn () => Deal::query()->where('user_id', $agent->id)->where('uuid', $uuid)->first()) ?? throw new NotFoundHttpException;
    }
}
