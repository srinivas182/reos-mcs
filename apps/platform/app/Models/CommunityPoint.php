<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Points a member earned inside a community (B21.5, ADR 0109), for its
 * leaderboard. Never money and never redeemable: a provider-led community
 * gives agents nothing of value (RESPA §8).
 *
 * @property int $id
 * @property int $community_id
 * @property int $user_id
 * @property string $reason post or attended
 * @property int $points
 * @property string $reference what earned them, once (post:12, session:4:7)
 * @property CarbonImmutable $created_at
 * @property-read User $user
 */
final class CommunityPoint extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['community_id', 'user_id', 'reason', 'points', 'reference'];

    protected function casts(): array
    {
        return ['points' => 'integer', 'created_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
