<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Content\Builder\LessonReview;
use App\Content\CourseStatus;
use App\Content\Learning\Learning;
use App\Content\Review\LessonReviews;
use App\Content\TexasExamPrep;
use App\Enums\OrganisationType;
use App\Integrations\CredentialEnvironment;
use App\Integrations\Credentials\CredentialVault;
use App\Integrations\IntegrationMode;
use App\Jobs\DraftLessonVersion;
use App\Jobs\StartLessonRenders;
use App\Models\AuditEvent;
use App\Models\Course;
use App\Models\IntegrationSetting;
use App\Models\Lesson;
use App\Models\LessonRender;
use App\Models\LessonVersion;
use App\Models\Organisation;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* S23.23: the course studio, one workspace to see the course, make videos, review and publish. */

beforeEach(function () {
    Storage::fake(config()->string('reos.content.disk'));
    Storage::fake('local');
    $this->school = Organisation::factory()->ofType(OrganisationType::School)->create(['name' => 'Texas Realty School']);
    $this->nelle = User::factory()->withTwoFactor()->withRole(Role::Instructor, $this->school)->create(['name' => 'Nelle Tatum']);
    $this->course = app(TexasExamPrep::class)->install([$this->nelle]);
    $this->artisan('reos:lessons:renders');
    $this->lesson = Lesson::query()->where('course_id', $this->course->id)->where('title', 'like', 'N8.3 %')->sole();
});

function studioKeys(array $keys = []): void
{
    app(CredentialVault::class)->put('heygen', CredentialEnvironment::Sandbox, ['api_key' => 'hg-test', 'course_lead_avatar_id' => 'nelle_look_1', ...$keys], null);
    IntegrationSetting::query()->updateOrCreate(['integration_id' => 'heygen'], ['mode' => IntegrationMode::Sandbox]);
}

/** Approves every line and item of a lesson's latest version and publishes it. */
function publishLesson(Lesson $lesson, User $actor): void
{
    $reviews = app(LessonReviews::class);
    $version = $reviews->latest($lesson);
    $reviews->approveAll($version, $actor);
    ReviewItem::query()->where('lesson_version_id', $version->id)->update(['status' => 'approved']);
    $reviews->publish($version->refresh(), $actor);
}

describe('the workspace', function () {
    it('shows the whole outline with each lesson\'s status, video and what\'s left, and the open lesson', function () {
        $this->actingAs($this->nelle)->get("/course-builder/{$this->course->id}?lesson={$this->lesson->id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('builder/course')
                ->has('outline', 14)
                ->where('outline.7.title', 'N8 Real Estate Math')
                ->where('outline.7.lessons.2.title', $this->lesson->title)
                ->where('outline.7.lessons.2.video.state', 'placeholder')
                ->where('outline.7.lessons.2.lines.approved', 0)
                ->where('outline.7.lessons.2.video.estimate', fn (int $s): bool => $s > 60)
                ->where('outline.0.lessons.0.video.state', 'none')
                ->where('lesson.lesson.id', $this->lesson->id)
                ->has('lesson.questions', 6)
                ->where('lesson.video.state', 'placeholder')
                ->where('video.live', false)
                ->where('video.languages', 2)
                ->has('quiz.topics'));
    });

    it('is only for the course\'s instructors', function () {
        $other = User::factory()->withTwoFactor()->withRole(Role::Instructor, $this->school)->create();

        $this->actingAs($other)->get("/course-builder/{$this->course->id}")->assertNotFound();
        $this->actingAs($other)->post("/course-builder/{$this->course->id}/videos", ['lessons' => [$this->lesson->id]])->assertNotFound();
        $this->actingAs($other)->post("/course-builder/lessons/{$this->lesson->id}/video")->assertNotFound();
    });
});

