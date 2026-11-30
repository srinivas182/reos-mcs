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
 * @property int $coordinator_id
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
 * @property-read User $coordinator
 */
final class DealShare extends Model
{
    public const SWITCHES = ['dates', 'documents', 'parties', 'messages'];

    /** Decision 4: documents and dates on, parties and messages off. */
    public const DEFAULTS = ['dates' => true, 'documents' => true, 'parties' => false, 'messages' => false];

    /** Shares still open: waiting for the broker, or live. */
    public const OPEN = ['pending', 'active'];

    protected $fillable = ['uuid', 'deal_id', 'agent_id', 'coordinator_id', 'switches', 'checklist', 'status', 'ended_at', 'end_reason', 'decided_by', 'decided_at', 'decision_note'];

    protected function casts(): array
    {
        return ['switches' => 'array', 'checklist' => 'array', 'ended_at' => 'datetime', 'decided_at' => 'datetime'];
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

    /** @return BelongsTo<User, $this> */
    public function coordinator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_id');
    }
}
