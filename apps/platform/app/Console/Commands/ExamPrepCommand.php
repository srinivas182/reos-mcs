<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Content\TexasExamPrep;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Installs RealPod's Texas Sales Agent Exam Prep (S23.19, curriculum v6):
 * 14 units and 42 lessons; written units go through the AI lesson pipeline,
 * presented by the course lead's twin and waiting on screen 44 for the
 * reviewers named here (the course's instructors). Safe to run again:
 * lessons already in review or approved are left alone.
 */
#[Signature('reos:content:exam-prep {--reviewer=* : Email of a reviewer (the course lead)}')]
#[Description('Installs the Texas Sales Agent Exam Prep course and its Go Deeper library for review')]
final class ExamPrepCommand extends Command
{
    public function handle(TexasExamPrep $examPrep): int
    {
        $emails = array_values(array_filter((array) $this->option('reviewer'), is_string(...)));
        $reviewers = User::query()->whereIn('email', $emails)->get();

        if ($reviewers->count() !== count(array_unique($emails))) {
            $this->components->error('Every reviewer must be an existing user.');

            return self::FAILURE;
        }

        $course = $examPrep->install(array_values($reviewers->all()));
        $this->components->info("Texas exam prep course {$course->id} is installed: {$course->lessons()->count()} lessons.");
        $library = $examPrep->installLibrary(array_values($reviewers->all()));
        $this->components->info("Go Deeper library {$library->id} is installed: {$library->lessons()->count()} lessons.");

        return self::SUCCESS;
    }
}
