<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Monitoring\PlatformHealth;
use App\Services\Audit\AuditLogger;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Platform health (B18.2, back office): services, queues, errors, integrations and alerts. */
final class PlatformHealthController extends Controller
{
    public function __invoke(PlatformHealth $health): Response
    {
        return Inertia::render('admin/health/index', ['health' => $health->board()]);
    }

    /** Puts a failed job back on its queue (S23.13, B314). */
    public function retry(string $job, #[CurrentUser] User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $job)->exists(), 404);
        Artisan::call('queue:retry', ['id' => [$job]]);
        $audit->record('queue.retried', 'failed_job', $job, [], $user);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('health.queues.retried')]);

        return back();
    }
}