describe('making videos', function () {
    it('makes the chosen lessons\' real videos with the course lead, no school credits, and skips the rest', function () {
        studioKeys(['cost_per_minute' => '3.5']);
        Http::fake(['api.heygen.com/v3/videos' => Http::response(['data' => ['video_id' => 'vid-1']])]);
        $draft = Lesson::query()->where('course_id', $this->course->id)->where('title', 'like', 'N1.1 %')->sole();

        $this->actingAs($this->nelle)->post("/course-builder/{$this->course->id}/videos", ['lessons' => [$this->lesson->id, $draft->id]])
            ->assertSessionHasNoErrors();

        expect(LessonRender::query()->where('simulated', false)->count())->toBe(2);
        Http::assertSentCount(2);
        $this->actingAs($this->nelle)->get("/course-builder/{$this->course->id}")
            ->assertInertia(fn (Assert $page) => $page->where('outline.7.lessons.2.video.state', 'making')->where('video.cost_per_minute', 3.5)->where('video.live', true));

        // Nothing left to make among these: an error, not a silent no-op.
        $this->actingAs($this->nelle)->post("/course-builder/{$this->course->id}/videos", ['lessons' => [$draft->id]])->assertSessionHasErrors('lessons');
    });

    it('keeps a published lesson\'s video for learners until its new video is published', function () {
        $this->course->forceFill(['status' => CourseStatus::Live])->save();
        publishLesson($this->lesson, $this->nelle);
        $learning = app(Learning::class);
        $old = $learning->videoFor($this->lesson->refresh(), 'en');
        expect($old)->not->toBeNull();

        studioKeys();
        Http::fake([
            'api.heygen.com/v3/videos' => Http::response(['data' => ['video_id' => 'vid-new']]),
            'api.heygen.com/v3/videos/*' => fn ($request) => $request->method() === 'DELETE'
                ? Http::response(['data' => ['deleted' => true]])
                : Http::response(['data' => ['status' => 'completed', 'video_url' => 'https://files.heygen.example/v.mp4', 'duration' => 120]]),
            'files.heygen.example/*' => Http::response((string) file_get_contents(resource_path('content/simulated-lesson.mp4'))),
        ]);
        $this->actingAs($this->nelle)->post("/course-builder/{$this->course->id}/videos", ['lessons' => [$this->lesson->id]])->assertSessionHasNoErrors();
        $this->artisan('reos:lessons:renders');

        $lesson = $this->lesson->refresh();
        expect($lesson->review_status)->toBe(LessonReview::Approved)
            ->and($learning->videoFor($lesson, 'en')?->id)->toBe($old?->id);
        $this->actingAs($this->nelle)->get("/course-builder/{$this->course->id}?lesson={$lesson->id}")
            ->assertInertia(fn (Assert $page) => $page->where('lesson.video.state', 'review'));

        $this->actingAs($this->nelle)->post("/course-builder/lessons/{$lesson->id}/review/publish")->assertRedirect();
        expect($learning->videoFor($lesson->refresh(), 'en')?->id)->not->toBe($old?->id);
    });

    it('makes one lesson again on request, and not while it\'s already being made', function () {
        studioKeys();
        Http::fake(['api.heygen.com/v3/videos' => Http::response(['data' => ['video_id' => 'vid-2']])]);

        $this->actingAs($this->nelle)->post("/course-builder/lessons/{$this->lesson->id}/video")->assertSessionHasNoErrors();
        expect(LessonVersion::query()->where('lesson_id', $this->lesson->id)->count())->toBe(2);

        $this->actingAs($this->nelle)->post("/course-builder/lessons/{$this->lesson->id}/video")->assertSessionHasErrors('lesson');
    });
});

