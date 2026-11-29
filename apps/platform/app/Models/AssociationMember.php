<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member record from the association's membership system (A18.1a).
 *
 * @property int $id
 * @property int $organisation_id
 * @property string $nrds_id
 * @property string $first_name
 * @property string $last_name
 * @property string|null $email
 * @property string $member_type realtor, realtor_associate, affiliate or broker
 * @property string $status active, suspended or dropped
 * @property string|null $local_association
 * @property string|null $office_name
 * @property string|null $licence_number
 * @property Carbon|null $joined_on
 * @property Carbon|null $paid_through
 * @property int|null $user_id
 * @property Carbon|null $linked_at
 * @property Carbon $synced_at
 * @property Carbon|null $dropped_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 */
final class AssociationMember extends Model
{
    public const TYPES = ['realtor', 'realtor_associate', 'affiliate', 'broker'];

    public const STATUSES = ['active', 'suspended', 'dropped'];

    protected $fillable = ['organisation_id', 'nrds_id', 'first_name', 'last_name', 'email', 'member_type', 'status', 'local_association', 'office_name', 'licence_number', 'joined_on', 'paid_through', 'user_id', 'linked_at', 'synced_at', 'dropped_at'];

    protected function casts(): array
    {
        return ['joined_on' => 'date', 'paid_through' => 'date', 'linked_at' => 'datetime', 'synced_at' => 'datetime', 'dropped_at' => 'datetime'];
    }

    public function name(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
