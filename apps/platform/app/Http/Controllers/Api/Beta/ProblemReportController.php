<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Beta;

use App\Beta\ProblemReports;
use App\Http\Controllers\Controller;
use App\Http\Requests\Beta\ProblemReportRequest;
use App\Http\Resources\Beta\ProblemReportResource;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/** "Report a problem" from the phone (B19.4, ADR 0100). */
final class ProblemReportController extends Controller
{
    /**
     * Report a problem.
     *
     * Sends what went wrong, with where it happened (`context`) and an
     * optional screenshot (PNG, JPEG or WebP, up to 5 MB, as multipart).
     * The person's role and organisation come from REOS, not from `context`.
     */
    public function store(ProblemReportRequest $request, ProblemReports $reports, #[CurrentUser] User $user): JsonResponse
    {
        $report = $reports->submit($user, 'phone', $request->string('kind')->toString(), $request->string('body')->trim()->toString(), $request->context(), $request->screenshot());

        return (new ProblemReportResource($report))->response()->setStatusCode(201);
    }
}
