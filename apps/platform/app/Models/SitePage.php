<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One page of the public website (S22, ADR 0114). `blocks` is what visitors
 * see; `draft_blocks` is the editor's unpublished version. Block shape:
 * see App\Site\SiteBlocks.
 *
 * @property int $id
 * @property string $slug
 * @property string $kind
 * @property array{en?: string, es?: string} $title
 * @property array{en?: string, es?: string} $description
 * @property list<array<string, mixed>> $blocks
 * @property list<array<string, mixed>>|null $draft_blocks
 * @property CarbonImmutable|null $published_at
 * @property int|null $updated_by
 */
final class SitePage extends Model
{
    protected $fillable = ['slug', 'kind', 'title', 'description', 'blocks', 'draft_blocks', 'published_at', 'updated_by'];

    protected function casts(): array
    {
        return [
            'title' => 'array',
            'description' => 'array',
            'blocks' => 'array',
            'draft_blocks' => 'array',
            'published_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
