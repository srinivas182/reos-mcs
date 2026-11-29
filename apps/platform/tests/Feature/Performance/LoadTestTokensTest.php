<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;

uses(RefreshDatabase::class);

/* Load-test tokens (A19.1): demo personas only, never in production. */

it('mints a token per demo persona into the file k6 reads, and forgets them', function () {
    User::factory()->create(['email' => 'james.miller@demo.reos.test']);
    User::factory()->create(['email' => 'linda.park@demo.reos.test']);
    User::factory()->create(['email' => 'real.person@example.com']);
    $out = sys_get_temp_dir().'/reos-load-tokens-'.uniqid().'.json';

    $this->artisan('reos:load:tokens', ['--out' => $out])->assertSuccessful();
    $tokens = json_decode((string) file_get_contents($out), true);
    expect(array_column($tokens, 'email'))->toBe(['james.miller@demo.reos.test', 'linda.park@demo.reos.test']);

    $this->getJson('/api/v1/me', ['Authorization' => 'Bearer '.$tokens[0]['token']])->assertOk();
    $this->artisan('reos:load:tokens', ['--forget' => true])->assertSuccessful();
    expect(PersonalAccessToken::query()->where('name', 'load-test')->count())->toBe(0);
    @unlink($out);
});

it('refuses in production', function () {
    app()->detectEnvironment(fn () => 'production');
    $this->artisan('reos:load:tokens')->assertFailed();
});
