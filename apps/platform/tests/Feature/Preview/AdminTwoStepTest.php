<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * On a preview server, admins reach the back office without two-step so
 * testers can try every role (S22). Everywhere else, two-step stays required.
 */

it('lets an admin in without two-step on a preview server', function () {
    config(['app.env' => 'preview', 'reos.preview' => true]);
    app()->detectEnvironment(fn () => 'preview');
    $ops = User::factory()->superAdmin()->create(['two_factor_confirmed_at' => null]);

    $this->actingAs($ops)->get('/admin/website')->assertOk();
});

it('still asks for two-step outside a preview', function () {
    config(['reos.preview' => false]);
    $ops = User::factory()->superAdmin()->create(['two_factor_confirmed_at' => null]);

    $this->actingAs($ops)->get('/admin/website')->assertRedirect(route('security.edit'));
});

it('never skips two-step in production, even with the preview switched on', function () {
    config(['app.env' => 'production', 'reos.preview' => true]);
    app()->detectEnvironment(fn () => 'production');
    $ops = User::factory()->superAdmin()->create(['two_factor_confirmed_at' => null]);

    $this->actingAs($ops)->get('/admin/website')->assertRedirect(route('security.edit'));
});
