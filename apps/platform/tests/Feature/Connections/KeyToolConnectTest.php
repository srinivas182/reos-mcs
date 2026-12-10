<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Integrations\IntegrationMode;
use App\Models\IntegrationSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Key-based tools (Follow Up Boss) have no sign-in page (S23.1): the old
 * sign-in link goes back to Connections, where the key goes in, instead of
 * a server error.
 */

it('sends a key-based tool back to Connections instead of a sign-in page', function () {
    IntegrationSetting::query()->create(['integration_id' => 'follow-up-boss', 'mode' => IntegrationMode::Simulator]);
    $james = User::factory()->withRole(Role::Agent)->create(['name' => 'James Miller']);

    $this->actingAs($james)->get('/connections/follow-up-boss/connect')->assertRedirect(route('connections.index'));
});

it('defines the content disk the studio and social posts write to', function () {
    expect(config('filesystems.disks.content'))->toBeArray()
        ->and(config('filesystems.disks.content.driver'))->toBeIn(['local', 's3']);
});
