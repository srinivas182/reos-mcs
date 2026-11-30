<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A deal shared with a transaction coordinator (B17.1), by switch, until closing.
 *
 * @property int $id
 * @property string $uuid
 * @property int $deal_id
 * @property int $agent_id
 * @property int|null $coordinator_id Empty for a coordinator outside REOS (A21.2)
 * @property string|null $guest_name A coordinator outside REOS, by name and email (A21.2)
 * @property string|null $guest_email
 * @property string|null $guest_locale en or es: the language of their emails and page
 * @property string|null $guest_token_hash The one-time link's hash; empty once used
 * @property Carbon|null $guest_token_expires_at
 * @property Carbon|null $guest_link_sent_at
 * @property Carbon|null $guest_opened_at
 * @property array{dates: bool, documents: bool, parties: bool, messages: bool} $switches
 * @property list<string>|null $checklist
 * @property string $status pending (waiting for the broker, A21.1), active, ended or declined
 * @property Carbon|null $ended_at
 * @property string|null $end_reason closed, cancelled, removed or declined
 * @property int|null $decided_by The broker who approved or sent it back (A21.1)
 * @property Carbon|null $decided_at
 * @property string|null $decision_note Why it was sent back; the agent sees it
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Deal $deal
 * @property-read User $agent
 * @property-read User|null $coordinator
 */
final class DealShare extends Model
{
    public const SWITCHES = ['dates', 'documents', 'parties', 'messages'];

    /** Decision 4: documents and dates on, parties and messages off. */
    public const DEFAULTS = ['dates' => true, 'documents' => true, 'parties' => false, 'messages' => false];

    /** Shares still open: waiting for the broker, or live. */
    public const OPEN = ['pending', 'active'];

    protected $fillable = ['uuid', 'deal_id', 'agent_id', 'coordinator_id', 'switches', 'checklist', 'status', 'ended_at', 'end_reason', 'decided_by', 'decided_at', 'decision_note', 'guest_name', 'guest_email', 'guest_locale'];

    protected function casts(): array
    {
        return ['switches' => 'array', 'checklist' => 'array', 'ended_at' => 'datetime', 'decided_at' => 'datetime', 'guest_token_expires_at' => 'datetime', 'guest_link_sent_at' => 'datetime', 'guest_opened_at' => 'datetime'];
    }

    /** @return BelongsTo<Deal, $this> */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /** @return BelongsTo<User, $this> */
    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'agent_id');
    }

    /** A coordinator outside REOS, reached by email (A21.2). */
    public function guest(): bool
    {
        return $this->coordinator_id === null;
    }

    /** The coordinator's name, on REOS or not. */
    public function coordinatorName(): string
    {
        return $this->guest() ? (string) $this->guest_name : (string) $this->coordinator?->name;
    }

    /** @return BelongsTo<User, $this> */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }
}
