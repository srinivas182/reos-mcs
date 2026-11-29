<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Monitoring\PlatformHealth;
use Inertia\Inertia;
use Inertia\Response;

/** Platform health (B18.2, back office): services, queues, errors, integrations and alerts. */
final class PlatformHealthController extends Controller
{
    public function __invoke(PlatformHealth $health): Response
    {
        return Inertia::render('admin/health/index', ['health' => $health->board()]);
    }
}
