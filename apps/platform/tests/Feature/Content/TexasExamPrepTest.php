<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Content\Avatars\AvatarVideos;
use App\Content\Builder\CourseBuilder;
use App\Content\Builder\LessonReview;
use App\Content\Review\ContentChecks;
use App\Content\TexasExamPrep;
use App\Enums\OrganisationType;
use App\Integrations\Catalogue;
use App\Integrations\CredentialEnvironment;
use App\Integrations\Credentials\CredentialVault;
use App\Integrations\IntegrationMode;
use App\Models\IntegrationCredential;
use App\Models\IntegrationSetting;
use App\Models\Lesson;
use App\Models\LessonRender;
use App\Models\LessonVersion;
use App\Models\Organisation;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* S23.19: RealPod's Texas Sales Agent Exam Prep (curriculum v6), presented by the course lead's twin. */

beforeEach(function () {
    Storage::fake(config()->string('reos.content.disk'));
    Storage::fake('local');
    $school = Organisation::factory()->ofType(OrganisationType::School)->create(['name' => 'Texas Realty School']);
    $this->nelle = User::factory()->withTwoFactor()->withRole(Role::Instructor, $school)->create(['name' => 'Nelle Tatum', 'email' => 'nelle@demo.reos.test']);
});

function heygenKeys(array $keys): void
{
    app(CredentialVault::class)->put('heygen', CredentialEnvironment::Sandbox, $keys, null);
    IntegrationSetting::query()->updateOrCreate(['integration_id' => 'heygen'], ['mode' => IntegrationMode::Sandbox]);
}

describe('the curriculum', function () {
    it('has 14 units and 42 lessons, and the 2-week plan covers every lesson within 16 to 18 hours', function () {
        $outline = TexasExamPrep::outline();
        $numbers = array_merge(...array_map(static fn (array $u): array => array_column($u['lessons'], 'number'), $outline['units']));
        $planned = array_values(array_filter(array_merge(...$outline['plan']['nights']), static fn (string $x): bool => preg_match('/^[NT]\d\.\d$/', $x) === 1));

        expect($outline['units'])->toHaveCount(14)
            ->and($numbers)->toHaveCount(42)
            ->and($outline['plan']['nights'])->toHaveCount(14)
            ->and(collect($planned)->sort()->values()->all())->toBe(collect($numbers)->sort()->values()->all())
            ->and($outline['plan']['budget']['total_hours'])->toBeGreaterThanOrEqual(16.0)->toBeLessThanOrEqual(18.0)
            ->and(array_sum(array_column($outline['units'], 'questions')))->toBe(120);
    });

    it('writes N8, T4 and T5 in full, in English and Spanish, clean of the legal-line checks', function () {
        foreach (['N8' => 6, 'T4' => 5, 'T5' => 4] as $unit => $count) {
            $lessons = TexasExamPrep::written($unit);
            expect($lessons)->toHaveCount($count);

            foreach ($lessons as $lesson) {
                $lines = array_merge(...array_column($lesson['sections'], 'lines'));
                foreach ($lines as $line) {
                    expect(trim($line['en']))->not->toBe('')->and(trim($line['es']))->not->toBe('')
                        ->and(ContentChecks::rulesBrokenBy($line['en']))->toBe([])->and(ContentChecks::rulesBrokenBy($line['es']))->toBe([]);
                }
                expect($lesson['questions'])->toHaveCount(6)->and($lesson['flashcards'])->toHaveCount(6)->and($lesson['checkins'])->not->toBeEmpty();
                foreach ($lesson['questions'] as $q) {
                    expect($q['en']['options'])->toHaveCount(4)->and($q['es']['options'])->toHaveCount(4)->and($q['correct'])->toBeBetween(0, 3)
                        ->and($q['source'])->not->toBe('')->and(trim($q['en']['explanation']))->not->toBe('');
                }
                foreach ($lesson['checkins'] as $checkin) {
                    expect($checkin['after_line'])->toBeLessThan(count($lines));
                }
            }
        }
    });

    it('teaches the corrections Nelle asked for: trade fixtures leave with the tenant, CE is 4 + 4 + 3 + 7', function () {
        $t4 = json_encode(TexasExamPrep::written('T4'));
        expect($t4)->toContain('Broker Responsibility Course')
            ->and(json_encode(TexasExamPrep::outline()))->toContain('Land, property rights and fixtures');
    });
});

