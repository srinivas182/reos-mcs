<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Content\Ai\LessonPipeline;
use App\Models\LessonVersion;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Sends a lesson version's videos to the video vendor in the background, so
 * "Make videos" answers at once instead of waiting on each vendor call (S23.24).
 */
final class StartLessonRenders implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(public readonly int $versionId)
    {
        $this->onQueue('content');
        $this->afterCommit();
    }

    public function uniqueId(): string
    {
        return (string) $this->versionId;
    }

    public function handle(LessonPipeline $pipeline): void
    {
        $version = LessonVersion::query()->find($this->versionId);

        if ($version !== null) {
            $pipeline->startRenders($version);
        }
    }
}
