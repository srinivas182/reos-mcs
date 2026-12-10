<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * A post on the website's blog (S22, A22.3), in English and Spanish.
 *
 * @property int $id
 * @property string $slug
 * @property array{en?: string, es?: string} $title
 * @property array{en?: string, es?: string} $summary
 * @property array{en?: string, es?: string} $body
 * @property int|null $cover_media_id
 * @property string $status draft or published
 * @property CarbonImmutable|null $published_at
 * @property int|null $updated_by
 * @property CarbonImmutable|null $updated_at
 * @property-read SiteMedia|null $cover
 */
final class SitePost extends Model
{
    use SoftDeletes;

    public const STATUSES = ['draft', 'published'];

    protected $fillable = ['slug', 'title', 'summary', 'body', 'cover_media_id', 'status', 'published_at', 'updated_by'];

    protected function casts(): array
    {
        return [
            'title' => 'array', 'summary' => 'array', 'body' => 'array',
            'published_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime', 'created_at' => 'immutable_datetime', 'deleted_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<SiteMedia, $this> */
    public function cover(): BelongsTo
    {
        return $this->belongsTo(SiteMedia::class, 'cover_media_id');
    }

    /** Published, and not set for later. */
    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at !== null && $this->published_at->isPast();
    }
}
