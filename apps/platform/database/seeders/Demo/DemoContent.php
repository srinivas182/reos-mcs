<?php

declare(strict_types=1);

namespace Database\Seeders\Demo;

use App\Authorization\Membership;
use App\Authorization\Role;
use App\Billing\Entitlements;
use App\Billing\EntitlementSource;
use App\Billing\Ledger\Ledger;
use App\Content\Ai\LessonPipeline;
use App\Content\Builder\LessonReview;
use App\Content\Builder\SourceRole;
use App\Content\CourseStatus;
use App\Content\CourseType;
use App\Content\Delivery;
use App\Content\ExamSuccess;
use App\Content\Knowledge\Ingestion;
use App\Content\MediaKind;
use App\Content\MediaStatus;
use App\Content\Review\LessonReviews;
use App\Content\Review\QuestionBank;
use App\Content\TexasExamPrep;
use App\Enums\OnboardingPath;
use App\Models\CeCompletion;
use App\Models\Course;
use App\Models\CourseApproval;
use App\Models\CourseModule;
use App\Models\Lesson;
use App\Models\LessonVersion;
use App\Models\Organisation;
use App\Models\ReviewItem;
use App\Models\User;
use App\Services\Authorization\Memberships;
use App\Services\Content\LessonFiles;
use App\Sessions\SessionBookings;
use App\Tenancy\Tenancy;
use Database\Seeders\Demo\Journeys\DemoCast;

/**
 * REOS content as on web journey screen 63 (A5.3): Principles of Real Estate
 * II (qualifying, TREC-approved, live) with the agency disclosure lesson and
 * its video captions; Contracts for new agents (CE, live with TREC CE
 * 30117); and a short Spanish review course. Their passages are built,
 * so the content library's search works at once; and Exam day strategies
 * waiting for review with a legal flag. Safe to run again.
 */
