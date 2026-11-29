<?php

declare(strict_types=1);

namespace App\Http\Controllers\Beta;

use App\Beta\ProblemReports;
use App\Http\Controllers\Controller;
use App\Http\Requests\Beta\ProblemReportRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/** "Report a problem" on the web (B19.4): the person menu's sheet posts here. */
final class ProblemReportController extends Controller
{
    public function store(ProblemReportRequest $request, ProblemReports $reports, #[CurrentUser] User $user): RedirectResponse
    {
        $reports->submit($user, 'web', $request->string('kind')->toString(), $request->string('body')->trim()->toString(), $request->context(), $request->screenshot());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('problems.sent')]);

        return back();
    }
}
