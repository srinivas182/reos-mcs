<?php

declare(strict_types=1);

use App\Models\NotificationSetting;
use App\Models\User;
use App\Support\PersonTimezone;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Times in the person's own zone (S23.5, B090/B088): until someone picks a
 * time zone, their account follows the zone their browser is in.
 */

it('follows the browser zone until the person picks one', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withUnencryptedCookie(PersonTimezone::COOKIE, 'Asia/Kolkata')->get('/settings/notifications')->assertOk();
    expect(NotificationSetting::query()->find($user->id)?->timezone)->toBe('Asia/Kolkata');

    // Picking a zone sticks, whatever the browser says later.
    $this->put('/settings/notifications', ['timezone' => 'America/Denver'])->assertSessionHasNoErrors();
    $this->flushSession();
    $this->withUnencryptedCookie(PersonTimezone::COOKIE, 'Europe/London')->get('/settings/notifications')->assertOk();
    expect(NotificationSetting::query()->find($user->id))
        ->timezone->toBe('America/Denver')
        ->timezone_chosen->toBeTrue();
});

it('ignores a cookie that is not a real zone', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withUnencryptedCookie(PersonTimezone::COOKIE, 'Mars/Olympus')->get('/settings/notifications')->assertOk();
    expect(NotificationSetting::query()->find($user->id)?->timezone ?? 'America/Chicago')->toBe('America/Chicago');
});

it('takes the old zone names browsers still send, such as Asia/Calcutta (S23.6, B090)', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withUnencryptedCookie(PersonTimezone::COOKIE, 'Asia/Calcutta')->get('/settings/notifications')->assertOk();

    expect(NotificationSetting::query()->find($user->id)?->timezone)->toBe('Asia/Kolkata')
        ->and(PersonTimezone::valid('Asia/Calcutta'))->toBe('Asia/Kolkata')
        ->and(PersonTimezone::valid('Mars/Olympus'))->toBeNull();
});
