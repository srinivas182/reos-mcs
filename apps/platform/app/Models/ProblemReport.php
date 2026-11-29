<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A problem someone reported from the web or phone, and its triage (B19.4,
 * ADR 0100).
 *
 * @property int $id
 * @property string $uuid
 * @property int $user_id
 * @property string $kind broken, hard or idea
 * @property string $body
 * @property array<string, mixed> $context
 * @property string|null $screenshot_path
 * @property string|null $severity blocker, major or minor
 * @property string $status new, triaged, fixing, fixed, wont_fix or duplicate
 * @property bool $ease_of_use
 * @property int|null $duplicate_of_id
 * @property int|null $assignee_id
 * @property string|null $issue_url
 * @property string|null $triage_note
 * @property Carbon|null $triaged_at
 * @property Carbon|null $fixed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 * @property-read User|null $assignee
 * @property-read ProblemReport|null $duplicateOf
 */
final class ProblemReport extends Model
{
    public const KINDS = ['broken', 'hard', 'idea'];

    public const SEVERITIES = ['blocker', 'major', 'minor'];

    public const STATUSES = ['new', 'triaged', 'fixing', 'fixed', 'wont_fix', 'duplicate'];

    /** Statuses that are done with: nothing more to fix. */
    public const CLOSED = ['fixed', 'wont_fix', 'duplicate'];

    public const MAX_SCREENSHOT_KB = 5 * 1024;

    protected $fillable = ['uuid', 'user_id', 'kind', 'body', 'context', 'screenshot_path', 'severity', 'status', 'ease_of_use', 'duplicate_of_id', 'assignee_id', 'issue_url', 'triage_note', 'triaged_at', 'fixed_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['context' => 'array', 'ease_of_use' => 'boolean', 'triaged_at' => 'datetime', 'fixed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** @return BelongsTo<ProblemReport, $this> */
    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_id');
    }

    /** @return HasMany<ProblemReport, $this> */
    public function duplicates(): HasMany
    {
        return $this->hasMany(self::class, 'duplicate_of_id');
    }

    public function open(): bool
    {
        return ! in_array($this->status, self::CLOSED, true);
    }
}