describe('reviewing from the workspace', function () {
    it('approves every clean line at once, and all the lesson\'s questions at once', function () {
        $this->actingAs($this->nelle)->post("/course-builder/lessons/{$this->lesson->id}/review/approve-all")->assertSessionHasNoErrors();
        $version = app(LessonReviews::class)->latest($this->lesson);
        expect(collect(array_keys($version->lines ?? []))->every(fn (int $n): bool => $version->review($n)['status'] === 'approved'))->toBeTrue();

        $this->actingAs($this->nelle)->post("/course-builder/lessons/{$this->lesson->id}/questions/approve-all")->assertSessionHasNoErrors();
        expect(ReviewItem::query()->where('lesson_version_id', $version->id)->where('kind', 'question')->where('status', 'to_review')->count())->toBe(0);
    });

    it('moves a lesson by drag and drop within its unit', function () {
        $unit = Lesson::query()->where('course_module_id', $this->lesson->course_module_id)->orderBy('position')->pluck('id')->all();

        $this->actingAs($this->nelle)->post("/course-builder/lessons/{$this->lesson->id}/reorder", ['index' => 0])->assertSessionHasNoErrors();

        $after = Lesson::query()->where('course_module_id', $this->lesson->course_module_id)->orderBy('position')->pluck('id')->all();
        expect($after[0])->toBe($this->lesson->id)
            ->and(collect($after)->sort()->values()->all())->toBe(collect($unit)->sort()->values()->all())
            ->and(Course::query()->find($this->course->id)?->lessons()->count())->toBe(42);
    });
});

describe('outcomes, remarks and the learner outline', function () {
    it('starts with the exam prep outcomes and saves new ones, audited', function () {
        expect($this->course->refresh()->outcomes)->not->toBeEmpty();

        $this->actingAs($this->nelle)->put("/course-builder/{$this->course->id}/outcomes", ['outcomes' => ['Solve exam math with one method.', 'Explain agency in Texas.']])
            ->assertSessionHasNoErrors();

        expect($this->course->refresh()->outcomes)->toBe(['Solve exam math with one method.', 'Explain agency in Texas.'])
            ->and(AuditEvent::query()->where('action', 'course.outcomes_saved')->exists())->toBeTrue();

        $this->actingAs($this->nelle)->put("/course-builder/{$this->course->id}/outcomes", ['outcomes' => ['x']])->assertSessionHasErrors('outcomes.0');
        $other = User::factory()->withTwoFactor()->withRole(Role::Instructor, $this->school)->create();
        $this->actingAs($other)->put("/course-builder/{$this->course->id}/outcomes", ['outcomes' => []])->assertNotFound();
    });

    it('sends the reviewer\'s remarks with a new AI draft of a RealPod course lesson', function () {
        Queue::fake();

        $this->actingAs($this->nelle)->post("/course-builder/lessons/{$this->lesson->id}/regenerate", ['remarks' => 'Open with a Texas closing-table story.'])
            ->assertSessionHasNoErrors();

        Queue::assertPushed(DraftLessonVersion::class, fn (DraftLessonVersion $job): bool => $job->remarks === 'Open with a Texas closing-table story.');
        $this->actingAs($this->nelle)->post("/course-builder/lessons/{$this->lesson->id}/regenerate", ['remarks' => str_repeat('a', 2001)])->assertSessionHasErrors('remarks');
    });

    it('gives the learner the course outline with their place in it', function () {
        $this->course->forceFill(['status' => CourseStatus::Live])->save();
        Lesson::query()->where('course_id', $this->course->id)->update(['review_status' => LessonReview::Approved->value]);
        $learner = User::factory()->withRole(Role::Candidate, $this->school)->create(['onboarded_at' => now()]);

        $first = Lesson::query()->where('course_id', $this->course->id)->orderBy('position')->firstOrFail();

        $this->actingAs($learner)->get("/learn/lessons/{$first->id}")->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('learn/lesson')
            ->where('outline.course.id', $this->course->id)
            ->where('outline.percent', 0)
            ->where('outline.units', fn ($units): bool => collect($units)->flatMap(fn (array $u) => $u['lessons'])->where('current', true)->pluck('id')->all() === [$first->id]));
    });
});

