<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\Associations;

use App\Associations\AssociationActivities;
use App\Http\Controllers\Controller;
use App\Http\Requests\Associations\MembersActionRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;

/** A member's associations (A18.1b): events to register for, programs to join. Active linked members only. */
final class MyAssociationController extends Controller
{
    /**
     * My associations.
     *
     * Each association the person is an active member of, with upcoming events and open programs, and their own registration and enrolment. A CE event says its course number and hours.
     *
     * @response array{data: list<array{id: int, name: string, nrds_id: string, events: list<array{id: string, title: string, about: string|null, format: string, starts_at: string, minutes: int, place: string|null, join_url: string|null, capacity: int|null, ce: array{course_number: string, hours: float, course_code: string|null}|null, status: string, going: int, attended: int, mine: string|null, price: array{member: int|null, public: int|null}, my_price: int|null, checkout_url: string|null, share_url: string|null}>, programs: list<array{id: string, title: string, about: string|null, audience: string, starts_on: string|null, ends_on: string|null, capacity: int|null, status: string, enrolled: int, completed: int, mine: string|null}>}>}
     */
    public function show(#[CurrentUser] User $user, AssociationActivities $activities): JsonResponse
    {
        return response()->json(['data' => $activities->mine($user)]);
    }

    /**
     * Register for an event.
     *
     * Members register for any event; anyone else only for an event with a public price (C21.7). A paid seat comes back `held` with `checkout_url`, and is the person's once checkout is paid. 422 `event` when it's full or has started.
     *
     * @response array{going: bool, status: string, checkout_url: string|null}
     */
    public function register(MembersActionRequest $request, string $event, #[CurrentUser] User $user, AssociationActivities $activities): JsonResponse
    {
        $result = $activities->register($user, $event, true);

        return response()->json(['going' => $result['status'] === 'going', ...$result]);
    }

    /**
     * Cancel my registration.
     *
     * A paid seat is refunded in full up to 24 hours before the start (422 `event` after that).
     *
     * @response array{going: bool}
     */
    public function unregister(MembersActionRequest $request, string $event, #[CurrentUser] User $user, AssociationActivities $activities): JsonResponse
    {
        $activities->register($user, $event, false);

        return response()->json(['going' => false]);
    }

    /**
     * Join a program.
     *
     * @response array{enrolled: bool}
     */
    public function enrol(MembersActionRequest $request, string $program, #[CurrentUser] User $user, AssociationActivities $activities): JsonResponse
    {
        $activities->enrol($user, $program, true);

        return response()->json(['enrolled' => true]);
    }

    /**
     * Leave a program.
     *
     * @response array{enrolled: bool}
     */
    public function leave(MembersActionRequest $request, string $program, #[CurrentUser] User $user, AssociationActivities $activities): JsonResponse
    {
        $activities->enrol($user, $program, false);

        return response()->json(['enrolled' => false]);
    }
}
