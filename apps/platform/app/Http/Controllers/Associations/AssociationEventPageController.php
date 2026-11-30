<?php

declare(strict_types=1);

namespace App\Http\Controllers\Associations;

use App\Associations\AssociationActivities;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * An association event's own page (C21.7): the link an association shares.
 * Signed out, it shows the event and the public price, and signing in
 * comes back here; signed in, the person's price and Register.
 */
final class AssociationEventPageController extends Controller
{
    public function show(string $event, Request $request, AssociationActivities $activities): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            $request->session()->put('url.intended', $request->fullUrl());

            return Inertia::render('public/association-event', $activities->page($event, null));
        }

        return Inertia::render('association/event', $activities->page($event, $user));
    }
}
