<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Content\Builder\LessonReview;
use App\Content\CourseStatus;
use App\Content\Review\ContentChecks;
use App\Content\TexasExamPrep;
use App\Enums\OrganisationType;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonVersion;
use App\Models\Organisation;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* S23.20: the Go Deeper library beside RealPod's Texas exam prep, one deep dive per core lesson. */

beforeEach(function () {
    Storage::fake(config()->string('reos.content.disk'));
    Storage::fake('local');
    $this->school = $school = Organisation::factory()->ofType(OrganisationType::School)->create(['name' => 'Texas Realty School']);
    $this->nelle = User::factory()->withTwoFactor()->withRole(Role::Instructor, $school)->create(['name' => 'Nelle Tatum', 'email' => 'nelle@demo.reos.test']);
});

/** Publishes a lesson as if Nelle had approved it. */
function approveForLearners(?Lesson $lesson): void
{
    $lesson?->forceFill(['review_status' => LessonReview::Approved])->save();
}

describe('the deep dives', function () {
    it('go with N8, T4 and T5 lesson by lesson, in English and Spanish, clean of the legal-line checks', function () {
        foreach (['N8', 'T4', 'T5'] as $unit) {
            $deep = TexasExamPrep::deep($unit);
            expect(array_keys($deep))->toBe(array_keys(TexasExamPrep::written($unit)));

            foreach ($deep as $lesson) {
                $lines = array_merge(...array_column($lesson['sections'], 'lines'));
                foreach ($lines as $line) {
                    expect(trim($line['en']))->not->toBe('')->and(trim($line['es']))->not->toBe('')
                        ->and(ContentChecks::rulesBrokenBy($line['en']))->toBe([])->and(ContentChecks::rulesBrokenBy($line['es']))->toBe([]);
                }
                expect($lesson['title']['en'])->toStartWith('Deep dive: ')
                    ->and($lesson['questions'])->toHaveCount(8)->and($lesson['flashcards'])->toHaveCount(6)
                    ->and(count($lines))->toBeGreaterThanOrEqual(7);
                foreach ($lesson['questions'] as $q) {
                    expect($q['en']['options'])->toHaveCount(4)->and($q['es']['options'])->toHaveCount(4)
                        ->and($q['correct'])->toBeBetween(0, 3)->and($q['source'])->not->toBe('');
                }
            }
        }
    });
});

describe('installing the library', function () {
    it('creates a second RealPod course with the same 14 units, a deep dive for every core lesson, once', function () {
        $this->artisan('reos:content:exam-prep', ['--reviewer' => ['nelle@demo.reos.test']])->assertSuccessful();
        $this->artisan('reos:content:exam-prep', ['--reviewer' => ['nelle@demo.reos.test']])->assertSuccessful();

        $library = TexasExamPrep::library();
        $lessons = Lesson::query()->where('course_id', $library?->id);

        expect($library?->organisation_id)->toBeNull()
            ->and($library?->modules()->count())->toBe(14)
            ->and($library?->hours)->toBeGreaterThan(0.0)
            ->and((clone $lessons)->count())->toBe(42)
            ->and((clone $lessons)->where('review_status', LessonReview::Draft)->count())->toBe(27)
            ->and((clone $lessons)->where('title', 'N8.5 Deep dive: counting days, prepaid items and the closing statement')->exists())->toBeTrue()
            ->and(ReviewItem::query()->whereIn('lesson_id', (clone $lessons)->select('id'))->where('kind', 'question')->count())->toBe(120)
            ->and(LessonVersion::query()->where('status', LessonVersion::FLAGGED)->count())->toBe(0);
    });

    it('replaces a draft placeholder once its script is written', function () {
        $examPrep = app(TexasExamPrep::class);
        $library = $examPrep->installLibrary([$this->nelle]);
        Lesson::query()->where('course_id', $library->id)->where('title', 'like', 'N8.1 %')->forceDelete();
        Lesson::query()->create([
            'course_id' => $library->id, 'course_module_id' => $library->modules()->where('title', 'like', 'N8 %')->value('id'),
            'title' => 'N8.1 Deep dive: The one method: Part ÷ Whole = Rate', 'position' => 1, 'language' => 'en', 'body' => '# Draft',
            'review_status' => LessonReview::Draft,
        ]);

        $examPrep->installLibrary([$this->nelle]);

        expect(Lesson::query()->where('course_id', $library->id)->where('title', 'like', 'N8.1 %')->pluck('title')->all())
            ->toBe(['N8.1 Deep dive: net prices, profit and change over time']);
    });
});

describe('the Go deeper card', function () {
    it('links a published core lesson to its deep dive, and the deep dive back', function () {
        $examPrep = app(TexasExamPrep::class);
        $course = $examPrep->install([$this->nelle]);
        $library = $examPrep->installLibrary([$this->nelle]);
        $course->forceFill(['status' => CourseStatus::Live, 'states' => ['TX']])->save();
        $library->forceFill(['status' => CourseStatus::Live, 'states' => ['TX']])->save();

        $core = Lesson::query()->where('course_id', $course->id)->where('title', 'like', 'N8.3 %')->firstOrFail();
        $deep = Lesson::query()->where('course_id', $library->id)->where('title', 'like', 'N8.3 %')->firstOrFail();
        approveForLearners($core);

        // Not published yet: no card.
        expect(TexasExamPrep::companion($core))->toBeNull();

        approveForLearners($deep);
        expect(TexasExamPrep::companion($core->refresh()))->toMatchArray(['id' => $deep->id, 'kind' => 'deeper'])
            ->and(TexasExamPrep::companion($deep->refresh()))->toMatchArray(['id' => $core->id, 'kind' => 'core', 'title' => $core->title]);

        // A draft library lifts nothing.
        $library->forceFill(['status' => CourseStatus::Draft])->save();
        expect(TexasExamPrep::companion($core))->toBeNull();
    });

    it('shows on the lesson page for the learner', function () {
        $examPrep = app(TexasExamPrep::class);
        $course = $examPrep->install([$this->nelle]);
        $library = $examPrep->installLibrary([$this->nelle]);
        $course->forceFill(['status' => CourseStatus::Live])->save();
        $library->forceFill(['status' => CourseStatus::Live])->save();
        Lesson::query()->whereIn('course_id', [$course->id, $library->id])->update(['review_status' => LessonReview::Approved->value]);

        $learner = User::factory()->withRole(Role::Candidate, $this->school)->create(['onboarded_at' => now()]);
        $first = Lesson::query()->where('course_id', $course->id)->orderBy('position')->firstOrFail();

        $this->actingAs($learner)->get("/learn/lessons/{$first->id}")->assertInertia(fn (Assert $page) => $page
            ->component('learn/lesson')->where('companion.kind', 'deeper')->where('companion.title', fn (string $t): bool => str_starts_with($t, 'N1.1 Deep dive: ')));
    });

    it('is left out for other courses', function () {
        $course = Course::query()->create(['title' => 'Principles of Real Estate I', 'slug' => 'principles-1', 'type' => 'qualifying', 'states' => ['TX'], 'status' => CourseStatus::Live]);
        $lesson = Lesson::query()->create(['course_id' => $course->id, 'title' => 'N8.1 Something else', 'position' => 1, 'language' => 'en', 'body' => '# Text']);

        expect(TexasExamPrep::companion($lesson))->toBeNull();
    });
});
