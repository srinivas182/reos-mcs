<?php

declare(strict_types=1);

use App\Practice\Tests;

it('matches a rewatch lesson on the question\'s own idea, not words every question uses (S23.8, B146)', function () {
    expect(Tests::specificWords('Which statute limits how long a buyer has to bring a claim against a license holder?'))
        ->toContain('statute')->toContain('claim')->not->toContain('buyer')->not->toContain('license')->not->toContain('holder')
        ->and(Tests::specificWords('An agent and a broker own property in Texas.'))->toBe([]);
});