final readonly class DemoContent
{
    /** RealPod's course lead for Texas exam prep (S23.19). */
    public const NELLE = 'nelle.tatum@realpod.example';

    /** A candidate with the exam prep unlocked, to walk through the course and its library (S23.20). */
    public const EXAM_LEARNER = 'carlos.garcia@realpod.example';

    private const CAPTIONS = "WEBVTT\n\n00:00:01.000 --> 00:00:06.000\nWelcome back. Today we talk about agency disclosure in Texas.\n\n"
        ."00:00:20.000 --> 00:00:26.000\nEvery license holder must explain who they represent.\n\n"
        ."00:04:05.000 --> 00:04:12.000\nSo before you talk about price or terms, hand them the IABS form.\n\n"
        ."00:04:12.500 --> 00:04:18.000\nThat is the Information About Brokerage Services notice.\n";

    /** Lesson 6.3's own captions (S23.6, B100). */
    private const APPOINTED_CAPTIONS = "WEBVTT\n\n00:00:01.000 --> 00:00:06.000\nWelcome back. This lesson covers intermediaries and appointed agents.\n\n00:00:20.000 --> 00:00:27.000\nA broker can be an intermediary if both parties agree in writing.\n\n00:01:00.000 --> 00:01:07.000\nThe intermediary must treat both parties fairly and honestly.\n\n00:01:40.000 --> 00:01:47.000\nThe broker may appoint one license holder to each party.\n\n00:02:20.000 --> 00:02:27.000\nAppointed license holders may advise the party they were appointed to.\n\n00:02:50.000 --> 00:02:57.000\nNext: disclosures that must stay confidential.\n";

    public function __construct(private Ingestion $ingestion, private LessonPipeline $pipeline, private Ledger $ledger) {}

    public function seed(): void
    {
        // Texas Realty School's own courses and their approvals (A7.1, screen 50).
        $school = Organisation::query()->where('name', 'Texas Realty School')->value('id');
        $principles = $this->course('principles-of-real-estate-ii', 'Principles of Real Estate II', CourseType::Qualifying, 30, CourseStatus::Live, is_int($school) ? $school : null);
        $this->approval($principles, Delivery::SelfPaced, 'TREC 0451', CourseApproval::APPROVED, '2024-09-01', '2028-08-31');
        // Filed with TREC for AI avatar delivery, waiting.
        $this->approval($principles, Delivery::AiAvatar, null, CourseApproval::PENDING, null, null);
        // Each lesson counts the time its video gives (S23.13, B277): 4:22 and 3:00.
        $agency = $this->lesson($principles, '6.2 Agency disclosure', 'en', 5,
            "# First contact\nGive the Information About Brokerage Services (IABS) form at the first substantive contact with a party. "
            ."A substantive contact is any talk about a specific property, price or terms.\n\n"
            ."# Who you represent\nExplain whether you represent the buyer, the seller, or act as an intermediary. "
            .'An intermediary needs written consent from both parties and must treat them fairly.');
        $this->video($agency);
        $this->captions($agency);
        $appointed = $this->lesson($principles, '6.3 Intermediary and appointed agents', 'en', 3,
            "# Appointments\nWith written consent, the broker may appoint a different license holder to each party. "
            .'Appointed license holders may give opinions and advice to the party they were appointed to.');
        // Every demo lesson in the module plays a video (S23.5, B002).
        // Its own video and captions, not 6.2's (S23.6, B100).
        $this->video($appointed, 'appointed-agents.mp4', 180);
        $this->captions($appointed, self::APPOINTED_CAPTIONS, 'appointed-agents.vtt');

        $this->builderModule($principles);
        // Live with its TREC CE approval: agents completed it, and brokerages can assign it (S23.4, B054).
        $contracts = $this->course('contracts-for-new-agents', 'Contracts for new agents', CourseType::Ce, 4, CourseStatus::Live, is_int($school) ? $school : null);
        // Its lessons, so a live course is never empty and "option period" finds a lesson (S23.6, B110).
        $this->lesson($contracts, '1.1 The One to Four Family Residential Contract', 'en', 25,
            'The One to Four Family Residential Contract (Resale) is the TREC promulgated form for most Texas home sales. '
            .'License holders must use promulgated forms when one applies, and may not practice law by drafting new terms. '
            .'Read every paragraph with your client before they sign, and fill in each blank or mark it not applicable.');
        $this->lesson($contracts, '1.2 The option period and earnest money', 'en', 30,
            'The option period gives the buyer the unrestricted right to end the contract by paying the option fee and giving notice in time. '
            .'The option fee goes to the seller within three days after the effective date; the earnest money goes to the escrow agent named in the contract. '
            .'Count option period days from the effective date, and the period ends at 5:00 p.m. local time where the property is on the last day.');
        $this->lesson($contracts, '1.3 Addenda, amendments and closing dates', 'en', 25,
            'Use the TREC third party financing addendum when the buyer needs a loan, and the seller’s disclosure notice for most resales. '
            .'Changes after signing go on the amendment form, signed by both parties. '
            .'Put every key date in the deal: effective date, option period end, financing deadline, survey, title commitment and closing.');
        // In a module, so the course page shows them as the catalog counts them (S23.15, B356).
        $module = CourseModule::query()->firstOrCreate(['course_id' => $contracts->id, 'title' => 'The resale contract'], ['position' => 1]);
        Lesson::query()->where('course_id', $contracts->id)->whereNull('course_module_id')->update(['course_module_id' => $module->id]);
        // Expires in 25 days: on the school dashboard's "Needs attention".
        $this->approval($contracts, Delivery::SelfPaced, 'TREC CE 30117', CourseApproval::APPROVED, '2024-12-15', now()->addDays(25)->toDateString());

        // James took it in May: his certificate shows its TREC course number (S23.4, B035).
        $james = User::query()->where('email', 'james.miller@demo.reos.test')->value('id');
        if (is_int($james)) {
            CeCompletion::query()->where('user_id', $james)->where('course_code', 'contracts')->whereNull('course_id')
                ->update(['course_id' => $contracts->id, 'title' => 'Contracts for new agents', 'hours' => $contracts->hours ?? '4.0']);
        }

        // Dr. Rachel Hughes teaches both (A7.1b, screen 52); her avatar consent is hers to give.
        $rachel = User::query()->where('email', 'rachel.hughes@demo.reos.test')->value('id');

        if (is_int($rachel)) {
            $principles->instructors()->syncWithoutDetaching([$rachel]);
            $contracts->instructors()->syncWithoutDetaching([$rachel]);
        }

        // Waiting for review with one legal flag (screen 63).
        $strategies = $this->course('exam-day-strategies', 'Exam day strategies', CourseType::TestPrep, 2, CourseStatus::InReview);
        $this->lesson($strategies, 'Pacing the national portion', 'en', 12,
            "# Pacing\nAllow about one minute per question and flag anything that takes longer. "
            .'Candidates who follow this plan are guaranteed to pass on the first try.');

        // REOS's Exam success course (A9.2f), waiting for review by the school's instructor.
        $rachelUser = is_int($rachel) ? User::query()->find($rachel) : null;
        app(ExamSuccess::class)->install($rachelUser === null ? [] : [$rachelUser]);

        // RealPod's Texas Sales Agent Exam Prep (S23.19): Nelle Tatum, course lead, reviews it.
        $this->examPrep();

        // Its own short Spanish course, not a translation of Exam success (which waits for review),
        // so the catalog doesn't show a Spanish version live before the English one (S23.13, B315).
        $exam = $this->course('exito-en-el-examen-texas', 'Repaso en español: representación', CourseType::TestPrep, null, CourseStatus::Live);
        $this->lesson($exam, 'Representación y divulgación', 'es', 15,
            "# Primer contacto\nEntregue el formulario de Información sobre Servicios de Corretaje (IABS) en el primer contacto sustancial. "
            .'Explique a quién representa antes de hablar de precio o condiciones.');
    }

    private function course(string $slug, string $title, CourseType $type, ?int $hours, CourseStatus $status, ?int $owner = null): Course
    {
        return Course::withTrashed()->updateOrCreate(['slug' => $slug], [
            'organisation_id' => $owner,
            'title' => $title,
            'type' => $type,
            'states' => ['TX'],
            'hours' => $hours,
            'status' => $status,
            'published_at' => $status === CourseStatus::Live ? now() : null,
            'deleted_at' => null,
        ]);
    }

    /**
     * The course builder (A7.2, screen 43): the agency lessons sit in a module
     * with its source material (a recorded class's captions, already read)
     * and one hand-written lesson still in draft.
     */
    private function builderModule(Course $course): void
    {
        $module = CourseModule::query()->firstOrCreate(['course_id' => $course->id, 'title' => 'Agency in Texas'], ['position' => 1]);
        Lesson::query()->where('course_id', $course->id)->whereNull('course_module_id')->update(['course_module_id' => $module->id]);

        $path = 'tenants/'.($course->organisation_id ?? 0).'/courses/'.$course->id.'/sources/agency-class-2027-02-10.vtt';
        LessonFiles::disk()->put($path, self::CAPTIONS);
        $module->sources()->updateOrCreate(['original_name' => 'Agency class, Feb 10 (captions).vtt'], [
            'role' => SourceRole::Captions, 'kind' => MediaKind::Captions, 'path' => $path, 'mime' => 'text/vtt', 'size' => strlen(self::CAPTIONS),
            'status' => MediaStatus::Ready, 'scanned_at' => now(), 'transcript' => self::CAPTIONS, 'position' => 1, 'words' => 52,
            'sections' => [['page' => null, 'text' => 'Welcome back. Today we talk about agency disclosure in Texas. Every license holder must explain who they represent. So before you talk about price or terms, hand them the IABS form. That is the Information About Brokerage Services notice.']],
        ]);

        $draft = Lesson::query()->firstOrCreate(['course_id' => $course->id, 'title' => '6.4 The IABS form, step by step'], [
            'course_module_id' => $module->id, 'language' => 'en', 'position' => 4, 'review_status' => LessonReview::Draft,
        ]);
        $draft->forceFill(['course_module_id' => $module->id, 'review_status' => LessonReview::Draft])->save();

        $this->aiLesson($course, $module);
    }

    /**
     * The school's AI credits and one AI lesson made end to end from the
     * module's captions (A7.3), with the simulators: the script with its
     * sources in English and Spanish, two placeholder videos with captions,
     * and its check-ins, questions and flashcards waiting for review.
     */
    private function aiLesson(Course $course, CourseModule $module): void
    {
        $school = $course->owner;
        // The school's administrator builds the lesson and Rachel reviews it, so a send-back
        // goes to Paul, never to a student (S23.5 B091).
        $author = User::query()->where('email', Personas::email('paul.diaz'))->first() ?? $course->instructors()->first();

        if ($school === null || $author === null) {
            return;
        }

        if (! $this->ledger->posted('pool_funded', 'demo', 'school-credits-'.$school->id)) {
            $this->ledger->post('pool_funded', [[$this->ledger->platform('credits_sold'), -5000], [$this->ledger->organisation($school, 'credits'), 5000]], 'demo', 'school-credits-'.$school->id, 'Demo credits');
        }

        if (LessonVersion::query()->whereIn('lesson_id', $module->lessons()->pluck('id'))->exists()) {
            return;
        }

        $queue = config('queue.default');
        config(['queue.default' => 'sync']);

        try {
            $this->pipeline->generate($course, $module, 15, $author);
            $this->pipeline->checkRenders();
        } finally {
            config(['queue.default' => $queue]);
        }
    }

    /**
     * The exam prep with its written units published by Nelle, as after her
     * review, so candidates can study them. T4.2 (the 2026 written agreement
     * rule) waits for her review, to show the review screen in the demo.
     */
    private function examPrep(): void
    {
        // Nelle signs in with the demo password to review; an instructor at the demo school,
        // outside the one-persona-per-role list.
        $school = Organisation::query()->where('name', 'Texas Realty School')->first();
        $nelle = User::query()->firstOrCreate(['email' => self::NELLE], [
            'name' => 'Nelle Tatum', 'password' => DemoCast::password(), 'email_verified_at' => now(),
        ]);
        $memberships = app(Memberships::class);
        if ($school !== null && ! collect($memberships->of($nelle))->contains(static fn (Membership $m): bool => $m->is(Role::Instructor, $school->id))) {
            $memberships->attach($nelle, Role::Instructor, $school);
        }

        $examPrep = app(TexasExamPrep::class);
        $course = $examPrep->install([$nelle]);
        $course->forceFill(['status' => CourseStatus::Live])->save();
        // The optional Go Deeper library beside it (S23.20).
        $library = $examPrep->installLibrary([$nelle]);
        $library->forceFill(['status' => CourseStatus::Live])->save();

        // Carlos, a Texas candidate who has bought test prep, signs in to show both (S23.20).
        $carlos = User::query()->firstOrCreate(['email' => self::EXAM_LEARNER], [
            'name' => 'Carlos Garcia', 'password' => DemoCast::password(), 'email_verified_at' => now(),
        ]);
        $carlos->forceFill(['onboarding_path' => OnboardingPath::BecomeAgent->value, 'exam_month' => '2027-03-01', 'minutes_per_day' => 60, 'reminder_time' => '19:30', 'onboarded_at' => $carlos->onboarded_at ?? now()])->save();
        if ($school !== null && ! collect($memberships->of($carlos))->contains(static fn (Membership $m): bool => $m->is(Role::Candidate, $school->id))) {
            $memberships->attach($carlos, Role::Candidate, $school);
        }
        app(Entitlements::class)->grant($carlos, ['learn.test_prep'], EntitlementSource::Admin, null, 'TX');

        // Her paid 1-on-1 sessions, as agreed: $25 for 30 minutes, $45 for 60, 20 hours a week to start.
        // She can change them under Sessions; the school sets the most it allows.
        if ($school !== null) {
            $evening = [['17:00', '21:00']];
            app(Tenancy::class)->run($school->id, static fn () => app(SessionBookings::class)->saveOffer($nelle, [
                'bio' => 'Course lead for RealPod\'s Texas exam prep. One-on-one help with agency, contracts, the 2026 rules and exam math.',
                'languages' => ['en'], 'topics' => ['Exam prep', 'Texas agency', 'Contracts', 'Exam math'],
                'hours' => ['mon' => $evening, 'tue' => $evening, 'wed' => $evening, 'thu' => $evening, 'fri' => $evening],
                'timezone' => 'America/Chicago', 'price_30_cents' => 2500, 'price_60_cents' => 4500, 'active' => true,
            ]));
        }

        $reviews = app(LessonReviews::class);
        $bank = app(QuestionBank::class);

        foreach (Lesson::query()->whereIn('course_id', [$course->id, $library->id])->with('versions.renders')->orderBy('course_id')->orderBy('position')->get() as $lesson) {
            $version = $lesson->versions->sortByDesc('version')->first();

            // T4.2 in the core course stays in Nelle's queue, to review live in the demo.
            if ($version === null || $version->review_state === 'approved' || ($lesson->course_id === $course->id && str_starts_with($lesson->title, 'T4.2 '))) {
                continue;
            }

            // The simulator's renders are ready at once; a real render still on its way stays in review.
            foreach ($version->renders as $render) {
                $this->pipeline->check($render);
            }
            $version->refresh();

            if ($version->status !== LessonVersion::READY) {
                continue;
            }

            foreach (array_keys($version->lines ?? []) as $n) {
                $reviews->approveLine($version, $n, $nelle);
            }
            foreach (ReviewItem::query()->where('lesson_version_id', $version->id)->get() as $item) {
                $item->kind === 'question' ? $bank->approve($item, $nelle) : $reviews->item($item, 'approve', $nelle);
            }
            $reviews->publish($version->refresh(), $nelle);
        }
    }

    private function approval(Course $course, Delivery $delivery, ?string $number, string $status, ?string $approvedOn, ?string $expiresOn): void
    {
        $course->approvals()->updateOrCreate(['state_code' => 'TX', 'delivery' => $delivery->value], [
            'number' => $number, 'hours' => $course->hours, 'status' => $status, 'approved_on' => $approvedOn, 'expires_on' => $expiresOn,
            'max_hours_per_day' => 12, 'checkin_minutes' => 15, 'presence_percent' => 100, 'makeup_min_percent' => 67, 'makeup_days' => 90,
        ]);
    }

    private function lesson(Course $course, string $title, string $language, int $minutes, string $body): Lesson
    {
        $lesson = Lesson::withTrashed()->updateOrCreate(['course_id' => $course->id, 'title' => $title], [
            'language' => $language,
            'minutes' => $minutes,
            'body' => $body,
            'position' => (int) Lesson::query()->where('course_id', $course->id)->count() + 1,
            'deleted_at' => null,
        ]);
        $this->ingestion->ingest($lesson);

        return $lesson;
    }

    /** The lesson video's captions, so what's said is searchable with its moment. */
    /**
     * A short demo video for the lesson (a title card with the clock and the
     * caption lines at their times), so the player shows and a transcript
     * line plays from its moment. Real lessons upload theirs in the content
     * library and stream through Mux.
     */
    private function video(Lesson $lesson, string $file = 'agency-disclosure.mp4', int $seconds = 262): void
    {
        $path = 'platform/lessons/'.$lesson->id.'/demo-'.$file;
        $bytes = (string) file_get_contents(__DIR__.'/assets/'.$file);
        LessonFiles::disk()->put($path, $bytes);

        $lesson->media()->updateOrCreate(['path' => $path], [
            'kind' => MediaKind::Video,
            'original_name' => $file,
            'mime' => 'video/mp4',
            'size' => strlen($bytes),
            'status' => MediaStatus::Ready,
            'duration_seconds' => $seconds,
            'scanned_at' => now(),
        ]);
    }

    private function captions(Lesson $lesson, string $vtt = self::CAPTIONS, string $file = 'agency-disclosure.vtt'): void
    {
        $path = 'platform/lessons/'.$lesson->id.'/demo-'.$file;
        LessonFiles::disk()->put($path, $vtt);

        $lesson->media()->updateOrCreate(['path' => $path], [
            'kind' => MediaKind::Captions,
            'original_name' => $file,
            'mime' => 'text/vtt',
            'size' => strlen($vtt),
            'status' => MediaStatus::Ready,
            'transcript' => $vtt,
            'scanned_at' => now(),
        ]);
        $this->ingestion->ingest($lesson);
    }
}
