<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Identity\DeviceInfo;
use App\Models\User;
use App\Services\Authorization\Memberships;
use App\Services\Identity\DeviceSessions;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/** S23.17 gap 1: the API's admin endpoints need two-step, as the web's do. */
function securityPhoneToken(User $user): string
{
    return app(DeviceSessions::class)->issue($user, new DeviceInfo('0f8fad5b-d9cb-469f-a165-70867728950e', 'Pixel 9', 'android'), 'phone', false)['token'];
}

it('refuses a broker without two-step on the API admin endpoints', function (string $path) {
    $broker = User::factory()->withRole(Role::Broker)->create();

    $this->withToken(securityPhoneToken($broker))->getJson($path)
        ->assertForbidden()
        ->assertJsonPath('reason', 'roles.errors.twoStepRequired');
})->with(['/api/v1/organisation/ce', '/api/v1/organisation/roster', '/api/v1/organisation/staff']);

it('refuses even when the phone has chosen a non-admin role', function () {
    $broker = User::factory()->withRole(Role::Broker)->create();
    $brokerage = (app(Memberships::class)->of($broker)[0] ?? null)?->organisation;
    expect($brokerage)->not->toBeNull();
    app(Memberships::class)->grant($broker, Role::Agent, $brokerage);
    $token = securityPhoneToken($broker);

    $this->withToken($token)->putJson('/api/v1/me/active-role', ['role' => 'agent', 'organisation_id' => $brokerage?->id])->assertOk();

    $this->withToken($token)->getJson('/api/v1/organisation/ce')
        ->assertForbidden()
        ->assertJsonPath('reason', 'roles.errors.twoStepRequired');
});

it('lets a broker with two-step in', function () {
    $broker = User::factory()->withTwoFactor()->withRole(Role::Broker)->create();

    $this->withToken(securityPhoneToken($broker))->getJson('/api/v1/organisation/ce')->assertOk();
});

it('leaves personal endpoints open to an admin without two-step, so the app can send them to set it up', function () {
    $broker = User::factory()->withRole(Role::Broker)->create();

    $this->withToken(securityPhoneToken($broker))->getJson('/api/v1/me')->assertOk();
});
