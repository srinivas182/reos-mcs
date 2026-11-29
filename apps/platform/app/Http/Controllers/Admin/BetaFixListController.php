<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Authorization\Role;
use App\Beta\ProblemReports;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TriageProblemReportRequest;
use App\Models\ProblemReport;
use App\Models\User;
use App\Services\Authorization\Memberships;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The beta fix list (B19.4, back office): every report, triaged daily. */
final class BetaFixListController extends Controller
{
    public function index(Request $request, ProblemReports $reports, Memberships $memberships): Response
    {
        $day = $request->string('day')->toString();
        $status = $request->string('status')->toString();

        return Inertia::render('admin/beta/index', [
            ...$reports->board(
                preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) === 1 ? CarbonImmutable::parse($day) : null,
                in_array($status, ['open', ...ProblemReport::STATUSES], true) ? $status : ($day === '' ? 'open' : null),
            ),
            'assignees' => $memberships->holders(Role::SuperAdmin)->map(static fn (User $u): array => ['id' => $u->id, 'name' => $u->name])->values(),
        ]);
    }

    public function triage(ProblemReport $report, TriageProblemReportRequest $request, ProblemReports $reports, #[CurrentUser] User $user): RedirectResponse
    {
        $reports->triage($report, $request->triage(), $user);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('problems.board.saved')]);

        return back();
    }

    public function screenshot(ProblemReport $report, ProblemReports $reports): StreamedResponse
    {
        return $reports->screenshot($report) ?? abort(404);
    }
}
