<?php

declare(strict_types=1);

namespace App\Http\Controllers\Associations;

use App\Associations\AssociationMembers;
use App\Http\Controllers\Controller;
use App\Http\Requests\Associations\MembersQueryRequest;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

/** Members and Member CE on the web (A18.1a, association journey). */
final class MembersPagesController extends Controller
{
    public function members(MembersQueryRequest $request, #[CurrentUser] User $user, AssociationMembers $members): Response
    {
        return Inertia::render('association/members', [
            'board' => $members->board($members->associationOf($user), $request->text('q'), $request->text('status'), $request->integer('page', 1)),
            'filters' => ['q' => $request->text('q'), 'status' => $request->text('status')],
        ]);
    }

    public function ce(MembersQueryRequest $request, #[CurrentUser] User $user, AssociationMembers $members): Response
    {
        return Inertia::render('association/member-ce', ['ce' => $members->ce($members->associationOf($user), $request->text('ce')), 'filter' => $request->text('ce')]);
    }
}
