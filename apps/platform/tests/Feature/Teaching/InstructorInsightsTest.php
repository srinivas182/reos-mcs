<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Enums\OrganisationType;
use App\Models\AuditEvent;
use App\Models\Course;
use App\Models\CourseProgress;
use App\Models\KbPassage;
use App\Models\Lesson;
use App\Models\Organisation;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\SessionBooking;
use App\Models\TestAttempt;
use App\Models\User;
use App\Notifications\InstructorNudge;
use App\Notifications\ReviewReplied;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

beforeEach(function () {
    Notification::fake();
    $this->school = Organisation::factory()->ofType(OrganisationType::School)->create(['name' => 'Texas Realty School']);
    $this->rachel = User::factory()->withRole(Role::Instructor, $this->school)->create(['name' => 'Dr. Rachel Hughes']);
    $this->marcus = User::factory()->withRole(Role::Instructor, $this->school)->create(['name' => 'Marcus Lee']);
    $this->course = Course::query()->create(['organisation_id' => $this->school->id, 'title' => 'Principles of Real Estate II', 'slug' => 'principles-ii', 'type' => 'qualifying', 'states' => ['TX'], 'hours' => 30]);
    $this->course->instructors()->attach($this->rachel->id);
    $this->lesson = Lesson::query()->create(['course_id' => $this->course->id, 'title' => 'Proration at closing', 'position' => 1, 'review_status' => 'approved']);
    $this->dana = User::factory()->withRole(Role::Candidate, $this->school)->create(['name' => 'Dana Brooks']);
    $this->james = User::factory()->withRole(Role::Candidate, $this->school)->create(['name' => 'James Carter']);
    CourseProgress::query()->create(['user_id' => $this->dana->id, 'course_id' => $this->course->id, 'percent' => 35, 'lessons_total' => 8]);
    CourseProgress::query()->create(['user_id' => $this->james->id, 'course_id' => $this->course->id, 'percent' => 82, 'lessons_total' => 8]);
    CourseProgress::query()->whereKey(CourseProgress::query()->where('user_id', $this->dana->id)->value('id'))->update(['updated_at' => now()->subDays(12)]);

    $q = fn (string $topic, string $text) => QuizQuestion::query()->create(['state_code' => 'TX', 'topic' => $topic, 'content' => ['en' => ['question' => $text, 'options' => ['a', 'b', 'c', 'd'], 'explanation' => '']], 'correct_option' => 0, 'source' => 'TREC']);
    $this->math = $q('math', 'What is the seller’s tax credit at a June 20 closing?');
    $this->math2 = $q('math', 'What is the commission on a $310,000 sale at 3%?');
    $this->agency = $q('agency', 'When may a broker appoint associates in an intermediary transaction?');
    $this->pretest = $q('contracts', 'A pretest item that isn’t scored.');

    // Dana misses both math questions in a practice test (the pretest item is ignored); James misses one math and gets agency right in a quiz.
    TestAttempt::query()->create(['user_id' => $this->dana->id, 'kind' => 'topic', 'mode' => 'practice', 'state_code' => 'TX', 'topic' => 'math',
        'question_ids' => [$this->math->id, $this->math2->id, $this->pretest->id], 'answers' => [$this->math->id => 2, $this->math2->id => 1, $this->pretest->id => 3], 'unscored' => [$this->pretest->id],
        'correct' => 0, 'total' => 2, 'started_at' => now()->subDays(12)->subHour(), 'submitted_at' => now()->subDays(12)]);
    QuizAttempt::query()->create(['user_id' => $this->james->id, 'kind' => 'practice', 'state_code' => 'TX', 'answers' => [
        ['question_id' => $this->math->id, 'choice' => 1, 'correct' => false], ['question_id' => $this->agency->id, 'choice' => 0, 'correct' => true],
    ], 'correct' => 1, 'total' => 2, 'completed_at' => now()->subDay()]);
});

