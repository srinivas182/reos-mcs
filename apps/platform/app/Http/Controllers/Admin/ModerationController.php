<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ModerationDecisionRequest;
use App\Models\User;
use App\Moderation\Moderation;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Moderation (B18.1a, back office): reported provider reviews and agent feedback, kept or removed. */
final class ModerationController extends Controller
{
    public function index(Moderation $moderation): Response
    {
        return Inertia::render('admin/moderation/index', $moderation->queue());
    }

    public function decide(string $kind, string $id, ModerationDecisionRequest $request, Moderation $moderation, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless(in_array($kind, Moderation::KINDS, true), 404);
        $moderation->decide($kind, $id, $request->string('decision')->toString() === 'remove', $request->note(), $user);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('moderation.decided')]);

        return back();
    }
}
