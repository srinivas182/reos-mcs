<?php

declare(strict_types=1);

use App\Models\AuditEvent;
use App\Models\User;
use Database\Seeders\Demo\Personas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

/*
 * Changing the demo accounts' password without wiping the preview (S22).
 */

beforeEach(function () {
    $this->linda = User::factory()->create(['email' => Personas::email('linda.park'), 'password' => Hash::make('old-password-1234')]);
    $this->ops = User::factory()->create(['email' => Personas::email('ops'), 'password' => Hash::make('old-password-1234')]);
    $this->pilot = User::factory()->create(['email' => 'pilot@example.com', 'password' => Hash::make('pilot-password-1234')]);
});

it('sets the new password on every demo account and nobody else', function () {
    $this->artisan('reos:demo:password')
        ->expectsQuestion('New password for the demo accounts', 'RealPod!@#$1234')
        ->expectsQuestion('Type it again', 'RealPod!@#$1234')
        ->expectsOutputToContain('Updated 2 demo accounts')
        ->assertSuccessful();

    expect(Hash::check('RealPod!@#$1234', $this->linda->refresh()->password))->toBeTrue()
        ->and(Hash::check('RealPod!@#$1234', $this->ops->refresh()->password))->toBeTrue()
        ->and(Hash::check('pilot-password-1234', $this->pilot->refresh()->password))->toBeTrue()
        ->and(AuditEvent::query()->where('action', 'demo.passwords_changed')->value('properties'))->toBe(['accounts' => 2]);
});

it('changes nothing when the two entries differ or the password is short', function () {
    $this->artisan('reos:demo:password')
        ->expectsQuestion('New password for the demo accounts', 'RealPod!@#$1234')
        ->expectsQuestion('Type it again', 'RealPod!@#$1235')
        ->assertFailed();
    $this->artisan('reos:demo:password')
        ->expectsQuestion('New password for the demo accounts', 'short')
        ->expectsQuestion('Type it again', 'short')
        ->assertFailed();

    expect(Hash::check('old-password-1234', $this->linda->refresh()->password))->toBeTrue();
});

it('can take the password from REOS_DEMO_PASSWORD', function () {
    config(['reos.demo_password' => 'From-the-env-2026']);

    $this->artisan('reos:demo:password --from-env')->assertSuccessful();

    expect(Hash::check('From-the-env-2026', $this->linda->refresh()->password))->toBeTrue();
});