it('shows the most-missed topics and questions across the instructor’s courses (the done-when)', function () {
    $this->actingAs($this->rachel, 'sanctum')->getJson('/api/v1/teaching/insights')->assertOk()
        ->assertJsonPath('data.students', 2)
        ->assertJsonPath('data.answers', 4)
        ->assertJsonPath('data.topics.0', ['topic' => 'math', 'missed' => 3, 'answered' => 3, 'students' => 2, 'lesson' => ['id' => $this->lesson->id, 'title' => 'Proration at closing']]) // a lesson that teaches the topic (S23.6, B071)
        ->assertJsonCount(1, 'data.topics')
        ->assertJsonPath('data.questions.0.question', 'What is the seller’s tax credit at a June 20 closing?')
        ->assertJsonPath('data.questions.0.missed', 2)
        ->assertJsonPath('data.lessons.0.title', 'Proration at closing');

    // Marcus teaches nothing here: no students, no insights.
    $this->actingAs($this->marcus, 'sanctum')->getJson('/api/v1/teaching/insights')->assertOk()->assertJsonPath('data.students', 0)->assertJsonCount(0, 'data.topics');
    $this->actingAs($this->dana, 'sanctum')->getJson('/api/v1/teaching/insights')->assertForbidden();
    $this->actingAs($this->rachel)->get('/teaching/insights')->assertOk()->assertInertia(fn (Assert $page) => $page->component('teaching/insights')->where('insights.topics.0.topic', 'math'));
});

it('never links a topic to a lesson about something else (S23.11, B071)', function () {
    // An agency lesson that mentions a contract once: not the lesson for Contracts.
    $agencyLesson = Lesson::query()->create(['course_id' => $this->course->id, 'title' => '6.2 Agency disclosure', 'position' => 2, 'review_status' => 'approved']);
    KbPassage::query()->create(['lesson_id' => $agencyLesson->id, 'course_id' => $this->course->id, 'language' => 'en', 'kind' => 'text', 'position' => 0,
        'content' => 'Agency: tell each party who you represent. Intermediary and fiduciary duties come first; the contract comes later.', 'content_hash' => 'h1']);
    QuizAttempt::query()->create(['user_id' => $this->dana->id, 'kind' => 'practice', 'state_code' => 'TX', 'answers' => [
        ['question_id' => $this->pretest->id, 'choice' => 1, 'correct' => false], ['question_id' => $this->agency->id, 'choice' => 1, 'correct' => false],
    ], 'correct' => 0, 'total' => 2, 'completed_at' => now()->subDay()]);

    $topics = collect($this->actingAs($this->rachel, 'sanctum')->getJson('/api/v1/teaching/insights')->assertOk()->json('data.topics'))->keyBy('topic');
    expect($topics['contracts']['lesson'])->toBeNull()
        ->and($topics['agency']['lesson'])->toBe(['id' => $agencyLesson->id, 'title' => '6.2 Agency disclosure']);
});

it('lists students at risk first, with why', function () {
    $this->actingAs($this->rachel, 'sanctum')->getJson('/api/v1/teaching/students')->assertOk()
        ->assertJsonPath('data.0.name', 'Dana Brooks')
        ->assertJsonPath('data.0.at_risk', true)
        ->assertJsonPath('data.0.reasons', ['inactive', 'low_practice'])
        ->assertJsonPath('data.0.practice', 0)
        ->assertJsonPath('data.0.courses.0.percent', 35)
        ->assertJsonPath('data.1.name', 'James Carter')
        ->assertJsonPath('data.1.at_risk', false);
    $this->actingAs($this->rachel)->get('/teaching/students')->assertOk()->assertInertia(fn (Assert $page) => $page->component('teaching/students')->has('students', 2));
});

