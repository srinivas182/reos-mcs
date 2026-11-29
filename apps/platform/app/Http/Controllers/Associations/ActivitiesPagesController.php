<?php

declare(strict_types=1);

namespace App\Http\Controllers\Associations;

use App\Associations\AssociationActivities;
use App\Associations\AssociationMembers;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/** Events, Programs and Reports on the web (A18.1b, association journey), and a member's associations. */
final class ActivitiesPagesController extends Controller
{
    public function events(#[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): Response
    {
        return Inertia::render('association/events', ['events' => $activities->events($members->associationOf($user))]);
    }

    public function programs(#[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): Response
    {
        $association = $members->associationOf($user);

        return Inertia::render('association/programs', ['programs' => $activities->programs($association), 'sponsorships' => $activities->sponsorships($association)]);
    }

    public function reports(#[CurrentUser] User $user, AssociationMembers $members, AssociationActivities $activities): Response
    {
        return Inertia::render('association/reports', ['reports' => $activities->reports($members->associationOf($user))]);
    }

    public function mine(#[CurrentUser] User $user, AssociationActivities $activities): Response
    {
        return Inertia::render('association/mine', ['associations' => $activities->mine($user)]);
    }
}
