<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * A partner's app review or contract for an integration, tracked to approval (B18.3).
 *
 * @property string $integration_id
 * @property string $status not_needed, not_started, submitted, in_review, changes_requested or approved
 * @property string|null $reference
 * @property Carbon|null $submitted_on
 * @property Carbon|null $decided_on
 * @property string|null $notes
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class IntegrationReview extends Model
{
    public const STATUSES = ['not_needed', 'not_started', 'submitted', 'in_review', 'changes_requested', 'approved'];

    protected $primaryKey = 'integration_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['integration_id', 'status', 'reference', 'submitted_on', 'decided_on', 'notes', 'updated_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['submitted_on' => 'date', 'decided_on' => 'date'];
    }
}
