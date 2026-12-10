<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Website;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SiteMediaRequest;
use App\Models\SiteMedia;
use App\Models\User;
use App\Site\SiteMediaLibrary;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

/** The website's media library (S22, A22.3; super admin). */
final class SiteMediaController extends Controller
{
    public function index(SiteMediaLibrary $library): Response
    {
        return Inertia::render('admin/website/media', [
            'media' => SiteMedia::query()->latest()->limit(300)->get()
                ->map(static fn (SiteMedia $m): array => [...$m->forPage(), 'bytes' => $m->bytes, 'inUse' => $library->inUse($m), 'created_at' => $m->created_at?->toIso8601String()])
                ->values()->all(),
            'minWidth' => SiteMediaLibrary::MIN_WIDTH,
        ]);
    }

    public function store(SiteMediaRequest $request, SiteMediaLibrary $library, #[CurrentUser] User $actor): RedirectResponse
    {
        $file = $request->file('image');
        abort_unless($file instanceof UploadedFile, 422);
        $library->upload($file, $request->alt(), $actor);

        return back();
    }

    public function update(SiteMediaRequest $request, SiteMedia $media, SiteMediaLibrary $library, #[CurrentUser] User $actor): RedirectResponse
    {
        $library->describe($media, $request->alt(), $actor);

        return back();
    }

    public function destroy(SiteMedia $media, SiteMediaLibrary $library, #[CurrentUser] User $actor): RedirectResponse
    {
        $library->remove($media, $actor);

        return back();
    }

    public function restore(int $media, SiteMediaLibrary $library, #[CurrentUser] User $actor): RedirectResponse
    {
        $library->restore(SiteMedia::withTrashed()->findOrFail($media), $actor);

        return back();
    }
}
