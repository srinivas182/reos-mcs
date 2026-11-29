<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A member in an association program (A18.1b).
 *
 * @property int $id
 * @property int $organisation_id
 * @property int $association_program_id
 * @property int $user_id
 * @property string $status enrolled, completed or left
 * @property Carbon|null $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $user
 */
final class AssociationProgramEnrolment extends Model
{
    protected $fillable = ['organisation_id', 'association_program_id', 'user_id', 'status', 'completed_at'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