it('nudges the students who missed a topic with the lesson, once a week', function () {
    $this->actingAs($this->rachel, 'sanctum')->postJson('/api/v1/teaching/nudges', ['topic' => 'math', 'lesson_id' => $this->lesson->id, 'note' => 'Ten minutes on prorations before Friday.'])
        ->assertOk()->assertJsonPath('sent', 2);

    Notification::assertSentTo([$this->dana, $this->james], InstructorNudge::class, fn (InstructorNudge $n) => $n->lessonId === $this->lesson->id && $n->appPath() === "/learn/{$this->lesson->id}");
    expect(AuditEvent::query()->where('action', 'teaching.nudged')->sole())
        ->organisation_id->toBe($this->school->id)
        ->properties->toMatchArray(['topic' => 'math', 'students' => 2]);

    $this->actingAs($this->rachel, 'sanctum')->postJson('/api/v1/teaching/nudges', ['topic' => 'math'])->assertUnprocessable()->assertJsonValidationErrors('topic');
    // Nobody missed agency; a lesson from someone else's course is refused.
    $this->actingAs($this->rachel, 'sanctum')->postJson('/api/v1/teaching/nudges', ['topic' => 'agency'])->assertUnprocessable()->assertJsonValidationErrors('topic');
    $other = Course::query()->create(['organisation_id' => $this->school->id, 'title' => 'Law of Agency', 'slug' => 'agency', 'type' => 'qualifying', 'states' => ['TX']]);
    $theirs = Lesson::query()->create(['course_id' => $other->id, 'title' => 'Duties', 'position' => 1, 'review_status' => 'approved']);
    $this->actingAs($this->rachel, 'sanctum')->postJson('/api/v1/teaching/nudges', ['topic' => 'contracts', 'lesson_id' => $theirs->id])->assertUnprocessable()->assertJsonValidationErrors('lesson_id');
});

it('shows session reviews that count and lets the instructor reply', function () {
    $booking = fn (User $student, int $stars, ?string $status = null, int $hoursAgo = 48) => SessionBooking::query()->create(['uuid' => (string) Str::uuid(), 'student_id' => $student->id, 'instructor_id' => $this->rachel->id,
        'starts_at' => now()->subDays(3), 'ends_at' => now()->subDays(3)->addMinutes(30), 'minutes' => 30, 'topic' => 'Real estate math', 'status' => 'completed', 'price_cents' => 4500,
        'rating' => $stars, 'rating_comment' => "{$stars} stars", 'rated_at' => now()->subHours($hoursAgo), 'review_status' => $status]);
    $ava = $booking($this->dana, 5);
    // Rated earlier than Dana, so the newest-first order never ties (it flaked when both shared a second).
    $booking($this->james, 4, null, 50);
    $booking($this->james, 1, 'pending');
    $booking($this->dana, 3, null, 2);

    $this->actingAs($this->rachel, 'sanctum')->getJson('/api/v1/teaching/reviews')->assertOk()
        ->assertJsonPath('data.count', 2)->assertJsonPath('data.average', 4.5);

    $this->actingAs($this->rachel, 'sanctum')->putJson("/api/v1/teaching/reviews/{$ava->uuid}/reply", ['reply' => 'So glad it clicked!'])
        ->assertOk()->assertJsonPath('data.reply', 'So glad it clicked!');
    $this->actingAs($this->rachel, 'sanctum')->putJson("/api/v1/teaching/reviews/{$ava->uuid}/reply", ['reply' => 'So glad it clicked, Dana!'])->assertOk();
    Notification::assertSentToTimes($this->dana, ReviewReplied::class, 1);
    expect(AuditEvent::query()->where('action', 'teaching.review_replied')->count())->toBe(2);

    $this->actingAs($this->marcus, 'sanctum')->putJson("/api/v1/teaching/reviews/{$ava->uuid}/reply", ['reply' => 'Hi'])->assertNotFound();
    $this->actingAs($this->dana, 'sanctum')->getJson('/api/v1/teaching/reviews')->assertForbidden();
    // The dashboard's rating now comes from these reviews.
    $this->actingAs($this->rachel)->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('teaching.rating', 4.5));
    $this->actingAs($this->rachel)->get('/teaching/reviews')->assertOk()->assertInertia(fn (Assert $page) => $page->component('teaching/reviews')->where('reviews.reviews.0.reply', 'So glad it clicked, Dana!'));
});
