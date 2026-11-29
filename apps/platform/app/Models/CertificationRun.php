<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One run of an integration's certification suite (B18.3, ADR 0095).
 *
 * @property int $id
 * @property string $uuid
 * @property string $integration_id
 * @property string $level simulator, sandbox or live
 * @property string $status passed or failed
 * @property list<array{step: string, outcome: 'passed'|'failed'|'skipped', ms: int, detail: string|null}> $steps
 * @property array<string, mixed> $evidence
 * @property int|null $run_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $runner
 */
final class CertificationRun extends Model
{
    protected $fillable = ['uuid', 'integration_id', 'level', 'status', 'steps', 'evidence', 'run_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['steps' => 'array', 'evidence' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'run_by');
    }
}
