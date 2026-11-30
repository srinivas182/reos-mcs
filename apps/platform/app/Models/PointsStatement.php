<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

/**
 * A brokerage's monthly points statement (B21.5, ADR 0109): the points its
 * campaigns gave and its agents spent with its mentors, at 1 point = 1 cent.
 * Closed on the 1st for the month before; settled when the brokerage pays.
 *
 * @property int $id
 * @property string $uuid
 * @property int $organisation_id
 * @property CarbonImmutable $month the first day of the month it covers
 * @property int $campaign_points
 * @property int $session_points
 * @property int $total_points
 * @property list<array{kind: string, label: string, team: string|null, count: int, points: int}> $lines
 * @property string $status due or paid
 * @property CarbonImmutable $closed_at
 * @property CarbonImmutable|null $paid_at
 * @property int|null $paid_by
 * @property string|null $payment_note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
final class PointsStatement extends Model
{
    public const DUE = 'due';

    public const PAID = 'paid';

    protected $fillable = ['uuid', 'organisation_id', 'month', 'campaign_points', 'session_points', 'total_points', 'lines', 'status', 'closed_at', 'paid_at', 'paid_by', 'payment_note'];

    protected $attributes = ['status' => self::DUE];

    protected function casts(): array
    {
        return [
            'month' => 'immutable_date', 'campaign_points' => 'integer', 'session_points' => 'integer', 'total_points' => 'integer', 'lines' => 'array',
            'closed_at' => 'immutable_datetime', 'paid_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime',
        ];
    }
}
