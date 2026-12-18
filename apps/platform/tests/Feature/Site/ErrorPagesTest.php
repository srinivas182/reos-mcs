<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows a plain error page with a way back, not a bare message (S23.8, B170)', function () {
    $this->get('/this-page-does-not-exist')->assertNotFound()->assertSee("We can't find that page")->assertSee('Go to the home page');

    $candidate = User::factory()->withRole(Role::Candidate)->create();
    $this->actingAs($candidate)->get('/admin/tenants')->assertForbidden()->assertSee("You can't open this page")->assertSee('Go to your dashboard');
});
