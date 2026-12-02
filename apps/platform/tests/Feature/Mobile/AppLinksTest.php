<?php

declare(strict_types=1);

use App\Monitoring\LaunchReadiness;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/*
 * Universal links and App Links for invites (C21.6, ADR 0110): the
 * association files on every REOS address, and the check.
 */

const TEAM = 'A1B2C3D4E5';
const PRINT_ONE = '14:6D:E9:83:C5:73:06:50:D8:EE:B9:95:2F:34:FC:64:16:A0:83:42:E6:1D:BE:A8:8A:04:96:B2:3F:CF:44:E5';

function storeAccounts(string $team = TEAM, string $prints = PRINT_ONE): void
{
    config(['session.secure' => false, 'reos.mobile.apple_team_id' => $team, 'reos.mobile.bundle_id' => 'app.realpod', 'reos.mobile.android_package' => 'app.realpod', 'reos.mobile.android_sha256' => $prints]);
}

it('serves both files on realpod.app and a tenant address, claiming only invite paths (the done-when, part one)', function () {
    storeAccounts(prints: PRINT_ONE.', '.strtolower(str_replace('14:6D', 'AA:BB', PRINT_ONE)));

    foreach (['https://realpod.app', 'https://lone-star.realpod.app'] as $origin) {
        $apple = $this->get("{$origin}/.well-known/apple-app-site-association")->assertOk()->assertHeader('Content-Type', 'application/json');
        expect($apple->json())->toBe(['applinks' => ['details' => [[
            'appIDs' => ['A1B2C3D4E5.app.realpod'],
            'components' => [
                ['/' => '/invite/*', 'comment' => 'An invitation to a brokerage, team, school or association'],
                ['/' => '/join/community/*', 'comment' => 'A community invite link or QR code'],
                ['/' => '/join/*', 'comment' => 'An invite-and-earn link'],
            ],
        ]]]])->and($apple->headers->get('Cache-Control'))->toContain('max-age=3600');

        $android = $this->get("{$origin}/.well-known/assetlinks.json")->assertOk()->assertHeader('Content-Type', 'application/json')->json();
        expect($android[0]['relation'])->toBe(['delegate_permission/common.handle_all_urls'])
            ->and($android[0]['target']['package_name'])->toBe('app.realpod')
            ->and($android[0]['target']['sha256_cert_fingerprints'])->toHaveCount(2)->each->toMatch('/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/');
    }

    // The older address Apple also tries.
    $this->get('https://realpod.app/apple-app-site-association')->assertOk()->assertJsonPath('applinks.details.0.appIDs.0', 'A1B2C3D4E5.app.realpod');
});

it('checks the files (the done-when, part two)', function () {
    storeAccounts();
    $this->artisan('reos:mobile:app-links')->expectsOutputToContain('https://realpod.app/.well-known/assetlinks.json is served')->assertSuccessful();

    $check = collect(app(LaunchReadiness::class)->checks())->firstWhere('check', 'App links');
    expect($check)->toMatchArray(['area' => 'Configuration', 'result' => 'pass']);
});

it('serves nothing and warns until the store accounts are set, and fails on values that look wrong', function () {
    storeAccounts(team: '', prints: '');
    $this->get('/.well-known/apple-app-site-association')->assertNotFound();
    $this->get('/.well-known/assetlinks.json')->assertNotFound();
    $this->artisan('reos:mobile:app-links')->expectsOutputToContain('Not set up yet')->assertSuccessful();
    expect(collect(app(LaunchReadiness::class)->checks())->firstWhere('check', 'App links')['result'])->toBe('warn');

    storeAccounts(team: 'team-1', prints: 'AB:CD');
    $this->get('/.well-known/assetlinks.json')->assertNotFound();
    $this->artisan('reos:mobile:app-links')->expectsOutputToContain('10-character Apple team id')->expectsOutputToContain("isn't a SHA-256 fingerprint")->assertFailed();
    expect(collect(app(LaunchReadiness::class)->checks())->firstWhere('check', 'App links')['result'])->toBe('fail');
});
