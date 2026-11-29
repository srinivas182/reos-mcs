<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * A platform problem while it lasts (B18.2, ADR 0094).
 *
 * @property int $id
 * @property string $kind service, queue, errors or integration
 * @property string $subject
 * @property string|null $detail
 * @property Carbon $opened_at
 * @property Carbon|null $resolved_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class PlatformAlert extends Model
{
    protected $fillable = ['kind', 'subject', 'detail', 'opened_at', 'resolved_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'resolved_at' => 'datetime'];
    }
}
