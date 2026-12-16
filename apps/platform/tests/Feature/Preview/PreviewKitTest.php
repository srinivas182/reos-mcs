<?php

declare(strict_types=1);

/*
 * The preview server's image and services (deploy/preview). Docker isn't run
 * in CI, so these guard the lessons from the first real start on realpod.app:
 * the app runs as www-data and must not write into public/ or root-owned
 * Caddy folders, and only the web role answers FrankenPHP's health check.
 */

function previewKit(string $file): string
{
    $contents = file_get_contents(base_path('../../deploy/preview/'.$file));
    expect($contents)->toBeString();

    return (string) $contents;
}

it('places the Octane worker script at build time, since public/ is read-only at runtime', function () {
    $dockerfile = previewKit('Dockerfile');

    expect($dockerfile)
        ->toContain('cp vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php public/frankenphp-worker.php')
        ->toContain('chown -R www-data:www-data storage bootstrap/cache /config /data')
        ->toContain('USER www-data');
    expect(file_exists(base_path('vendor/laravel/octane/src/Commands/stubs/frankenphp-worker.php')))->toBeTrue();
});

it('checks each role by what it does', function () {
    $compose = previewKit('compose.yaml');

    expect($compose)
        ->toContain('http://127.0.0.1:8000/up')
        ->toContain("fsockopen('127.0.0.1', 8080)")
        // The worker, the background worker (S23.5) and the scheduler are checked by what they do.
        ->toContain('QUEUES: connections,content,bulk')
        ->and(substr_count($compose, 'healthcheck: { disable: true }'))->toBe(3);
});

it('gives the demo personas the GitHub secret password on every rebuild (S23.5)', function () {
    $script = (string) file_get_contents(base_path('../../deploy/preview/bin/demo-password.sh'));
    expect($script)->toContain("REOS_DEMO_PASSWORD='%s'")->toContain('::error::');

    foreach (['deploy-preview.yml', 'reset-preview.yml'] as $workflow) {
        $yaml = (string) file_get_contents(base_path('../../.github/workflows/'.$workflow));
        expect($yaml)->toContain('secrets.REOS_DEMO_PASSWORD')
            ->and(strpos($yaml, 'bin/demo-password.sh'))->toBeLessThan(strrpos($yaml, 'migrate:fresh --seed --force'));
    }
});
