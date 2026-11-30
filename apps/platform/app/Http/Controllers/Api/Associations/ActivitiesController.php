<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Associations;

use App\Associations\AssociationActivities;
use App\Associations\AssociationMembers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Associations\AttendanceRequest;
use App\Http\Requests\Associations\CompletionRequest;
use App\Http\Requests\Associations\EventRequest;
use App\Http\Requests\Associations\MembersActionRequest;
use App\Http\Requests\Associations\ProgramRequest;
use App\Http\Requests\Associations\ProgramStatusRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/**
 * Association events with CE, programs, sponsorships and reports (A18.1b, ADR 0089).
 */
final class ActivitiesController extends Controller
{
    /**
     * Events.
     *
     * Upcoming events and the last 90 days. `ce` is null for an event that isn't for CE.
     *
     * @response array{data: list<array{id: string, title: string, about: string|null, format: string, starts_at: string, minutes: int, place: string|null, join_url: string|null, capacity: int|null, ce: array{course_number: string, hours: float, course_code: string|null}|null, status: string, going: int, attended: int, mine: string|null, price: array{member: int|null, public: int|null}, my_price: int|null, checkout_url: string|null, share_url: string|null}>}
     */
    public function events(#[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        return response()->json(['data' => $activities->events($members->associationOf($user))]);
    }

    /**
     * Schedule an event.
     *
     * For CE, give the approved course number and its hours together (422 `ce_hours` otherwise).
     *
     * @status 201
     *
     * @response array{data: array{id: string}}
     */
    public function schedule(EventRequest $request, #[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        return response()->json(['data' => ['id' => $activities->schedule($members->associationOf($user), $user, $request->values())->uuid]], 201);
    }

    /**
     * Cancel an event.
     *
     * @response array{cancelled: bool}
     */
    public function cancel(MembersActionRequest $request, string $event, #[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        $activities->cancel($members->associationOf($user), $user, $event);

        return response()->json(['cancelled' => true]);
    }

    /**
     * Who's going.
     *
     * @response array{data: list<array{id: int, name: string, attended: bool}>}
     */
    public function roster(string $event, #[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        return response()->json(['data' => $activities->roster($members->associationOf($user), $event)]);
    }

    /**
     * Who came.
     *
     * Each attendee of a CE event gets the completion in their CE wallet; someone unticked loses it. After the event only (422 `event`).
     *
     * @response array{data: array{attended: int, ce_issued: int}}
     */
    public function attendance(AttendanceRequest $request, string $event, #[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        return response()->json(['data' => $activities->attendance($members->associationOf($user), $user, $event, $request->ids())]);
    }

    /**
     * Programs and sponsorships.
     *
     * The association's programs, and its sponsor pools and codes.
     *
     * @response array{data: array{programs: list<array{id: string, title: string, about: string|null, audience: string, starts_on: string|null, ends_on: string|null, capacity: int|null, status: string, enrolled: int, completed: int, mine: string|null}>, sponsorships: array{credits: int, seats: int, funded: bool, codes: list<array{code: string, state_code: string, seats: int, used: int, active: bool, expires_at: string|null}>}}}
     */
    public function programs(#[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        $association = $members->associationOf($user);

        return response()->json(['data' => ['programs' => $activities->programs($association), 'sponsorships' => $activities->sponsorships($association)]]);
    }

    /**
     * Create a program.
     *
     * @status 201
     *
     * @response array{data: array{id: string}}
     */
    public function createProgram(ProgramRequest $request, #[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        return response()->json(['data' => ['id' => $activities->createProgram($members->associationOf($user), $user, $request->values())->uuid]], 201);
    }

    /**
     * Open or close a program.
     *
     * @response array{status: string}
     */
    public function programStatus(ProgramStatusRequest $request, string $program, #[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        $activities->setProgramStatus($members->associationOf($user), $user, $program, $request->string('status')->toString());

        return response()->json(['status' => $request->string('status')->toString()]);
    }

    /**
     * Who's enrolled.
     *
     * @response array{data: list<array{id: int, name: string, status: string}>}
     */
    public function enrolments(string $program, #[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        return response()->json(['data' => $activities->enrolments($members->associationOf($user), $program)]);
    }

    /**
     * Mark a member's program completed.
     *
     * @response array{data: list<array{id: int, name: string, status: string}>}
     */
    public function complete(CompletionRequest $request, string $program, #[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        $association = $members->associationOf($user);
        $activities->complete($association, $user, $program, $request->integer('user_id'), $request->boolean('completed'));

        return response()->json(['data' => $activities->enrolments($association, $program)]);
    }

    /**
     * Reports.
     *
     * Members and sign-in, CE across members, events, programs and sponsorships.
     *
     * @response array{data: array{members: array{active: int, linked: int, sign_in_rate: int}, ce: array{done: int, on_track: int, behind: int, overdue: int, no_licence: int, not_linked: int}, events: array{held: int, going: int, attended: int, ce_hours: float}, programs: array{open: int, enrolled: int, completed: int}, sponsorships: array{credits: int, seats: int, codes_used: int}}}
     */
    public function reports(#[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): JsonResponse
    {
        return response()->json(['data' => $activities->reports($members->associationOf($user))]);
    }
}
