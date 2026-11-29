<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * One run of the member sync (A18.1a): what changed, or why it failed.
 *
 * @property int $id
 * @property int $organisation_id
 * @property string $source simulator, csv or api
 * @property string $status done or failed
 * @property int $added
 * @property int $updated
 * @property int $dropped
 * @property int $linked
 * @property string|null $error
 * @property int|null $run_by
 * @property Carbon $started_at
 * @property Carbon|null $finished_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class AssociationMemberSync extends Model
{
    protected $fillable = ['organisation_id', 'source', 'status', 'added', 'updated', 'dropped', 'linked', 'error', 'run_by', 'started_at', 'finished_at'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }
}
