<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * An image in the website's media library (S22, A22.3): re-drawn as WebP
 * on upload, with alt text in English and Spanish.
 *
 * @property int $id
 * @property string $path
 * @property int $width
 * @property int $height
 * @property int $bytes
 * @property array{en?: string, es?: string} $alt
 * @property int|null $uploaded_by
 * @property CarbonImmutable|null $created_at
 */
final class SiteMedia extends Model
{
    use SoftDeletes;

    protected $table = 'site_media';

    protected $fillable = ['path', 'width', 'height', 'bytes', 'alt', 'uploaded_by'];

    protected function casts(): array
    {
        return ['alt' => 'array', 'created_at' => 'immutable_datetime', 'updated_at' => 'immutable_datetime', 'deleted_at' => 'immutable_datetime'];
    }

    /** @return array{id: int, url: string, alt: array{en: string, es: string}, width: int, height: int} */
    public function forPage(): array
    {
        return [
            'id' => $this->id,
            'url' => route('site.media', $this->id),
            'alt' => ['en' => $this->alt['en'] ?? '', 'es' => $this->alt['es'] ?? ''],
            'width' => $this->width,
            'height' => $this->height,
        ];
    }
}
