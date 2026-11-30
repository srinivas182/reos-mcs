<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member's registration for an association event (A18.1b); attendance creates the CE completion.
 *
 * @property int $id
 * @property int $organisation_id
 * @property int $association_event_id
 * @property int $user_id
 * @property string $status going, held (waiting for payment, C21.7) or cancelled
 * @property string|null $price member or public, for a paid registration
 * @property int|null $order_id
 * @property Carbon|null $attended_at
 * @property int|null $ce_completion_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
final class AssociationEventRegistration extends Model
{
    protected $fillable = ['organisation_id', 'association_event_id', 'user_id', 'status', 'price', 'order_id', 'attended_at', 'ce_completion_id'];

    protected function casts(): array
    {
        return ['attended_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