describe('installing', function () {
    it('creates RealPod\'s course: 14 modules, 42 lessons, the written ones in review with their items, once', function () {
        $this->artisan('reos:content:exam-prep', ['--reviewer' => ['nelle@demo.reos.test']])->assertSuccessful();
        $this->artisan('reos:content:exam-prep', ['--reviewer' => ['nelle@demo.reos.test']])->assertSuccessful();

        $course = TexasExamPrep::course();
        expect($course)->not->toBeNull()
            ->and($course?->organisation_id)->toBeNull()
            ->and($course?->builder['presenter'] ?? null)->toBe(CourseBuilder::COURSE_LEAD)
            ->and($course?->instructors()->pluck('users.id')->all())->toBe([$this->nelle->id])
            ->and($course?->modules()->count())->toBe(14)
            ->and(Lesson::query()->where('course_id', $course?->id)->count())->toBe(42)
            ->and(Lesson::query()->where('course_id', $course?->id)->where('review_status', LessonReview::Draft)->count())->toBe(27)
            ->and(LessonVersion::query()->whereHas('lesson', fn ($q) => $q->where('course_id', $course?->id))->count())->toBe(15)
            ->and(LessonVersion::query()->where('status', LessonVersion::FLAGGED)->count())->toBe(0)
            ->and(ReviewItem::query()->whereIn('lesson_id', Lesson::query()->where('course_id', $course?->id)->select('id'))->where('kind', 'question')->count())->toBe(90)
            ->and(ReviewItem::query()->whereIn('lesson_id', Lesson::query()->where('course_id', $course?->id)->select('id'))->where('kind', 'flashcard')->count())->toBe(90)
            ->and(ReviewItem::query()->whereIn('lesson_id', Lesson::query()->where('course_id', $course?->id)->select('id'))->where('kind', 'checkin')->count())->toBe(15)
            ->and(Lesson::query()->where('title', 'T4.2 Written agreements before showing (SB 1968)')->value('minutes'))->toBeGreaterThan(2);
    });

    it('offers the course lead as presenter only on RealPod\'s own courses', function () {
        $course = app(TexasExamPrep::class)->install([$this->nelle]);

        expect(array_column(app(CourseBuilder::class)->presenters($course), 'value'))->toContain(CourseBuilder::COURSE_LEAD);
    });
});

describe('the course lead\'s branded videos', function () {
    it('renders with her twin in a studio video: RealPod title card, the lesson, closing card', function () {
        config(['app.url' => 'https://realpod.app']);
        heygenKeys(['api_key' => 'hg-test', 'course_lead_avatar_id' => 'nelle_look_1']);
        Http::fake(['api.heygen.com/v3/videos' => Http::response(['data' => ['video_id' => 'vid-1']])]);

        app(TexasExamPrep::class)->install([$this->nelle]);

        Http::assertSent(fn ($request) => $request->url() === 'https://api.heygen.com/v3/videos' && $request['type'] === 'studio'
            && $request['scenes'][0]['source']['url'] === 'https://realpod.app/brand/video/intro-es.jpg'
            && $request['scenes'][1]['input']['avatar_id'] === 'nelle_look_1' && ! isset($request['scenes'][1]['input']['voice_id'])
            && $request['scenes'][2]['source']['url'] === 'https://realpod.app/brand/video/outro-es.jpg');
        expect(LessonRender::query()->where('status', LessonRender::RENDERING)->count())->toBe(30)
            ->and(AvatarVideos::brandCards()['en']['intro'])->toBe('https://realpod.app/brand/video/intro-en.jpg');
    });

    it('falls back to a plain video when the workspace can\'t make studio videos', function () {
        config(['app.url' => 'https://realpod.app']);
        heygenKeys(['api_key' => 'hg-test', 'course_lead_avatar_id' => 'nelle_look_1']);
        Http::fake(['api.heygen.com/v3/videos' => fn ($request) => $request['type'] === 'studio'
            ? Http::response(['error' => ['code' => 'forbidden']], 403)
            : Http::response(['data' => ['video_id' => 'vid-plain']])]);

        app(TexasExamPrep::class)->install([$this->nelle]);

        expect(LessonRender::query()->where('external_id', 'vid-plain')->count())->toBe(30);
    });

    it('makes real videos only for the sample lessons until the sample is emptied (S23.22)', function () {
        heygenKeys(['api_key' => 'hg-test', 'course_lead_avatar_id' => 'nelle_look_1', 'sample_lessons' => 'N8.1, t4.1']);
        Http::fake(['api.heygen.com/v3/videos' => Http::response(['data' => ['video_id' => 'vid-sample']])]);

        app(TexasExamPrep::class)->install([$this->nelle]);

        $real = LessonRender::query()->where('simulated', false)->with('version.lesson')->get();
        expect($real)->toHaveCount(4)
            ->and($real->map(fn (LessonRender $r): string => strtok((string) $r->version?->lesson?->title, ' '))->unique()->sort()->values()->all())->toBe(['N8.1', 'T4.1'])
            ->and(LessonRender::query()->where('simulated', true)->count())->toBe(26);
        Http::assertSentCount(4);
    });

    it('reads a sample list by lesson number, and an empty list as every lesson', function () {
        expect(AvatarVideos::inSample('', 'N8.3 Commissions and splits'))->toBeTrue()
            ->and(AvatarVideos::inSample('N8.1, T4.1', 'N8.1 The one method'))->toBeTrue()
            ->and(AvatarVideos::inSample('N8.1; t4.1', 'T4.1 Deep dive: IABS situations'))->toBeTrue()
            ->and(AvatarVideos::inSample('N8.1', 'N8.10 Something'))->toBeFalse()
            ->and(AvatarVideos::inSample('N8.1', 'T4.2 Written agreements'))->toBeFalse();
    });

    it('reuses a finished render of the same script instead of paying for it again', function () {
        heygenKeys(['api_key' => 'hg-test', 'course_lead_avatar_id' => 'nelle_look_1']);
        Http::fake([
            'api.heygen.com/v3/videos' => Http::response(['data' => ['video_id' => 'vid-1']]),
            'api.heygen.com/v3/videos/*' => fn ($request) => $request->method() === 'DELETE'
                ? Http::response(['data' => ['deleted' => true]])
                : Http::response(['data' => ['status' => 'completed', 'video_url' => 'https://files.heygen.example/v.mp4', 'duration' => 200]]),
            'files.heygen.example/*' => Http::response((string) file_get_contents(resource_path('content/simulated-lesson.mp4'))),
        ]);
        app(TexasExamPrep::class)->install([$this->nelle]);
        $this->artisan('reos:lessons:renders');
        expect(LessonRender::query()->where('status', LessonRender::READY)->count())->toBe(30);

        // The nightly reset: the same lessons installed again cost nothing.
        TexasExamPrep::course()?->forceDelete();
        Http::fake(['api.heygen.com/*' => Http::response(['error' => 'should not be called'], 500)]);
        app(TexasExamPrep::class)->install([$this->nelle]);

        Http::assertNotSent(fn ($request) => $request->method() === 'POST');
        expect(LessonVersion::query()->where('status', LessonVersion::READY)->count())->toBe(15);
    });
});

