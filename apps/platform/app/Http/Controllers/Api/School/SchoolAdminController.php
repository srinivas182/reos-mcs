<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\School;

use App\Http\Controllers\Controller;
use App\Http\Requests\School\CeReportRequest;
use App\Http\Requests\School\InstructorShareRequest;
use App\Http\Requests\School\LicenceFixRequest;
use App\Http\Requests\School\SchoolActionRequest;
use App\Http\Requests\School\SchoolSettingsRequest;
use App\Licences\Ce\CeReporting;
use App\Models\CeReport;
use App\Models\User;
use App\Schools\SchoolSettings;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * School admin (A18.2, ADR 0090): CE reporting to TREC with TREC's status
 * per batch, fixing rejected completions, and the school's settings.
 */
final class SchoolAdminController extends Controller
{
    /**
     * CE reporting.
     *
     * Ready completions (with any problem), rejected ones (with TREC's reason, a corrected licence number and when the student was asked), and the reports with TREC's status.
     *
     * @response array{data: array{ready: list<array{completion: int, student: string, licence: string|null, course: string, course_number: string|null, hours: float, completed_on: string, problem: string|null, rejected: string|null, fixed: bool, asked_at: string|null}>, rejected: list<array{completion: int, student: string, licence: string|null, course: string, course_number: string|null, hours: float, completed_on: string, problem: string|null, rejected: string|null, fixed: bool, asked_at: string|null}>, reports: list<array{id: string, from_on: string, to_on: string, method: string, status: string, reference: string|null, trec_status: string|null, trec_checked_at: string|null, count: int, reported: int, rejected: int, created_by: string|null, created_at: string|null, lines: list<array{completion: int, student: string, course: string, status: string, reason: string|null}>}>, reos: string}}
     */
    public function ceReports(#[CurrentUser] User $user, SchoolSettings $settings, CeReporting $reporting): JsonResponse
    {
        return response()->json(['data' => $reporting->overview($settings->schoolOf($user))]);
    }

    /**
     * Submit a batch.
     *
     * The Ready completions finished in the range: TREC's file to upload, or REOS submits (with the school's authority) and reads back TREC's status per completion.
     *
     * @status 201
     *
     * @response array{data: array{id: string, status: string, reference: string|null, trec_status: string|null}}
     */
    public function submit(CeReportRequest $request, #[CurrentUser] User $user, SchoolSettings $settings, CeReporting $reporting): JsonResponse
    {
        $report = $reporting->create($settings->schoolOf($user), $user, $request->string('from_on')->toString(), $request->string('to_on')->toString(), $request->string('method')->toString());

        return response()->json(['data' => ['id' => $report->uuid, 'status' => $report->status, 'reference' => $report->reference, 'trec_status' => $report->trec_status]], 201);
    }

    /**
     * Check TREC's status.
     *
     * For a report REOS submitted: accepted completions are reported; rejected ones return to Ready with TREC's reason.
     *
     * @response array{data: array{answered: bool, trec_status: string|null}}
     */
    public function check(SchoolActionRequest $request, string $report, #[CurrentUser] User $user, SchoolSettings $settings, CeReporting $reporting): JsonResponse
    {
        $found = CeReport::query()->where('organisation_id', $settings->schoolOf($user)->id)->where('uuid', $report)->firstOrFail();
        $answered = $reporting->checkStatus($found, $user);

        return response()->json(['data' => ['answered' => $answered, 'trec_status' => $found->refresh()->trec_status]]);
    }

    /**
     * Fix a licence number.
     *
     * The corrected TREC licence number for a rejected completion; it goes in the next batch. Empty clears it.
     *
     * @response array{fixed: bool}
     */
    public function fix(LicenceFixRequest $request, int $completion, #[CurrentUser] User $user, SchoolSettings $settings, CeReporting $reporting): JsonResponse
    {
        $number = $request->input('licence_number');
        $reporting->fixLicence($settings->schoolOf($user), $completion, is_string($number) ? $number : null, $user);

        return response()->json(['fixed' => is_string($number) && $number !== '']);
    }

    /**
     * Ask the student.
     *
     * Asks the student to check their licence number in REOS. Once a day (422 `completion`).
     *
     * @response array{asked: bool}
     */
    public function ask(SchoolActionRequest $request, int $completion, #[CurrentUser] User $user, SchoolSettings $settings, CeReporting $reporting): JsonResponse
    {
        $reporting->askStudent($settings->schoolOf($user), $completion, $user);

        return response()->json(['asked' => true]);
    }

    /**
     * School settings.
     *
     * @response array{data: array{trec_provider_number: string|null, contact_name: string|null, contact_email: string|null, contact_phone: string|null, ce_authority: bool, ce_authority_by: string|null, ce_authority_at: string|null, instructor_share: int}}
     */
    public function settings(#[CurrentUser] User $user, SchoolSettings $settings): JsonResponse
    {
        return response()->json(['data' => SchoolSettings::of($settings->schoolOf($user))]);
    }

    /**
     * Save school settings.
     *
     * The instructors' share of paid sessions applies to session prices saved from now.
     *
     * @response array{data: array{trec_provider_number: string|null, contact_name: string|null, contact_email: string|null, contact_phone: string|null, ce_authority: bool, ce_authority_by: string|null, ce_authority_at: string|null, instructor_share: int}}
     */
    public function saveSettings(SchoolSettingsRequest $request, #[CurrentUser] User $user, SchoolSettings $settings): JsonResponse
    {
        return response()->json(['data' => $settings->save($settings->schoolOf($user), $request->values(), $user)]);
    }

    /**
     * Instructors and their shares.
     *
     * Each instructor's own share of paid sessions, or null when they take the school's default (C21.7).
     *
     * @response array{data: list<array{user_id: int, name: string, share: int|null, effective: int}>}
     */
    public function instructors(#[CurrentUser] User $user, SchoolSettings $settings): JsonResponse
    {
        return response()->json(['data' => $settings->instructors($settings->schoolOf($user))]);
    }

    /**
     * Set an instructor's share.
     *
     * `percent` from 0 to 100, or null to use the school's default. Their session products pay it from the next sale; it's audited.
     *
     * @response array{data: list<array{user_id: int, name: string, share: int|null, effective: int}>}
     */
    public function setShare(InstructorShareRequest $request, int $instructor, #[CurrentUser] User $user, SchoolSettings $settings): JsonResponse
    {
        return response()->json(['data' => $settings->setShare($settings->schoolOf($user), $user, $instructor, $request->percent())]);
    }
}
