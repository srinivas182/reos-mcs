<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Enums\OrganisationType;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * "Team and routing" for the designated broker (S23.1): they oversee the
 * brokerage's teams, so the page opens its first team instead of a 404.
 */

it('opens the brokerage\'s first team for the designated broker', function () {
    $lone = Organisation::factory()->ofType(OrganisationType::Brokerage)->create(['name' => 'Lone Star Realty']);
    Organisation::factory()->ofType(OrganisationType::Team)->create(['name' => 'Okoye Team', 'parent_id' => $lone->id]);
    Organisation::factory()->ofType(OrganisationType::Team)->create(['name' => 'Zephyr Team', 'parent_id' => $lone->id]);
    $linda = User::factory()->withRole(Role::Broker, $lone)->withTwoFactor()->create(['name' => 'Linda Park']);

    $this->actingAs($linda)->get('/team')->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('team/routing')->where('routing.team', 'Okoye Team'));
});

it('is still not found for a brokerage without teams', function () {
    $solo = Organisation::factory()->ofType(OrganisationType::Brokerage)->create(['name' => 'Solo Realty']);
    $broker = User::factory()->withRole(Role::Broker, $solo)->withTwoFactor()->create();

    $this->actingAs($broker)->get('/team')->assertNotFound();
});
