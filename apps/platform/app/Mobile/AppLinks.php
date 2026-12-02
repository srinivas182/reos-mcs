<?php

declare(strict_types=1);

namespace App\Mobile;

/**
 * Universal links (iOS) and App Links (Android) for invites (C21.6, ADR 0110).
 *
 * An invite link or QR code opens the REOS app when it's installed, and the
 * web page when it isn't. That needs two files on every REOS address
 * (realpod.app and each tenant's <slug>.realpod.app):
 *
 * - `/.well-known/apple-app-site-association` names the app (Apple team id
 *   and bundle id) and the paths it opens;
 * - `/.well-known/assetlinks.json` names the Android package and the
 *   SHA-256 fingerprints of the certificates that sign it.
 *
 * Only invite paths are claimed, so every other link keeps opening on the
 * web. A tenant's own domain (A4.2) isn't in the app's build, so its links
 * open on the web, as they do today.
 *
 * The team id and fingerprints come from the store accounts (apple-developer
 * and google-play in docs/integrations/register.yaml). They're public, not
 * secrets. Until they're set the files aren't served, and the launch check
 * warns.
 */
final class AppLinks
{
    /** The paths the app opens, the same as its screens (expo-router). */
    public const PATHS = [
        '/invite/*' => 'An invitation to a brokerage, team, school or association',
        '/join/community/*' => 'A community invite link or QR code',
        '/join/*' => 'An invite-and-earn link',
    ];

    /** Whether the team id, bundle id and fingerprints are set and look right. */
    public static function configured(): bool
    {
        return self::teamId() !== '' && self::fingerprints() !== [] && self::problems() === [];
    }

    /**
     * What's wrong with the settings, for the launch check. Empty settings
     * aren't a problem here (see configured()); wrong-looking ones are.
     *
     * @return list<string>
     */
    public static function problems(): array
    {
        $problems = [];

        if (self::teamId() !== '' && preg_match('/^[A-Z0-9]{10}$/', self::teamId()) !== 1) {
            $problems[] = 'REOS_APPLE_TEAM_ID should be the 10-character Apple team id';
        }

        if (preg_match('/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$/i', self::bundleId()) !== 1) {
            $problems[] = 'REOS_MOBILE_BUNDLE_ID should look like app.realpod';
        }

        if (preg_match('/^[a-z][a-z0-9_]*(\.[a-z0-9_]+)+$/i', self::package()) !== 1) {
            $problems[] = 'REOS_ANDROID_PACKAGE should look like app.realpod';
        }

        foreach (self::fingerprints() as $fingerprint) {
            if (preg_match('/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/', $fingerprint) !== 1) {
                $problems[] = "REOS_ANDROID_SHA256 has {$fingerprint}, which isn't a SHA-256 fingerprint (32 pairs like AB:12:…)";
            }
        }

        return $problems;
    }

    /**
     * The Apple file (iOS 13 and later), or null until it's set up.
     *
     * @return array{applinks: array{details: list<array{appIDs: list<string>, components: list<array{'/': string, comment: string}>}>}}|null
     */
    public static function apple(): ?array
    {
        if (! self::configured()) {
            return null;
        }

        $app = self::teamId().'.'.self::bundleId();
        $components = [];

        foreach (self::PATHS as $path => $comment) {
            $components[] = ['/' => $path, 'comment' => $comment];
        }

        return ['applinks' => ['details' => [['appIDs' => [$app], 'components' => $components]]]];
    }

    /**
     * The Android file, or null until it's set up.
     *
     * @return list<array{relation: list<string>, target: array{namespace: string, package_name: string, sha256_cert_fingerprints: list<string>}}>|null
     */
    public static function android(): ?array
    {
        if (! self::configured()) {
            return null;
        }

        return [[
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => ['namespace' => 'android_app', 'package_name' => self::package(), 'sha256_cert_fingerprints' => self::fingerprints()],
        ]];
    }

    private static function teamId(): string
    {
        return trim(config()->string('reos.mobile.apple_team_id', ''));
    }

    private static function bundleId(): string
    {
        return trim(config()->string('reos.mobile.bundle_id'));
    }

    private static function package(): string
    {
        return trim(config()->string('reos.mobile.android_package'));
    }

    /** @return list<string> */
    private static function fingerprints(): array
    {
        $raw = config('reos.mobile.android_sha256');
        $list = is_array($raw) ? $raw : explode(',', is_string($raw) ? $raw : '');

        return array_values(array_filter(array_map(static fn (mixed $f): string => strtoupper(trim(is_string($f) ? $f : '')), $list), static fn (string $f): bool => $f !== ''));
    }
}
