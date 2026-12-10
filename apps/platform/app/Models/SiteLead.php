<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A contact or demo request from the website (S22).
 *
 * @property int $id
 * @property string $topic demo, question or partner
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $organisation
 * @property string|null $audience
 * @property string $message
 * @property string $locale
 * @property string $status new, replied or closed
 * @property string|null $note
 * @property int|null $handled_by
 * @property CarbonImmutable $created_at
 */
final class SiteLead extends Model
{
    public const TOPICS = ['demo', 'question', 'partner'];

    public const STATUSES = ['new', 'replied', 'closed'];

    protected $fillable = ['topic', 'name', 'email', 'phone', 'organisation', 'audience', 'message', 'locale', 'status', 'note', 'handled_by'];

    protected function casts(): array
    {
        return ['created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
