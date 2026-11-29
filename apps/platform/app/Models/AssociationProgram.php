<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * An association program (A18.1b): a new-agent program, a leadership academy, a mentoring cohort.
 *
 * @property int $id
 * @property string $uuid
 * @property int $organisation_id
 * @property string $title
 * @property string|null $about
 * @property string $audience all, new_agents or brokers
 * @property Carbon|null $starts_on
 * @property Carbon|null $ends_on
 * @property int|null $capacity
 * @property string $status open or closed
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class AssociationProgram extends Model
{
    public const AUDIENCES = ['all', 'new_agents', 'brokers'];

    protected $fillable = ['uuid', 'organisation_id', 'title', 'about', 'audience', 'starts_on', 'ends_on', 'capacity', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }
}
