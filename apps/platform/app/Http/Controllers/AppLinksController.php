<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mobile\AppLinks;
use Illuminate\Http\JsonResponse;

/**
 * The association files for universal links and App Links (C21.6, ADR 0110),
 * on every REOS address. Served as JSON with no redirect, as Apple and
 * Google require; 404 until the store accounts' values are set.
 */
final class AppLinksController extends Controller
{
    public function apple(): JsonResponse
    {
        return self::json(AppLinks::apple());
    }

    public function android(): JsonResponse
    {
        return self::json(AppLinks::android());
    }

    /** @param  array<mixed>|null  $file */
    private static function json(?array $file): JsonResponse
    {
        abort_if($file === null, 404);

        // Apple's CDN and Google's verifier fetch these; an hour keeps them fresh after a change.
        return response()->json($file, 200, ['Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES);
    }
}
