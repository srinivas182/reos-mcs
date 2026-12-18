<?php

declare(strict_types=1);

use App\Practice\StudyPlans;

it('mixes other topics between weak-topic quizzes (S23.8, B122)', function () {
    $rotation = StudyPlans::rotation(['ownership']);

    expect(array_slice($rotation, 0, 4))->toBe(['ownership', 'agency', 'ownership', 'contracts'])
        ->and(array_unique($rotation))->toHaveCount(6)
        ->and(StudyPlans::rotation([]))->toHaveCount(6);
});