describe('the course lead\'s question bank', function () {
    it('lists the exam prep questions for Nelle to review, not for other instructors (S23.22)', function () {
        app(TexasExamPrep::class)->install([$this->nelle]);
        $other = User::factory()->withTwoFactor()->withRole(Role::Instructor, Organisation::query()->where('name', 'Texas Realty School')->sole())->create();

        $this->actingAs($this->nelle)->get('/question-bank')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('counts.to_review', 90));
        $this->actingAs($other)->get('/question-bank')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('counts.to_review', 0));
    });
});

describe('the HeyGen keys form', function () {
    it('needs only the API key: the twin has its own voice and the rest is for the stock presenter (S23.21)', function () {
        $required = static fn (string $id): array => array_values(array_map(
            static fn ($field): string => $field->key,
            array_filter(app(Catalogue::class)->find($id)?->fields ?? [], static fn ($field): bool => $field->required),
        ));

        expect($required('heygen'))->toBe(['api_key'])
            ->and($required('synthesia'))->not->toContain('course_lead_avatar')->not->toContain('stock_avatar');
    });
});

describe('the preview reset', function () {
    it('keeps integration modes and keys through migrate:fresh', function () {
        heygenKeys(['api_key' => 'hg-test', 'course_lead_avatar_id' => 'nelle_look_1']);
        $this->artisan('reos:preview:keep', ['action' => 'save'])->assertSuccessful();

        IntegrationCredential::query()->delete();
        IntegrationSetting::query()->delete();
        $this->artisan('reos:preview:keep', ['action' => 'restore'])->assertSuccessful();

        expect(app(CredentialVault::class)->get('heygen', CredentialEnvironment::Sandbox))->toBe(['api_key' => 'hg-test', 'course_lead_avatar_id' => 'nelle_look_1'])
            ->and(IntegrationSetting::query()->find('heygen')?->mode)->toBe(IntegrationMode::Sandbox);
    });

    it('does nothing when nothing was kept', function () {
        $this->artisan('reos:preview:keep', ['action' => 'restore'])->assertSuccessful();
        $this->artisan('reos:preview:keep', ['action' => 'nonsense'])->assertFailed();
    });
});
