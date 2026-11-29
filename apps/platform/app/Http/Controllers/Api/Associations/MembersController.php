<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Associations;

use App\Associations\AssociationMembers;
use App\Associations\CsvMembershipFeed;
use App\Http\Controllers\Controller;
use App\Http\Requests\Associations\MemberImportRequest;
use App\Http\Requests\Associations\MembersActionRequest;
use App\Http\Requests\Associations\MembersQueryRequest;
use App\Http\Requests\Associations\NudgeRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;

/**
 * Association members (A18.1a, ADR 0088): the membership system's records
 * synced nightly (NRDS), linked to members who sign in with association
 * credentials, and their CE.
 */
final class MembersController extends Controller
{
    /**
     * Members.
     *
     * Counts, the last sync and a page of 50 records (search by name, email or NRDS number; filter by status).
     *
     * @response array{data: array{counts: array{active: int, suspended: int, dropped: int, linked: int, unlinked: int}, last_sync: array{source: string, status: string, added: int, updated: int, dropped: int, linked: int, error: string|null, at: string}|null, members: list<array{id: int, nrds_id: string, name: string, email: string|null, member_type: string, status: string, local_association: string|null, office_name: string|null, linked: bool, synced_at: string}>, total: int, mode: string}}
     */
    public function index(MembersQueryRequest $request, #[CurrentUser] User $user, AssociationMembers $members): JsonResponse
    {
        return response()->json(['data' => $members->board($members->associationOf($user), $request->text('q'), $request->text('status'), $request->integer('page', 1))]);
    }

    /**
     * Sync now.
     *
     * From the membership system (the simulator until the association's feed is connected). Records missing from the feed are dropped.
     *
     * @response array{data: array{source: string, status: string, added: int, updated: int, dropped: int, linked: int}}
     */
    public function sync(MembersActionRequest $request, #[CurrentUser] User $user, AssociationMembers $members): JsonResponse
    {
        $run = $members->sync($members->associationOf($user), $user);

        return response()->json(['data' => ['source' => $run->source, 'status' => $run->status, 'added' => $run->added, 'updated' => $run->updated, 'dropped' => $run->dropped, 'linked' => $run->linked]]);
    }

    /**
     * Preview a CSV import.
     *
     * What importing this file would do, without keeping anything: members added, updated, dropped (missing from the full export) and linked to accounts, and how many active members there would be. Send the same file to Import a CSV to apply it.
     *
     * @response array{data: array{added: int, updated: int, dropped: int, linked: int, total: int}}
     */
    public function preview(MemberImportRequest $request, #[CurrentUser] User $user, AssociationMembers $members): JsonResponse
    {
        $file = $request->file('file');
        $csv = $file instanceof UploadedFile ? (string) $file->get() : '';

        return response()->json(['data' => $members->preview($members->associationOf($user), new CsvMembershipFeed($csv))]);
    }

    /**
     * Import a CSV.
     *
     * A full export from the membership system: columns nrds_id, first_name and last_name are required; email, member_type, status, local_association, office_name, licence_number, joined_on and paid_through are read when present. Anyone missing is dropped.
     *
     * @response array{data: array{source: string, status: string, added: int, updated: int, dropped: int, linked: int}}
     */
    public function import(MemberImportRequest $request, #[CurrentUser] User $user, AssociationMembers $members): JsonResponse
    {
        $file = $request->file('file');
        $csv = $file instanceof UploadedFile ? (string) $file->get() : '';
        $run = $members->sync($members->associationOf($user), $user, new CsvMembershipFeed($csv));

        return response()->json(['data' => ['source' => $run->source, 'status' => $run->status, 'added' => $run->added, 'updated' => $run->updated, 'dropped' => $run->dropped, 'linked' => $run->linked]]);
    }

    /**
     * Member CE.
     *
     * Linked active members' CE against their Texas licence: done, on track, behind, overdue; most urgent first (up to 500).
     *
     * @response array{data: array{counts: array{done: int, on_track: int, behind: int, overdue: int, no_licence: int, not_linked: int}, members: list<array{id: int, nrds_id: string, name: string, office_name: string|null, ce: string, hours_done: float, hours_required: float, due_on: string|null, days_left: int|null, nudged_at: string|null}>}}
     */
    public function ce(MembersQueryRequest $request, #[CurrentUser] User $user, AssociationMembers $members): JsonResponse
    {
        return response()->json(['data' => $members->ce($members->associationOf($user), $request->text('ce'))]);
    }

    /**
     * Nudge about CE.
     *
     * The members listed, or everyone behind or overdue. Each member is nudged at most once a week.
     *
     * @response array{data: array{sent: int, skipped: int}}
     */
    public function nudge(NudgeRequest $request, #[CurrentUser] User $user, AssociationMembers $members): JsonResponse
    {
        return response()->json(['data' => $members->nudge($members->associationOf($user), $user, $request->ids())]);
    }
}