describe('when the video vendor says no (S23.24)', function () {
    it('shows what HeyGen said, and keeps a published lesson with learners', function () {
        $this->course->forceFill(['status' => CourseStatus::Live])->save();
        publishLesson($this->lesson, $this->nelle);
        studioKeys();
        Http::fake(['api.heygen.com/v3/videos' => Http::response(['error' => ['code' => 'avatar_not_found', 'message' => 'Avatar nelle_look_1 not found']], 400)]);

        $this->actingAs($this->nelle)->post("/course-builder/{$this->course->id}/videos", ['lessons' => [$this->lesson->id]])->assertSessionHasNoErrors();

        expect($this->lesson->refresh()->review_status)->toBe(LessonReview::Approved)
            ->and(LessonRender::query()->where('status', LessonRender::FAILED)->pluck('failure_detail')->unique()->all())->toBe(['Avatar nelle_look_1 not found']);
        $this->actingAs($this->nelle)->get("/course-builder/{$this->course->id}?lesson={$this->lesson->id}")
            ->assertInertia(fn (Assert $page) => $page->where('lesson.video.state', 'failed')
                ->where('lesson.videos.0.failure', 'Avatar nelle_look_1 not found'));
    });

    it('gives the course lead\'s twin her cloned voice when it is set', function () {
        studioKeys(['course_lead_voice_id' => 'nelle_voice']);
        Http::fake(['api.heygen.com/v3/videos' => Http::response(['data' => ['video_id' => 'vid-1']])]);

        $this->actingAs($this->nelle)->post("/course-builder/{$this->course->id}/videos", ['lessons' => [$this->lesson->id]])->assertSessionHasNoErrors();

        Http::assertSent(fn ($request): bool => (($request['scenes'][1]['input']['voice_id'] ?? null) ?? ($request['voice_id'] ?? null)) === 'nelle_voice');
    });
});

describe('HQ', function () {
    it('opens RealPod\'s own courses in the studio, but not a school\'s, and can\'t start a course', function () {
        $hq = User::factory()->withTwoFactor()->withRole(Role::SuperAdmin, Organisation::factory()->ofType(OrganisationType::Platform)->create())->create();
        $schoolCourse = Course::query()->create(['title' => 'Principles of Real Estate I', 'slug' => 'principles-1', 'type' => 'qualifying', 'states' => ['TX'], 'status' => CourseStatus::Draft, 'organisation_id' => $this->school->id]);

        $this->actingAs($hq)->get('/course-builder')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('can_create', false)
            ->where('courses', fn ($courses): bool => collect($courses)->pluck('id')->contains($this->course->id) && ! collect($courses)->pluck('id')->contains($schoolCourse->id)));
        $this->actingAs($hq)->get("/course-builder/{$this->course->id}")->assertOk();
        $this->actingAs($hq)->get("/course-builder/{$schoolCourse->id}")->assertNotFound();
        $this->actingAs($hq)->post('/course-builder', ['title' => 'New', 'type' => 'qualifying', 'delivery' => 'self_paced'])->assertNotFound();
        $this->actingAs($hq)->post("/course-builder/lessons/{$this->lesson->id}/review/approve-all")->assertSessionHasNoErrors();
    });

    it('finds courses and lessons from the top bar search', function () {
        $hq = User::factory()->withTwoFactor()->withRole(Role::SuperAdmin, Organisation::factory()->ofType(OrganisationType::Platform)->create())->create();

        $this->actingAs($hq)->getJson('/search?q=commissions')->assertOk()
            ->assertJsonPath('data.lessons.0.id', $this->lesson->id)
            ->assertJsonPath('data.lessons.0.course_id', $this->course->id);
        $this->actingAs($hq)->getJson('/search?q=exam prep')->assertOk()->assertJsonPath('data.courses.0.id', $this->course->id);
        $this->actingAs($hq)->getJson('/search?q=x')->assertUnprocessable();

        $candidate = User::factory()->withRole(Role::Candidate, $this->school)->create(['onboarded_at' => now()]);
        $this->actingAs($candidate)->getJson('/search?q=commissions')->assertOk()->assertJsonPath('data.lessons', []);
    });
});

it('shows a lesson as being made while its videos are still being sent to the vendor (S23.25)', function () {
    Queue::fake();
    studioKeys();

    $this->actingAs($this->nelle)->post("/course-builder/{$this->course->id}/videos", ['lessons' => [$this->lesson->id]])->assertSessionHasNoErrors();

    Queue::assertPushed(StartLessonRenders::class);
    $this->actingAs($this->nelle)->get("/course-builder/{$this->course->id}?lesson={$this->lesson->id}")
        ->assertInertia(fn (Assert $page) => $page->where('lesson.video.state', 'making'));
});
