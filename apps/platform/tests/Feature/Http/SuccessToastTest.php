<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

uses(RefreshDatabase::class);

/** A controller's `->with('success', …)` reaches the person as a toast (S23.11, B248). */
it('shows a success flash as a toast on the next page', function () {
    Route::middleware(['web'])->get('/_toast-check', fn () => Inertia::render('public/group', ['name' => 'Group', 'members' => 1]));

    // What `->with('success', …)` leaves in the session for the next request.
    $page = $this->withSession(['success' => 'Approval saved.'])->get('/_toast-check')->assertOk()->viewData('page');
    expect($page['flash']['toast'] ?? null)->toBe(['type' => 'success', 'message' => 'Approval saved.']);

    $this->flushSession();
    expect($this->get('/_toast-check')->assertOk()->viewData('page')['flash'] ?? [])->not->toHaveKey('toast');
});
