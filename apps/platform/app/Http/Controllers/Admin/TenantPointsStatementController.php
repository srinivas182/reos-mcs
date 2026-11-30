<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrganisationType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Rewards\StatementPaidRequest;
use App\Models\Organisation;
use App\Models\User;
use App\Rewards\PointsStatements;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * A brokerage's points statements on its Plan tab (B21.5, screen 60): REOS
 * marks one paid when the brokerage's invoice is paid.
 */
final class TenantPointsStatementController extends Controller
{
    public function paid(StatementPaidRequest $request, Organisation $tenant, string $statement, #[CurrentUser] User $actor, PointsStatements $statements): RedirectResponse
    {
        abort_unless($tenant->type === OrganisationType::Brokerage, 404);
        $statements->markPaid($tenant, $statement, $actor, $request->string('note')->toString());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('rewards.statements.markedPaid')]);

        return back();
    }
}
