<?php

declare(strict_types=1);

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\SiteMedia;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

/** An image from the website's media library (S22, A22.3), always WebP, cached for a year. */
final class SiteMediaFileController extends Controller
{
    public function __invoke(int $media): Response
    {
        $file = SiteMedia::query()->find($media);
        abort_unless($file !== null && Storage::exists($file->path), 404);

        return response((string) Storage::get($file->path), 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
