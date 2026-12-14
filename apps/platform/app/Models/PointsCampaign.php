<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bonus campaign a brokerage funds (A13.3a), such as double points on CE in November.
 *
 * @property int $id
 * @property string $uuid
 * @property int $organisation_id
 * @property int|null $team_id a campaign for one team (B21.5); null for the whole brokerage
 * @property string $title
 * @property string $goal a goal key, or `all`
 * @property int $multiplier
 * @property CarbonImmutable $starts_on
 * @property CarbonImmutable $ends_on
 * @property int $budget
 * @property CarbonImmutable|null $planned_ends_on the end planned before it was ended early
 * @property int|null $planned_budget the budget planned before it was ended early
 * @property int $spent
 * @property int|null $created_by
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Organisation|null $team
 */
final class PointsCampaign extends Model
{
    protected $fillable = ['uuid', 'organisation_id', 'team_id', 'title', 'goal', 'multiplier', 'starts_on', 'ends_on', 'planned_ends_on', 'budget', 'planned_budget', 'spent', 'created_by'];

    protected $attributes = ['spent' => 0];

    protected function casts(): array
    {
        return ['multiplier' => 'integer', 'budget' => 'integer', 'spent' => 'integer', 'starts_on' => 'immutable_date', 'ends_on' => 'immutable_date', 'planned_ends_on' => 'immutable_date', 'planned_budget' => 'integer', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Organisation, $this> */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Organisation::class, 'team_id');
    }
}
