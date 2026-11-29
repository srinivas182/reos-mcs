<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Certification\Certification;
use App\Certification\CertificationSuite;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IntegrationReviewRequest;
use App\Integrations\IntegrationDefinition;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Integration certification (B18.3, back office, from Integrations): runs, evidence and partner reviews. */
final class CertificationController extends Controller
{
    public function index(Certification $certification): Response
    {
        return Inertia::render('admin/integrations/certification', $certification->board());
    }

    public function run(IntegrationDefinition $integration, Request $request, CertificationSuite $suite, #[CurrentUser] User $user): RedirectResponse
    {
        $request->validate(['level' => ['required', Rule::in(CertificationSuite::LEVELS)], 'connection' => ['nullable', 'integer']]);
        $run = $suite->run($integration->id, $request->string('level')->toString(), $user, $request->filled('connection') ? $request->integer('connection') : null);
        Inertia::flash('toast', ['type' => $run->status === 'passed' ? 'success' : 'error', 'message' => __('certification.ran.'.$run->status)]);

        return back();
    }

    public function review(IntegrationDefinition $integration, IntegrationReviewRequest $request, Certification $certification, #[CurrentUser] User $user): RedirectResponse
    {
        $certification->review($integration->id, $request->values(), $user);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('certification.reviewSaved')]);

        return back();
    }
}
