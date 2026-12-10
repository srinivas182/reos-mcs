<?php

declare(strict_types=1);

namespace App\Site;

use App\Models\SiteMedia;
use App\Models\SitePage;
use App\Models\SitePost;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The website's media library (S22, A22.3). Every upload is decoded and
 * re-drawn as WebP no wider than 2400 px, so nothing inside the original
 * file (scripts, location metadata, oversized images) reaches visitors.
 */
final readonly class SiteMediaLibrary
{
    public const MAX_WIDTH = 2400;

    public const MIN_WIDTH = 600;

    public function __construct(private AuditLogger $audit) {}

    /** @param  array{en: string, es: string}  $alt */
    public function upload(UploadedFile $file, array $alt, User $actor): SiteMedia
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw ValidationException::withMessages(['image' => __('website.media.errors.image')]);
        }

        [$width, $height] = [imagesx($source), imagesy($source)];
        if ($width < self::MIN_WIDTH) {
            throw ValidationException::withMessages(['image' => __('website.media.errors.small', ['min' => self::MIN_WIDTH])]);
        }

        $scale = min(1, self::MAX_WIDTH / $width);
        $canvas = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, imagesx($canvas), imagesy($canvas), $width, $height);

        ob_start();
        imagewebp($canvas, null, 82);
        $webp = (string) ob_get_clean();

        $path = 'site/media/'.Str::lower(Str::random(20)).'.webp';
        Storage::put($path, $webp);

        $media = SiteMedia::query()->create([
            'path' => $path, 'width' => imagesx($canvas), 'height' => imagesy($canvas), 'bytes' => strlen($webp), 'alt' => $alt, 'uploaded_by' => $actor->id,
        ]);
        $this->audit->record('site.media_uploaded', 'site_media', (string) $media->id, ['bytes' => $media->bytes], $actor);

        return $media;
    }

    /** @param  array{en: string, es: string}  $alt */
    public function describe(SiteMedia $media, array $alt, User $actor): SiteMedia
    {
        $media->update(['alt' => $alt]);
        $this->audit->record('site.media_described', 'site_media', (string) $media->id, [], $actor);

        return $media;
    }

    /** Removes an image nothing uses; it can be brought back (soft delete). */
    public function remove(SiteMedia $media, User $actor): void
    {
        if ($this->inUse($media)) {
            throw ValidationException::withMessages(['image' => __('website.media.errors.inUse')]);
        }
        $media->delete();
        $this->audit->record('site.media_removed', 'site_media', (string) $media->id, [], $actor);
    }

    public function restore(SiteMedia $media, User $actor): void
    {
        $media->restore();
        $this->audit->record('site.media_restored', 'site_media', (string) $media->id, [], $actor);
    }

    /** Whether a page (published or draft) or a post shows this image. */
    public function inUse(SiteMedia $media): bool
    {
        if (SitePost::query()->where('cover_media_id', $media->id)->exists()) {
            return true;
        }

        foreach (SitePage::query()->get(['blocks', 'draft_blocks']) as $page) {
            foreach ([...$page->blocks, ...($page->draft_blocks ?? [])] as $block) {
                $settings = is_array($block['settings'] ?? null) ? $block['settings'] : [];
                if (($settings['image'] ?? null) === (string) $media->id) {
                    return true;
                }
            }
        }

        return false;
    }
}
