<?php

declare(strict_types=1);

use App\Accounting\QuickBooksExports;
use App\Accounting\SimulatedQuickBooks;
use App\Associations\AssociationActivities;
use App\Authorization\Role;
use App\Billing\Ledger\Ledger;
use App\Billing\Ledger\Points;
use App\Billing\Plans;
use App\Billing\PriceInterval;
use App\Billing\ProductStatus;
use App\Billing\SponsorCodes;
use App\Brokerage\BrokerageRules;
use App\Content\Ai\LessonPipeline;
use App\Content\Avatars\AvatarConsents;
use App\Content\MediaKind;
use App\Content\Review\LessonReviews;
use App\Content\Review\QuestionBank;
use App\Enums\LicenceStatus;
use App\Enums\LicenceType;
use App\Enums\OrganisationType;
use App\Features\Flags;
use App\Features\Rollouts;
use App\Http\Middleware\EnsureAdminTwoStep;
use App\Integrations\IntegrationMode;
use App\Licences\Ce\CeReporting;
use App\Models\AccountingConnection;
use App\Models\AgentFeedback;
use App\Models\AgentPage;
use App\Models\AssociationProgramEnrolment;
use App\Models\AuditEvent;
use App\Models\BrokerageChallenge;
use App\Models\BrokerOffer;
use App\Models\BrokerQuestion;
use App\Models\CandidateSponsorship;
use App\Models\CeCompletion;
use App\Models\CeReport;
use App\Models\Connection;
use App\Models\Course;
use App\Models\CourseModule;
use App\Models\CourseProgress;
use App\Models\Deal;
use App\Models\GatewaySetting;
use App\Models\IntegrationSetting;
use App\Models\Invitation;
use App\Models\Lesson;
use App\Models\LessonMedia;
use App\Models\LessonVersion;
use App\Models\Licence;
use App\Models\LicenceJourney;
use App\Models\MessageReport;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\PointsCampaign;
use App\Models\PolicyManual;
use App\Models\PolicyPassage;
use App\Models\PrivacyRequest;
use App\Models\ProblemReport;
use App\Models\Product;
use App\Models\ProviderCategory;
use App\Models\ProviderLicence;
use App\Models\QuizAttempt;
use App\Models\QuizQuestion;
use App\Models\ReviewItem;
use App\Models\SessionBooking;
use App\Models\SiteLead;
use App\Models\SiteMedia;
use App\Models\SitePage;
use App\Models\SitePost;
use App\Models\SocialPost;
use App\Models\State;
use App\Models\SupportAccessGrant;
use App\Models\User;
use App\Practice\StudyGroups;
use App\Privacy\ConsentMethod;
use App\Privacy\ConsentPurpose;
use App\Rewards\PointRates;
use App\Rewards\PointsStatements;
use App\Services\Ai\AiSettings;
use App\Services\Content\Courses;
use App\Services\Content\LessonFiles;
use App\Services\Content\Lessons;
use App\Services\Licences\Licences;
use App\Services\Privacy\Consents;
use App\Services\Privacy\PrivacyRequests;
use App\Services\StateRules\StateRules;
use App\Services\Tenancy\Invitations;
use App\Services\Tenancy\SingleSignOn;
use App\Services\Tenancy\SupportAccess;
use App\Services\Tenancy\TenantDomains;
use App\Site\SitePages;
use App\Sso\SsoProtocol;
use App\Tenancy\Tenancy;
use App\VirtualBroker\PolicyKnowledge;
use App\VirtualBroker\VirtualBroker;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

uses(RefreshDatabase::class);

/*
| A4.3b "done when": every admin action is in the audit log. This walks every
| admin route that changes something and checks it writes an audit row with
| the actor, the tenant and the IP address. A new admin route fails the first
| test until it is listed here, so nothing slips through unaudited.
*/

/** @var array{actor: User, method: string, uri: string, data?: array<string, mixed>, tenant: int|null, confirmed?: bool} */
function auditCase(User $actor, string $method, string $uri, array $data = [], ?int $tenant = null, bool $confirmed = false): array
{
    return compact('actor', 'method', 'uri', 'data', 'tenant', 'confirmed');
}

/** The website's home page (S22), with a draft waiting when asked. */
function auditSitePage(bool $draft = false): SitePage
{
    app(SitePages::class)->installDefaults();
    $home = SitePage::query()->where('slug', 'home')->sole();
    if ($draft) {
        $blocks = $home->blocks;
        $blocks[0]['text']['en']['title'] = 'A new headline';
        $home->update(['draft_blocks' => $blocks]);
    }

    return $home;
}

function auditSiteMedia(): SiteMedia
{
    return SiteMedia::query()->create(['path' => 'site/media/test.webp', 'width' => 1200, 'height' => 800, 'bytes' => 1000, 'alt' => ['en' => 'Agents in an office']]);
}

/** @return array<string, mixed> */
function auditSitePostData(array $overrides = []): array
{
    return [
        'slug' => 'spring-market-update', 'title' => ['en' => 'Spring market update'], 'summary' => ['en' => 'What changed.'],
        'body' => ['en' => 'Prices held steady.'], 'status' => 'draft', ...$overrides,
    ];
}

function auditSitePost(): SitePost
{
    return SitePost::query()->create(['slug' => 'spring-market-update', 'title' => ['en' => 'Spring market update'], 'summary' => ['en' => ''], 'body' => ['en' => 'Prices held steady.'], 'status' => 'draft']);
}

function auditOps(): User
{
    return User::factory()->superAdmin()->create(['name' => 'Ops Srini']);
}

/** A brokerage with QuickBooks connected in the simulator (B17.3). */
function auditQuickBooks(Organisation $lone, User $linda, bool $mapped): void
{
    IntegrationSetting::query()->updateOrCreate(['integration_id' => 'quickbooks-online'], ['mode' => IntegrationMode::Simulator]);
    app(Tenancy::class)->asPlatform(static fn () => AccountingConnection::query()->create([
        'organisation_id' => $lone->id, 'mode' => 'simulator', 'realm_id' => SimulatedQuickBooks::REALM, 'company_name' => 'Lone Star Realty LLC', 'connected_by' => $linda->id,
        'accounts' => $mapped ? array_combine(QuickBooksExports::ROLES, ['35', '81', '33', '34', '60', '36']) : null,
    ]));
}

/** @return array{0: Organisation, 1: User} */
function auditBrokerage(): array
{
    $lone = Organisation::factory()->create(['name' => 'Lone Star Realty', 'slug' => 'lone-star']);

    return [$lone, User::factory()->withRole(Role::Broker, $lone)->withTwoFactor()->create(['name' => 'Linda Park'])];
}

/**
 * A school with a CE course and one completion, and with $reported a report holding it (A11.3).
 *
 * @return array{0: Organisation, 1: User, 2: CeReport|null, 3: CeCompletion}
 */
function auditCeReport(bool $reported = false): array
{
    [$school, $paul] = auditSchoolCourse();
    $course = Course::query()->create(['organisation_id' => $school->id, 'title' => 'Legal Update I', 'slug' => 'legal-update-1', 'type' => 'ce', 'states' => ['TX'], 'hours' => 4]);
    $course->approvals()->create(['state_code' => 'TX', 'delivery' => 'self_paced', 'number' => '40123', 'status' => 'approved']);
    $james = User::factory()->withRole(Role::Agent)->create();
    Licence::query()->create(['user_id' => $james->id, 'state_code' => 'TX', 'type' => LicenceType::SalesAgent, 'number' => '0798765', 'status' => LicenceStatus::Active]);
    $completion = CeCompletion::query()->forceCreate(['user_id' => $james->id, 'state_code' => 'TX', 'title' => 'Legal Update I', 'hours' => 4, 'completed_on' => now()->subDay()->toDateString(), 'source' => 'reos', 'course_id' => $course->id]);
    $report = $reported ? app(CeReporting::class)->create($school, $paul, '2026-01-01', now()->toDateString(), 'file') : null;

    return [$school, $paul, $report, $completion];
}

/**
 * A brokerage with an agent's question waiting for the broker, and with $faq an FAQ entry (A12.1).
 *
 * @return array{0: Organisation, 1: User, 2: BrokerQuestion, 3: PolicyPassage|null}
 */
function auditBrokerQuestion(bool $faq = false): array
{
    [$lone, $linda] = auditBrokerage();
    $james = User::factory()->withRole(Role::Agent, $lone)->create();
    $question = app(VirtualBroker::class)->ask($james, 'Can I pay a referral fee to my cousin?', null);
    $entry = $faq ? app(PolicyKnowledge::class)->addFaq($lone, 'Who approves yard signs?', 'The office does.', null) : null;

    return [$lone, $linda, $question, $entry];
}

/**
 * A brokerage with an agent's post waiting for approval (B12.1).
 *
 * @return array{0: Organisation, 1: User, 2: SocialPost}
 */
function auditPendingPost(): array
{
    [$lone, $linda] = auditBrokerage();
    $james = User::factory()->withRole(Role::Agent, $lone)->create();
    $post = SocialPost::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $james->id, 'body' => 'Open house Saturday', 'media' => [], 'attribution' => 'James · Lone Star Realty', 'status' => 'approval', 'approval_requested_at' => now()]);

    return [$lone, $linda, $post];
}

/** @return array{0: Organisation, 1: User, 2: Course} */
function auditSchoolCourse(): array
{
    $school = Organisation::factory()->ofType(OrganisationType::School)->create(['name' => 'Texas Realty School']);
    $paul = User::factory()->withTwoFactor()->withRole(Role::SchoolAdmin, $school)->create(['name' => 'Paul Diaz']);
    $course = Course::query()->create(['organisation_id' => $school->id, 'title' => 'Principles of Real Estate II', 'slug' => 'principles-ii', 'type' => 'qualifying', 'states' => ['TX'], 'hours' => 30]);

    return [$school, $paul, $course];
}

/** @return array{0: Organisation, 1: User, 2: Course, 3: User, 4: CourseModule, 5: Lesson} */
function auditBuilder(): array
{
    [$school, $paul, $course] = auditSchoolCourse();
    $rachel = User::factory()->withRole(Role::Instructor, $school)->create(['name' => 'Dr. Rachel Hughes']);
    $course->instructors()->attach($rachel->id);
    $module = CourseModule::query()->create(['course_id' => $course->id, 'title' => 'Agency', 'position' => 1]);
    $lesson = Lesson::query()->create(['course_id' => $course->id, 'course_module_id' => $module->id, 'title' => 'Who you represent', 'position' => 1, 'body' => 'Explain who you represent.', 'review_status' => 'draft']);

    return [$school, $paul, $course, $rachel, $module, $lesson];
}

/** A builder module with source material and a school with credits, for AI lessons (A7.3). */
function auditAiModule(): array
{
    Storage::fake(config()->string('reos.content.disk'));
    [$school, $paul, $course, $rachel, $module, $lesson] = auditBuilder();
    $module->sources()->create([
        'role' => 'script', 'kind' => 'document', 'path' => "tenants/{$school->id}/courses/{$course->id}/sources/a.pdf", 'original_name' => 'Agency script.pdf',
        'mime' => 'application/pdf', 'size' => 100, 'status' => 'ready', 'scanned_at' => now(), 'position' => 1, 'words' => 20,
        'sections' => [['page' => 1, 'text' => 'In Texas, a license holder tells each party who they represent at the first substantive contact.']],
    ]);
    $ledger = app(Ledger::class);
    $ledger->post('pool_funded', [[$ledger->platform('credits_sold'), -500], [$ledger->organisation($school, 'credits'), 500]], 'organisation', (string) $school->id);

    return [$school, $paul, $course, $rachel, $module, $lesson];
}

/** An AI lesson made end to end (simulators), waiting for review (A8.1). */
function auditReviewLesson(string $text = 'Agents disclose who they represent at the first contact. The IABS form explains it.'): array
{
    [$school, $paul, $course, $rachel, $module] = auditAiModule();
    $module->sources()->update(['sections' => [['page' => 1, 'text' => $text]], 'words' => str_word_count($text)]);
    app(LessonPipeline::class)->generate($course, $module, 15, $rachel);
    app(LessonPipeline::class)->checkRenders();

    return [$school, $paul, $course, $rachel, $module->lessons()->whereHas('versions')->sole()];
}

/** @return array{0: Organisation, 1: User} */
function auditAssociation(): array
{
    $texas = Organisation::factory()->ofType(OrganisationType::Association)->create(['name' => 'Texas REALTORS®', 'slug' => 'texas-realtors']);

    return [$texas, User::factory()->withRole(Role::AssociationAdmin, $texas)->withTwoFactor()->create(['name' => 'Karen Webb'])];
}

function auditInvitation(Organisation $lone, User $linda): Invitation
{
    app(Invitations::class)->invite($lone, $linda, [['email' => 'rosa@example.com', 'phone' => null, 'name' => 'Rosa Lima']], Role::Agent, null, 'en');

    return app(Tenancy::class)->asPlatform(fn () => Invitation::query()->sole());
}

function auditGrant(Organisation $lone, User $ops, bool $approve = false, ?User $linda = null): SupportAccessGrant
{
    $grant = app(SupportAccess::class)->ask($lone, $ops, 'Linda asked us to check her calendar sync');

    return $approve && $linda !== null ? app(SupportAccess::class)->answer($grant, $linda, true) : $grant;
}

function auditCourse(User $ops): Course
{
    return app(Courses::class)->create(['title' => 'Principles of Real Estate II', 'type' => 'test_prep', 'states' => ['TX']], $ops);
}

function auditLesson(User $ops): Lesson
{
    return app(Lessons::class)->create(auditCourse($ops), ['title' => 'Agency disclosure'], $ops);
}

function auditPlan(User $ops): Product
{
    return app(Plans::class)->create(['name' => 'Agent Core', 'kind' => 'plan', 'buyer' => 'agent'], $ops);
}

/** @return array{0: Course, 1: string} a course with a flagged line, and the flag */
function auditFlag(User $ops): array
{
    $lesson = auditLesson($ops);
    app(Lessons::class)->update($lesson, ['body' => 'We guarantee you pass.'], $ops);

    return [$lesson->course, $lesson->passages()->sole()->content_hash.':guarantee'];
}

/** A captions file uploaded to storage, waiting for "done". */
function auditFile(User $ops): LessonMedia
{
    $bytes = "WEBVTT\n\n00:00:01.000 --> 00:00:02.000\nHello";
    $media = app(LessonFiles::class)->begin(auditLesson($ops), MediaKind::Captions, 'a.vtt', strlen($bytes), $ops)['media'];
    LessonFiles::disk()->put($media->path, $bytes);

    return $media;
}

/** @return array<string, Closure(TestCase): array<string, mixed>> */
function adminActions(): array
{
    $stripe = ['publishable_key' => 'example-publishable-key-0001', 'secret_key' => 'sk_live_fake-0000-0000-9876', 'webhook_secret' => 'example-webhook-secret-4321'];

    return [
        // Super admin: Integration Hub and catalogue (screens 64–65).
        'integrations.keys.update' => fn () => auditCase(auditOps(), 'PUT', '/admin/integrations/stripe/keys/live', ['values' => $stripe], confirmed: true),
        'integrations.keys.destroy' => function () use ($stripe) {
            $ops = auditOps();
            test()->actingAs($ops)->withSession(['auth.password_confirmed_at' => time()])->put('/admin/integrations/stripe/keys/live', ['values' => $stripe]);

            return auditCase($ops, 'DELETE', '/admin/integrations/stripe/keys/live', confirmed: true);
        },
        'integrations.mode.update' => fn () => auditCase(auditOps(), 'PATCH', '/admin/integrations/stripe/mode', ['mode' => 'off'], confirmed: true),
        'integrations.checks.store' => fn () => auditCase(auditOps(), 'POST', '/admin/integrations/stripe/checks/sandbox', confirmed: true),
        'integrations.catalogue.update' => fn () => auditCase(auditOps(), 'PUT', '/admin/integrations/zoom/catalogue', [
            'status' => 'beta', 'states' => ['TX'], 'roles' => ['agent'], 'beta_organisations' => [],
            'tenants_may_hide' => true, 'tenants_may_require' => false, 'show_coming_soon' => true,
        ], confirmed: true),
        'integrations.pause' => fn () => auditCase(auditOps(), 'PUT', '/admin/integrations/google-calendar/pause', ['paused' => true], confirmed: true),

        // Super admin: People, States, Tenants (screens 59–61).
        'people.consents.update' => fn () => auditCase(auditOps(), 'PUT', '/admin/people/'.User::factory()->create()->id.'/consents/marketing_email', ['granted' => false, 'note' => 'Asked by email to stop news'], confirmed: true),
        'people.roles.store' => function () {
            [$lone] = auditBrokerage();

            return auditCase(auditOps(), 'POST', '/admin/people/'.User::factory()->create()->id.'/roles', ['role' => 'agent', 'organisation_id' => $lone->id], confirmed: true);
        },
        'people.roles.destroy' => function () {
            [$lone] = auditBrokerage();
            $person = User::factory()->withRole(Role::Agent, $lone)->create();

            return auditCase(auditOps(), 'DELETE', "/admin/people/{$person->id}/roles", ['role' => 'agent', 'organisation_id' => $lone->id], confirmed: true);
        },
        'states.update' => fn () => auditCase(auditOps(), 'PATCH', '/admin/states/LA', ['status' => 'in_preparation'], confirmed: true),
        'states.prepare' => fn () => auditCase(auditOps(), 'PUT', '/admin/states/LA/details', ['regulator' => 'LREC', 'exam_vendor' => 'PSI', 'qualifying_hours' => 90, 'ce_hours' => 12], confirmed: true),
        'states.rules.draft' => fn () => auditCase(auditOps(), 'PUT', '/admin/states/TX/rules/ce.hours', ['value' => ['number' => 18], 'citation' => '22 TAC §535.92(a)', 'effective_from' => '2027-01-01'], confirmed: true),
        'states.rules.discard' => function () {
            $ops = auditOps();
            $draft = app(StateRules::class)->draft(State::query()->findOrFail('TX'), 'ce.hours', ['value' => ['number' => 18], 'citation' => 'x', 'effective_from' => '2027-01-01'], $ops);

            return auditCase($ops, 'DELETE', "/admin/states/TX/rules/drafts/{$draft->id}", confirmed: true);
        },
        'states.rules.publish' => function () {
            $ops = auditOps();
            app(StateRules::class)->draft(State::query()->findOrFail('TX'), 'ce.hours', ['value' => ['number' => 18], 'citation' => 'x', 'effective_from' => '2027-01-01'], $ops);

            return auditCase($ops, 'POST', '/admin/states/TX/rules/publish', confirmed: true);
        },
        // Super admin: content library (A5.3).
        'content.courses.store' => fn () => auditCase(auditOps(), 'POST', '/admin/content/courses', ['title' => 'Legal Update I', 'type' => 'ce', 'states' => ['TX']], confirmed: true),
        'content.courses.update' => fn () => auditCase($ops = auditOps(), 'PATCH', '/admin/content/courses/'.auditCourse($ops)->id, ['title' => 'Legal Update II'], confirmed: true),
        'content.courses.status' => fn () => auditCase($ops = auditOps(), 'PUT', '/admin/content/courses/'.auditCourse($ops)->id.'/status', ['status' => 'in_review'], confirmed: true),
        'content.courses.destroy' => fn () => auditCase($ops = auditOps(), 'DELETE', '/admin/content/courses/'.auditCourse($ops)->id, confirmed: true),
        'content.courses.restore' => function () {
            $ops = auditOps();
            $course = auditCourse($ops);
            $course->delete();

            return auditCase($ops, 'POST', "/admin/content/courses/{$course->id}/restore", confirmed: true);
        },
        'content.flags.clear' => function () {
            $ops = auditOps();
            [$course, $key] = auditFlag($ops);

            return auditCase($ops, 'POST', "/admin/content/courses/{$course->id}/flags/{$key}", confirmed: true);
        },
        'content.flags.restore' => function () {
            $ops = auditOps();
            [$course, $key] = auditFlag($ops);
            app(Courses::class)->clearFlag($course, $key, $ops);

            return auditCase($ops, 'DELETE', "/admin/content/courses/{$course->id}/flags/{$key}", confirmed: true);
        },
        'content.modules.store' => fn () => auditCase($ops = auditOps(), 'POST', '/admin/content/courses/'.auditCourse($ops)->id.'/modules', ['title' => 'Unit 6'], confirmed: true),
        'content.modules.update' => fn () => auditCase($ops = auditOps(), 'PATCH', '/admin/content/modules/'.auditCourse($ops)->modules()->create(['title' => 'Unit 6'])->id, ['title' => 'Unit 6: Agency'], confirmed: true),
        'content.modules.destroy' => fn () => auditCase($ops = auditOps(), 'DELETE', '/admin/content/modules/'.auditCourse($ops)->modules()->create(['title' => 'Unit 6'])->id, confirmed: true),
        'content.lessons.store' => fn () => auditCase($ops = auditOps(), 'POST', '/admin/content/courses/'.auditCourse($ops)->id.'/lessons', ['title' => 'Agency disclosure'], confirmed: true),
        'content.lessons.update' => fn () => auditCase($ops = auditOps(), 'PATCH', '/admin/content/lessons/'.auditLesson($ops)->id, ['body' => 'The IABS notice.'], confirmed: true),
        'content.lessons.destroy' => fn () => auditCase($ops = auditOps(), 'DELETE', '/admin/content/lessons/'.auditLesson($ops)->id, confirmed: true),
        'content.lessons.restore' => function () {
            $ops = auditOps();
            $lesson = auditLesson($ops);
            $lesson->delete();

            return auditCase($ops, 'POST', "/admin/content/lessons/{$lesson->id}/restore", confirmed: true);
        },
        'content.lessons.reindex' => fn () => auditCase($ops = auditOps(), 'POST', '/admin/content/lessons/'.auditLesson($ops)->id.'/reindex', confirmed: true),
        'content.files.store' => function () {
            Storage::fake();
            $ops = auditOps();

            return auditCase($ops, 'POST', '/admin/content/lessons/'.auditLesson($ops)->id.'/files', ['kind' => 'captions', 'name' => 'a.vtt', 'size' => 10], confirmed: true);
        },
        'content.files.complete' => function () {
            Storage::fake();
            $ops = auditOps();
            $media = auditFile($ops);

            return auditCase($ops, 'POST', "/admin/content/files/{$media->id}/complete", confirmed: true);
        },
        'content.files.destroy' => function () {
            Storage::fake();
            $ops = auditOps();

            return auditCase($ops, 'DELETE', '/admin/content/files/'.auditFile($ops)->id, confirmed: true);
        },
        // Super admin: plans and pricing (B5.1, screen 67).
        'plans.store' => fn () => auditCase(auditOps(), 'POST', '/admin/plans', ['name' => 'Agent Core', 'kind' => 'plan', 'buyer' => 'agent'], confirmed: true),
        'plans.update' => fn () => auditCase($ops = auditOps(), 'PATCH', '/admin/plans/'.auditPlan($ops)->id, ['name' => 'Agent Core Plus'], confirmed: true),
        'plans.status' => function () {
            $ops = auditOps();
            $plan = auditPlan($ops);
            app(Plans::class)->setPrice($plan, 'TX', PriceInterval::Month, 2900, null, $ops);

            return auditCase($ops, 'PUT', "/admin/plans/{$plan->id}/status", ['status' => 'live'], confirmed: true);
        },
        'plans.prices.store' => fn () => auditCase($ops = auditOps(), 'POST', '/admin/plans/'.auditPlan($ops)->id.'/prices', ['state' => 'TX', 'interval' => 'month', 'amount' => 29], confirmed: true),
        'plans.prices.destroy' => function () {
            $ops = auditOps();
            $plan = auditPlan($ops);
            $price = app(Plans::class)->setPrice($plan, 'TX', PriceInterval::Month, 2900, null, $ops);

            return auditCase($ops, 'DELETE', "/admin/plans/{$plan->id}/prices/{$price->id}", confirmed: true);
        },
        'plans.ios-buy-link' => fn () => auditCase(auditOps(), 'PUT', '/admin/plans/ios-buy-link', ['mode' => 'link'], confirmed: true),
        // Super admin: payment gateways (B5.2a, screen 66).
        'gateways.update' => fn () => auditCase(auditOps(), 'PUT', '/admin/gateways/paypal', ['states' => ['TX'], 'used_for' => ['package'], 'is_default' => true, 'tenant_accounts' => false], confirmed: true),
        'gateways.pause' => fn () => auditCase(auditOps(), 'POST', '/admin/gateways/stripe/pause', ['reason' => 'Card testing attack'], confirmed: true),
        'gateways.resume' => function () {
            $ops = auditOps();
            GatewaySetting::query()->create(['gateway' => 'stripe', 'paused' => true, 'paused_reason' => 'Outage']);

            return auditCase($ops, 'DELETE', '/admin/gateways/stripe/pause', confirmed: true);
        },
        // Sponsor pools (B5.3).
        // Points statements (B21.5): REOS marks one paid.
        'tenants.points-statements.paid' => function () {
            [$lone] = auditBrokerage();
            app(Points::class)->fundSession($lone, 4000, 'session:'.Str::uuid7());
            $statement = app(PointsStatements::class)->close($lone, CarbonImmutable::now()) ?? throw new LogicException('No statement.');

            return auditCase(auditOps(), 'POST', "/admin/tenants/{$lone->id}/points-statements/{$statement->uuid}/paid", ['note' => 'Invoice INV-1201'], $lone->id, true);
        },
        'tenants.pool.fund' => function () {
            [$lone] = auditBrokerage();

            return auditCase(auditOps(), 'POST', "/admin/tenants/{$lone->id}/pool", ['credits' => 1000, 'seats' => 5, 'note' => 'Invoice INV-1042'], $lone->id, true);
        },
        // Back office (A6.1): provider categories (68) and AI and credits (69).
        'provider-categories.store' => fn () => auditCase(auditOps(), 'POST', '/admin/provider-categories', ['name' => 'Stager', 'prices' => [['state' => 'TX', 'tier' => 'basic', 'monthly' => 19]]], confirmed: true),
        'provider-categories.update' => function () {
            $ops = auditOps();
            $id = ProviderCategory::query()->where('key', 'photographer')->value('id');

            return auditCase($ops, 'PATCH', "/admin/provider-categories/{$id}", ['areas_on_pro' => 5], confirmed: true);
        },
        'points.update' => function () {
            $rates = app(PointRates::class)->current();
            $rates['daily_cap'] = 300;

            return auditCase(auditOps(), 'PUT', '/admin/points', $rates);
        },
        'ai.update' => function () {
            $ops = auditOps();
            $settings = app(AiSettings::class)->current();
            $settings['hourly_limit'] = 50;

            return auditCase($ops, 'PUT', '/admin/ai', $settings, confirmed: true);
        },
        // Features and releases (A6.2, screen 70).
        'features.rollout' => fn () => auditCase(auditOps(), 'PUT', '/admin/features/messages/rollout', ['stage' => 'everyone', 'tenant_ids' => [], 'states' => [], 'percent' => 0, 'roles' => [], 'error_threshold' => 5]),
        'features.kill' => fn () => auditCase(auditOps(), 'POST', '/admin/features/messages/kill'),
        'features.restore' => function () {
            $ops = auditOps();
            app(Rollouts::class)->kill(app(Flags::class)->flag('messages'), $ops);

            return auditCase($ops, 'DELETE', '/admin/features/messages/kill');
        },
        'releases.store' => fn () => auditCase(auditOps(), 'POST', '/admin/releases', ['version' => '6.2.0', 'released_on' => now()->toDateString(), 'notes' => ['agent' => 'Messages are here.'], 'flags' => []]),
        'gateways.refund-policy' => fn () => auditCase(auditOps(), 'PUT', '/admin/gateways/refund-policy', ['mode' => 'full_only', 'window_days' => 7, 'max_progress_percent' => 25], confirmed: true),
        // Refunds from REOS (B5.3, screen 66).
        'gateways.refund' => function () {
            $ops = auditOps();
            $plan = auditPlan($ops);
            app(Plans::class)->setPrice($plan, 'TX', PriceInterval::Once, 2900, null, $ops);
            $buyer = User::factory()->create();
            $order = Order::query()->create([
                'uuid' => (string) Str::uuid(), 'user_id' => $buyer->id, 'product_id' => $plan->id, 'price_id' => $plan->prices()->firstOrFail()->id,
                'state_code' => 'TX', 'amount_cents' => 2900, 'discount_cents' => 0, 'tax_cents' => 0, 'total_cents' => 2900,
                'status' => 'paid', 'gateway' => 'stripe', 'environment' => 'simulator', 'gateway_payment_id' => 'sim_pi_1', 'paid_at' => now(),
            ]);

            return auditCase($ops, 'POST', "/admin/gateways/orders/{$order->uuid}/refund", ['amount' => '5', 'reason' => 'Goodwill'], confirmed: true);
        },
        'tenants.codes.store' => function () {
            [$lone] = auditBrokerage();
            $ops = auditOps();
            $plan = auditPlan($ops);
            app(Plans::class)->setPrice($plan, 'TX', PriceInterval::Month, 2900, null, $ops);
            app(Plans::class)->setStatus($plan, ProductStatus::Live, $ops);

            return auditCase($ops, 'POST', "/admin/tenants/{$lone->id}/codes", ['product_id' => $plan->id, 'state' => 'TX', 'seats' => 5], $lone->id, true);
        },
        'tenants.codes.destroy' => function () {
            [$lone] = auditBrokerage();
            $ops = auditOps();
            $code = app(SponsorCodes::class)->create($lone, auditPlan($ops), 'TX', 5, null, null, $ops);

            return auditCase($ops, 'DELETE', "/admin/tenants/{$lone->id}/codes/{$code->id}", tenant: $lone->id, confirmed: true);
        },
        'states.checklist' => fn () => auditCase(auditOps(), 'PUT', '/admin/states/LA/checklist', ['item' => 'rules', 'done' => true], confirmed: true),
        'people.licences.approve' => function () {
            [$licence] = app(Licences::class)->add(User::factory()->create(['name' => 'James Miller']), State::query()->findOrFail('TX'), '0798888', null, null);

            return auditCase(auditOps(), 'POST', "/admin/people/licences/{$licence->id}/approve", confirmed: true);
        },
        'people.licences.reject' => function () {
            [$licence] = app(Licences::class)->add(User::factory()->create(['name' => 'James Miller']), State::query()->findOrFail('TX'), '0798888', null, null);

            return auditCase(auditOps(), 'POST', "/admin/people/licences/{$licence->id}/reject", ['note' => 'Not on the TREC record.'], confirmed: true);
        },
        'people.provider-licences.approve' => function () {
            $licence = ProviderLicence::query()->create(['user_id' => User::factory()->create()->id, 'kind' => 'nmls', 'number' => '123456', 'status' => 'review']);

            return auditCase(auditOps(), 'POST', "/admin/people/provider-licences/{$licence->id}/approve", confirmed: true);
        },
        'people.provider-licences.reject' => function () {
            $licence = ProviderLicence::query()->create(['user_id' => User::factory()->create()->id, 'kind' => 'nmls', 'number' => '123456', 'status' => 'review']);

            return auditCase(auditOps(), 'POST', "/admin/people/provider-licences/{$licence->id}/reject", ['note' => 'Not on NMLS Consumer Access.'], confirmed: true);
        },
        'tenants.store' => fn () => auditCase(auditOps(), 'POST', '/admin/tenants', ['name' => 'Gulf Coast Homes', 'type' => 'brokerage', 'states' => ['TX'], 'plan' => 'brokerage', 'seats' => 40], confirmed: true),
        // The website builder (S22, A22.2).
        'website.update' => function () {
            $home = auditSitePage();

            return auditCase(auditOps(), 'PUT', "/admin/website/pages/{$home->id}", ['title' => $home->title, 'description' => $home->description, 'blocks' => $home->blocks]);
        },
        'website.publish' => function () {
            $home = auditSitePage(draft: true);

            return auditCase(auditOps(), 'POST', "/admin/website/pages/{$home->id}/publish");
        },
        'website.discard' => function () {
            $home = auditSitePage(draft: true);

            return auditCase(auditOps(), 'DELETE', "/admin/website/pages/{$home->id}/draft");
        },
        'website.reset' => fn () => auditCase(auditOps(), 'POST', '/admin/website/pages/'.auditSitePage()->id.'/reset'),
        // Requests, images and the blog (S22, A22.3).
        'website.requests.update' => function () {
            $lead = SiteLead::query()->create(['topic' => 'demo', 'name' => 'Linda Park', 'email' => 'linda@example.com', 'message' => 'A demo, please.', 'locale' => 'en', 'status' => 'new']);

            return auditCase(auditOps(), 'PATCH', "/admin/website/requests/{$lead->id}", ['status' => 'replied', 'note' => 'Emailed back.']);
        },
        'website.media.store' => function () {
            Storage::fake();

            return auditCase(auditOps(), 'POST', '/admin/website/media', ['image' => UploadedFile::fake()->image('team.png', 1200, 800), 'alt' => ['en' => 'Agents in an office']]);
        },
        'website.media.update' => fn () => auditCase(auditOps(), 'PATCH', '/admin/website/media/'.auditSiteMedia()->id, ['alt' => ['en' => 'Agents in a bright office', 'es' => 'Agentes en una oficina']]),
        'website.media.destroy' => fn () => auditCase(auditOps(), 'DELETE', '/admin/website/media/'.auditSiteMedia()->id),
        'website.media.restore' => function () {
            $media = auditSiteMedia();
            $media->delete();

            return auditCase(auditOps(), 'POST', "/admin/website/media/{$media->id}/restore");
        },
        'website.posts.store' => fn () => auditCase(auditOps(), 'POST', '/admin/website/posts', auditSitePostData()),
        'website.posts.update' => fn () => auditCase(auditOps(), 'PUT', '/admin/website/posts/'.auditSitePost()->id, auditSitePostData(['status' => 'published'])),
        'website.posts.destroy' => fn () => auditCase(auditOps(), 'DELETE', '/admin/website/posts/'.auditSitePost()->id),
        'website.posts.restore' => function () {
            $post = auditSitePost();
            $post->delete();

            return auditCase(auditOps(), 'POST', "/admin/website/posts/{$post->id}/restore");
        },
        'tenants.update' => function () {
            [$lone] = auditBrokerage();

            return auditCase(auditOps(), 'PATCH', "/admin/tenants/{$lone->id}", ['plan' => 'enterprise'], $lone->id, confirmed: true);
        },
        'tenants.status' => function () {
            [$lone] = auditBrokerage();

            return auditCase(auditOps(), 'PUT', "/admin/tenants/{$lone->id}/status", ['status' => 'suspended', 'reason' => 'Unpaid since October'], $lone->id, confirmed: true);
        },
        'tenants.support.store' => function () {
            [$lone] = auditBrokerage();

            return auditCase(auditOps(), 'POST', "/admin/tenants/{$lone->id}/support", ['reason' => 'Linda asked us to check her calendar sync'], $lone->id, confirmed: true);
        },
        'tenants.support.start' => function () {
            [$lone, $linda] = auditBrokerage();
            $ops = auditOps();
            auditGrant($lone, $ops, approve: true, linda: $linda);

            return auditCase($ops, 'POST', "/admin/tenants/{$lone->id}/support/start", tenant: $lone->id, confirmed: true);
        },

        // Super admin: privacy requests on Compliance and audit (screen 71).
        'compliance.reports.resolve' => function () {
            $report = MessageReport::query()->create(['uuid' => (string) Str::uuid7(), 'reason' => 'spam', 'messages' => [], 'status' => 'open']);

            return auditCase(auditOps(), 'PATCH', "/admin/compliance/message-reports/{$report->uuid}", confirmed: true);
        },
        'compliance.privacy.update' => function () {
            $person = User::factory()->create();
            $request = app(PrivacyRequests::class)->submit($person, PrivacyRequest::CORRECT, 'My last name is Lima, not Lim.');

            return auditCase(auditOps(), 'PATCH', "/admin/compliance/privacy/{$request->id}", ['action' => 'extend', 'note' => 'We are checking with your brokerage.'], confirmed: true);
        },

        // Tenant owners: support consent (A4.1c).
        'support-access.approve' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/support-access/'.auditGrant($lone, auditOps())->id.'/approve', tenant: $lone->id);
        },
        'support-access.decline' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/support-access/'.auditGrant($lone, auditOps())->id.'/decline', tenant: $lone->id);
        },

        // Brokerage integrations (B8.2, screen 40).
        'brokerage-integrations.allow' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'PUT', '/organisation/integrations/tools/follow-up-boss', ['allowed' => false], tenant: $lone->id);
        },
        'brokerage-integrations.key' => function () {
            [$lone, $linda] = auditBrokerage();
            IntegrationSetting::query()->firstOrCreate(['integration_id' => 'lone-wolf'], ['mode' => IntegrationMode::Simulator]);

            return auditCase($linda, 'POST', '/organisation/integrations/tools/lone-wolf/key', ['api_key' => '7f3a2c1e-58a4-4c7d-9e2f-5b1a6c8d9e0f'], tenant: $lone->id);
        },
        'brokerage-integrations.mapping' => function () {
            [$lone, $linda] = auditBrokerage();
            $connection = Connection::query()->create([
                'integration_id' => 'salesforce', 'owner_type' => Connection::OWNER_ORGANISATION, 'owner_id' => $lone->id, 'connected_by' => $linda->id,
                'mode' => IntegrationMode::Simulator, 'external_account_id' => '00Dsim', 'account_label' => 'admin@lonestar-realty.example', 'meta' => [],
            ]);

            return auditCase($linda, 'PUT', "/organisation/integrations/connections/{$connection->id}/mapping", ['contact_stage' => null, 'lead_stage' => 'Status', 'leads' => true], tenant: $lone->id);
        },
        'support-access.revoke' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/support-access/'.auditGrant($lone, auditOps(), approve: true, linda: $linda)->id.'/revoke', tenant: $lone->id);
        },
        'support-session.destroy' => function () {
            [$lone, $linda] = auditBrokerage();
            $ops = auditOps();
            auditGrant($lone, $ops, approve: true, linda: $linda);
            test()->actingAs($ops)->withSession(['auth.password_confirmed_at' => time()])->post("/admin/tenants/{$lone->id}/support/start");

            return auditCase($ops, 'DELETE', '/support-session', tenant: $lone->id);
        },

        // Tenant admins: Branding and domain (screen 57), Brokerage settings (41).
        'branding.update' => function () {
            [$texas, $karen] = auditAssociation();

            return auditCase($karen, 'PUT', '/organisation/branding', ['primary' => '#1E3A8A'], $texas->id);
        },
        'branding.logo' => function () {
            Storage::fake();
            [$texas, $karen] = auditAssociation();

            return auditCase($karen, 'POST', '/organisation/branding/logo', ['logo' => UploadedFile::fake()->image('logo.png', 200, 200)], $texas->id);
        },
        'branding.logo.destroy' => function () {
            Storage::fake();
            [$texas, $karen] = auditAssociation();
            test()->actingAs($karen)->post('/organisation/branding/logo', ['logo' => UploadedFile::fake()->image('logo.png', 200, 200)]);

            return auditCase($karen, 'DELETE', '/organisation/branding/logo', tenant: $texas->id);
        },
        'domain.store' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/domain', ['hostname' => 'learn.lonestarrealty.com'], $lone->id);
        },
        'domain.verify' => function () {
            [$lone, $linda] = auditBrokerage();
            app(TenantDomains::class)->add($lone, 'learn.lonestarrealty.com', $linda);

            return auditCase($linda, 'POST', '/organisation/domain/verify', tenant: $lone->id);
        },
        'domain.destroy' => function () {
            [$lone, $linda] = auditBrokerage();
            app(TenantDomains::class)->add($lone, 'learn.lonestarrealty.com', $linda);

            return auditCase($linda, 'DELETE', '/organisation/domain', tenant: $lone->id);
        },
        'sso.update' => function () {
            [$texas, $karen] = auditAssociation();

            return auditCase($karen, 'PUT', '/organisation/sso', ['protocol' => 'oidc', 'issuer' => 'https://test-idp.reos.invalid', 'client_id' => 'reos-test', 'client_secret' => 'reos-test-secret'], $texas->id);
        },
        'sso.test-provider' => function () {
            [$texas, $karen] = auditAssociation();

            return auditCase($karen, 'POST', '/organisation/sso/test-provider', ['protocol' => 'saml'], $texas->id);
        },
        'sso.test' => function () {
            [$texas, $karen] = auditAssociation();
            app(SingleSignOn::class)->useTestProvider($texas, SsoProtocol::Saml, $karen);

            return auditCase($karen, 'POST', '/organisation/sso/test', tenant: $texas->id);
        },
        'sso.enable' => function () {
            [$texas, $karen] = auditAssociation();
            app(SingleSignOn::class)->useTestProvider($texas, SsoProtocol::Saml, $karen);
            app(SingleSignOn::class)->recordTest($texas, true, 'ok', $karen);

            return auditCase($karen, 'POST', '/organisation/sso/enable', tenant: $texas->id);
        },
        'sso.disable' => function () {
            [$texas, $karen] = auditAssociation();
            $sso = app(SingleSignOn::class);
            $sso->useTestProvider($texas, SsoProtocol::Saml, $karen);
            $sso->recordTest($texas, true, 'ok', $karen);
            $sso->enable($texas, $karen);

            return auditCase($karen, 'POST', '/organisation/sso/disable', tenant: $texas->id);
        },
        'invites.store' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/invites', ['mode' => 'one', 'contact' => 'rosa@example.com', 'role' => 'agent', 'locale' => 'en'], $lone->id);
        },
        'invites.resend' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/invites/'.auditInvitation($lone, $linda)->id.'/resend', tenant: $lone->id);
        },
        'invites.destroy' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'DELETE', '/organisation/invites/'.auditInvitation($lone, $linda)->id, tenant: $lone->id);
        },
        // School: Sales and payouts (B5.2b, screen 53).
        'sales.connect' => function () {
            $school = Organisation::factory()->ofType(OrganisationType::School)->create();
            $paul = User::factory()->withTwoFactor()->withRole(Role::SchoolAdmin, $school)->create();

            return auditCase($paul, 'POST', '/organisation/sales/connect', tenant: $school->id);
        },
        'sales.connect-own' => function () {
            $school = Organisation::factory()->ofType(OrganisationType::School)->create();
            $paul = User::factory()->withTwoFactor()->withRole(Role::SchoolAdmin, $school)->create();
            GatewaySetting::query()->create(['gateway' => 'stripe', 'is_default' => true, 'tenant_accounts' => true]);

            return auditCase($paul, 'POST', '/organisation/sales/own-account', tenant: $school->id);
        },
        // School: course approvals (A7.1, screen 50).
        'school.approvals.store' => function () {
            [$school, $paul, $course] = auditSchoolCourse();

            return auditCase($paul, 'POST', '/school/approvals', ['course_id' => $course->id, 'state_code' => 'TX', 'delivery' => 'self_paced', 'number' => 'TREC 0451'], tenant: $school->id);
        },
        'school.approvals.update' => function () {
            [$school, $paul, $course] = auditSchoolCourse();
            $approval = $course->approvals()->create(['state_code' => 'TX', 'delivery' => 'self_paced', 'number' => 'TREC 0451', 'status' => 'approved']);

            return auditCase($paul, 'PATCH', "/school/approvals/{$approval->id}", ['expires_on' => '2029-08-31'], tenant: $school->id);
        },
        'school.approvals.status' => function () {
            [$school, $paul, $course] = auditSchoolCourse();
            $approval = $course->approvals()->create(['state_code' => 'TX', 'delivery' => 'self_paced', 'number' => 'TREC 0451', 'status' => 'approved']);

            return auditCase($paul, 'PUT', "/school/approvals/{$approval->id}/status", ['status' => 'withdrawn'], tenant: $school->id);
        },
        // Broker: advertising policy and post approvals (B12.1, screen 35).
        'organisation.advertising.update' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'PUT', '/organisation/advertising', ['approval_new_agents' => true, 'approval_all' => false, 'banned' => ['motivated seller']], tenant: $lone->id);
        },
        'organisation.advertising.approve' => function () {
            [$lone, $linda, $post] = auditPendingPost();

            return auditCase($linda, 'POST', "/organisation/advertising/posts/{$post->uuid}/approve", tenant: $lone->id);
        },
        'organisation.advertising.return' => function () {
            [$lone, $linda, $post] = auditPendingPost();

            return auditCase($linda, 'POST', "/organisation/advertising/posts/{$post->uuid}/return", ['note' => 'Add the price.'], tenant: $lone->id);
        },
        // Broker: the mentor program (A13.1a, screens 21–23).
        'organisation.mentors.update' => function () {
            [$lone, $linda] = auditBrokerage();
            $sarah = User::factory()->withRole(Role::Mentor, $lone)->create(['name' => 'Sarah Kim']);

            return auditCase($linda, 'PUT', "/organisation/mentors/{$sarah->id}", ['topics' => ['first_deals'], 'price_30_cents' => 0, 'price_60_cents' => 5000, 'points' => true, 'max_mentees' => 5, 'who' => 'everyone'], tenant: $lone->id);
        },
        'organisation.mentors.assign' => function () {
            [$lone, $linda] = auditBrokerage();
            $sarah = User::factory()->withRole(Role::Mentor, $lone)->create(['name' => 'Sarah Kim']);
            $priya = User::factory()->withRole(Role::Agent, $lone)->create(['name' => 'Priya Shah']);

            return auditCase($linda, 'POST', '/organisation/mentors/assign', ['agent' => $priya->id, 'mentor' => $sarah->id], tenant: $lone->id);
        },
        'organisation.mentors.review' => function () {
            [$lone, $linda] = auditBrokerage();
            $sarah = User::factory()->withRole(Role::Mentor, $lone)->create(['name' => 'Sarah Kim']);
            $priya = User::factory()->withRole(Role::Agent, $lone)->create(['name' => 'Priya Shah']);
            $booking = SessionBooking::query()->create(['uuid' => (string) Str::uuid(), 'student_id' => $priya->id, 'instructor_id' => $sarah->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addMinutes(30),
                'minutes' => 30, 'topic' => 'Pricing', 'status' => 'completed', 'price_cents' => 0, 'rating' => 1, 'rating_comment' => 'Late.', 'rated_at' => now()->subDay(), 'review_status' => 'pending']);

            return auditCase($linda, 'POST', "/organisation/mentors/reviews/{$booking->uuid}", ['decision' => 'keep'], tenant: $lone->id);
        },
        // Broker: public pages waiting for approval (B13.2).
        'organisation.advertising.pages.approve' => function () {
            [$lone, $linda] = auditBrokerage();
            $james = User::factory()->withRole(Role::Agent, $lone)->create(['name' => 'James Miller']);
            AgentPage::query()->create(['user_id' => $james->id, 'handle' => 'james-miller', 'published' => false, 'bio' => 'Katy homes.'])->forceFill(['approval_requested_at' => now()])->save();

            return auditCase($linda, 'POST', '/organisation/advertising/pages/james-miller/approve', [], tenant: $lone->id);
        },
        'organisation.advertising.pages.return' => function () {
            [$lone, $linda] = auditBrokerage();
            $james = User::factory()->withRole(Role::Agent, $lone)->create(['name' => 'James Miller']);
            AgentPage::query()->create(['user_id' => $james->id, 'handle' => 'james-miller', 'published' => false, 'bio' => 'Katy homes.'])->forceFill(['approval_requested_at' => now()])->save();

            return auditCase($linda, 'POST', '/organisation/advertising/pages/james-miller/return', ['note' => 'Add your license number.'], tenant: $lone->id);
        },
        // Broker: daily goals and bonus campaigns (A13.3a).
        'organisation.rewards.goals' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'PUT', '/organisation/rewards/goals/launch', ['targets' => ['conversations' => 6, 'ce_lesson' => 1, 'follow_ups' => 3, 'post' => 1]], tenant: $lone->id);
        },
        'organisation.rewards.campaigns.store' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/rewards/campaigns', ['title' => 'Double CE', 'goal' => 'ce_lesson', 'multiplier' => 2, 'starts_on' => now()->toDateString(), 'ends_on' => now()->addDays(10)->toDateString(), 'budget' => 5000], tenant: $lone->id);
        },
        'organisation.rewards.campaigns.end' => function () {
            [$lone, $linda] = auditBrokerage();
            $campaign = PointsCampaign::query()->create(['uuid' => (string) Str::uuid7(), 'organisation_id' => $lone->id, 'title' => 'Double CE', 'goal' => 'ce_lesson', 'multiplier' => 2, 'starts_on' => now()->toDateString(), 'ends_on' => now()->addDays(10)->toDateString(), 'budget' => 5000]);

            return auditCase($linda, 'POST', "/organisation/rewards/campaigns/{$campaign->uuid}/end", [], tenant: $lone->id);
        },
        // Broker: opt-in brokerage challenges (A13.2).
        'organisation.challenges.store' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/challenges', ['title' => 'Posts this week', 'metric' => 'posts', 'starts_on' => now()->toDateString(), 'ends_on' => now()->addDays(6)->toDateString()], tenant: $lone->id);
        },
        // Broker: removing a challenge, and Undo (S23.16).
        'organisation.challenges.destroy' => function () {
            [$lone, $linda] = auditBrokerage();
            $challenge = auditChallenge($lone, $linda);

            return auditCase($linda, 'DELETE', "/organisation/challenges/{$challenge->uuid}", tenant: $lone->id);
        },
        'organisation.challenges.restore' => function () {
            [$lone, $linda] = auditBrokerage();
            $challenge = auditChallenge($lone, $linda);
            $challenge->forceFill(['removed_at' => now()])->save();

            return auditCase($linda, 'POST', "/organisation/challenges/{$challenge->uuid}/restore", tenant: $lone->id);
        },
        // Broker: the manual's versions, restore and delete (S23.16).
        'organisation.virtual-broker.manual.restore' => function () {
            [$lone, $linda] = auditBrokerage();
            [$old] = auditManualVersions($lone, $linda);

            return auditCase($linda, 'POST', "/organisation/virtual-broker/manual/{$old->uuid}/restore", tenant: $lone->id);
        },
        'organisation.virtual-broker.manual.destroy' => function () {
            [$lone, $linda] = auditBrokerage();
            [$old] = auditManualVersions($lone, $linda);

            return auditCase($linda, 'DELETE', "/organisation/virtual-broker/manual/{$old->uuid}", tenant: $lone->id);
        },
        // Broker: the virtual broker (A12.1, screen 34).
        'organisation.virtual-broker.manual' => function () {
            [$lone, $linda] = auditBrokerage();
            Storage::fake(config()->string('reos.content.disk'));

            return auditCase($linda, 'POST', '/organisation/virtual-broker/manual', ['file' => UploadedFile::fake()->createWithContent('manual.txt', "# Advertising\nEvery ad shows the brokerage name.")], tenant: $lone->id);
        },
        'organisation.virtual-broker.settings' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'PUT', '/organisation/virtual-broker/settings', ['answerer_id' => $linda->id, 'reply_hours' => 2], tenant: $lone->id);
        },
        'organisation.virtual-broker.reply' => function () {
            [$lone, $linda, $question] = auditBrokerQuestion();

            return auditCase($linda, 'POST', "/organisation/virtual-broker/questions/{$question->uuid}/reply", ['answer' => 'Ask the office first.', 'add_to_knowledge' => true], tenant: $lone->id);
        },
        'organisation.virtual-broker.faq.destroy' => function () {
            [$lone, $linda, , $faq] = auditBrokerQuestion(true);

            return auditCase($linda, 'DELETE', "/organisation/virtual-broker/faq/{$faq->id}", tenant: $lone->id);
        },
        'organisation.virtual-broker.faq.restore' => function () {
            [$lone, $linda, , $faq] = auditBrokerQuestion(true);
            $faq->delete();

            return auditCase($linda, 'POST', "/organisation/virtual-broker/faq/{$faq->id}/restore", tenant: $lone->id);
        },
        // School: CE reporting to TREC (A11.3, screen 51).
        'school.ce-reports.store' => function () {
            [$school, $paul] = auditCeReport();

            return auditCase($paul, 'POST', '/school/ce-reports', ['from_on' => '2026-01-01', 'to_on' => now()->toDateString(), 'method' => 'file'], tenant: $school->id);
        },
        'school.ce-reports.reference' => function () {
            [$school, $paul, $report] = auditCeReport(true);

            return auditCase($paul, 'PUT', "/school/ce-reports/{$report->uuid}/reference", ['reference' => 'CE-2026-1'], tenant: $school->id);
        },
        'school.ce-reports.line' => function () {
            [$school, $paul, $report, $completion] = auditCeReport(true);

            return auditCase($paul, 'PUT', "/school/ce-reports/{$report->uuid}/lines/{$completion->id}", ['rejected' => true, 'reason' => 'License number not found'], tenant: $school->id);
        },
        // School admin (A18.2): TREC's status, fixing rejections, settings.
        'school.ce-reports.check' => function () {
            [$school, $paul, $report] = auditCeReport(true);
            $report?->forceFill(['method' => 'reos', 'status' => 'submitted', 'reference' => 'SIM-AUDIT01'])->save();

            return auditCase($paul, 'PUT', "/school/ce-reports/{$report?->uuid}/check", tenant: $school->id);
        },
        'school.ce-reports.fix' => function () {
            [$school, $paul, , $completion] = auditCeReport();

            return auditCase($paul, 'PUT', "/school/ce-reports/completions/{$completion->id}/licence", ['licence_number' => '0798766'], tenant: $school->id);
        },
        'school.ce-reports.ask' => function () {
            [$school, $paul, , $completion] = auditCeReport();

            return auditCase($paul, 'POST', "/school/ce-reports/completions/{$completion->id}/ask", tenant: $school->id);
        },
        'school.settings.update' => function () {
            [$school, $paul] = auditSchoolCourse();

            return auditCase($paul, 'PUT', '/school/settings', ['trec_provider_number' => '0518', 'ce_authority' => true, 'instructor_share' => 80], tenant: $school->id);
        },
        // A share per instructor (C21.7).
        'school.settings.instructors.share' => function () {
            [$school, $paul] = auditSchoolCourse();
            $rachel = User::factory()->withRole(Role::Instructor, $school)->create(['name' => 'Dr. Rachel Hughes']);

            return auditCase($paul, 'PUT', "/school/settings/instructors/{$rachel->id}/share", ['percent' => 85], tenant: $school->id);
        },
        // Teaching (A18.3): a nudge to the students who missed a topic.
        'teaching.nudge' => function () {
            $school = Organisation::factory()->ofType(OrganisationType::School)->create();
            $rachel = User::factory()->withRole(Role::Instructor, $school)->create();
            $course = Course::query()->create(['organisation_id' => $school->id, 'title' => 'Principles II', 'slug' => 'principles-audit', 'type' => 'qualifying', 'states' => ['TX']]);
            $course->instructors()->attach($rachel->id);
            $dana = User::factory()->withRole(Role::Candidate, $school)->create();
            CourseProgress::query()->create(['user_id' => $dana->id, 'course_id' => $course->id, 'percent' => 10, 'lessons_total' => 4]);
            $math = QuizQuestion::query()->create(['state_code' => 'TX', 'topic' => 'math', 'content' => ['en' => ['question' => 'Q', 'options' => ['a', 'b'], 'explanation' => '']], 'correct_option' => 0, 'source' => 'TREC']);
            QuizAttempt::query()->create(['user_id' => $dana->id, 'kind' => 'practice', 'state_code' => 'TX', 'answers' => [['question_id' => $math->id, 'choice' => 1, 'correct' => false]], 'correct' => 0, 'total' => 1, 'completed_at' => now()]);

            return auditCase($rachel, 'POST', '/teaching/nudges', ['topic' => 'math'], tenant: $school->id);
        },
        // Beta fix list (B19.4): a report triaged as a blocker.
        'beta.triage' => function () {
            $james = User::factory()->withRole(Role::Agent)->create();
            $report = ProblemReport::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $james->id, 'kind' => 'broken', 'body' => 'Send does nothing', 'context' => ['surface' => 'web'], 'status' => 'new', 'ease_of_use' => false]);

            return auditCase(auditOps(), 'PATCH', "/admin/beta/{$report->uuid}", ['severity' => 'blocker', 'status' => 'triaged']);
        },
        // Moderation (B18.1a): a reported agent rating, kept.
        'moderation.decide' => function () {
            $rater = User::factory()->withRole(Role::Agent)->create();
            $ratee = User::factory()->withRole(Role::Agent)->create();
            $deal = Deal::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $rater->id, 'source' => 'reos', 'property' => '1 Elm St', 'side' => 'sell', 'stage' => 'closed', 'closed_at' => now()->subDay(), 'parties' => [], 'documents' => []]);
            $feedback = AgentFeedback::query()->create(['uuid' => (string) Str::uuid7(), 'deal_id' => $deal->id, 'rater_id' => $rater->id, 'ratee_id' => $ratee->id,
                'communication' => 2, 'responsiveness' => 2, 'professionalism' => 2, 'reported_at' => now(), 'report_reason' => 'Unfair']);

            return auditCase(auditOps(), 'PATCH', "/admin/moderation/agent_feedback/{$feedback->uuid}", ['decision' => 'keep']);
        },
        // Certification (B18.3): a simulator run and a partner review.
        'integrations.certification.run' => fn () => auditCase(auditOps(), 'POST', '/admin/integrations/follow-up-boss/certification', ['level' => 'simulator'], confirmed: true),
        'integrations.review.update' => fn () => auditCase(auditOps(), 'PUT', '/admin/integrations/follow-up-boss/review', ['status' => 'submitted', 'submitted_on' => '2026-11-25'], confirmed: true),
        // Platform health: retry a failed job (S23.13, B314).
        'platform-health.retry' => function () {
            $uuid = (string) Str::uuid();
            DB::table('failed_jobs')->insert(['uuid' => $uuid, 'connection' => 'sync', 'queue' => 'default', 'payload' => json_encode(['displayName' => 'App\\Jobs\\ReviewContract', 'job' => 'x', 'data' => []]), 'exception' => 'RuntimeException: worker gone', 'failed_at' => now()]);

            return auditCase(auditOps(), 'POST', "/admin/health/failed-jobs/{$uuid}/retry", confirmed: true);
        },
        // School: class study groups (A9.3c).
        'school.groups.store' => function () {
            [$school, $paul] = auditSchoolCourse();

            return auditCase($paul, 'POST', '/school/groups', ['name' => 'January evening class'], tenant: $school->id);
        },
        'school.groups.invite' => function () {
            [$school, $paul, $course] = auditSchoolCourse();
            $group = app(StudyGroups::class)->createForSchool($school, $paul, 'January cohort');
            $sofia = User::factory()->withRole(Role::Candidate, $school)->create();
            CourseProgress::query()->create(['user_id' => $sofia->id, 'course_id' => $course->id, 'counted_seconds' => 0, 'lessons_done' => 0, 'lessons_total' => 2, 'percent' => 0]);

            return auditCase($paul, 'POST', "/school/groups/{$group->id}/invite", ['user_ids' => [$sofia->id]], tenant: $school->id);
        },
        // School: instructors (A7.1b, screen 52).
        'school.instructors.courses' => function () {
            [$school, $paul, $course] = auditSchoolCourse();
            $rachel = User::factory()->withRole(Role::Instructor, $school)->create();

            return auditCase($paul, 'PUT', "/school/instructors/{$rachel->id}/courses", ['courses' => [$course->id]], tenant: $school->id);
        },
        'school.instructors.twins' => function () {
            [$school, $paul] = auditSchoolCourse();
            $rachel = User::factory()->withRole(Role::Instructor, $school)->create();
            app(Tenancy::class)->run($school->id, fn () => app(AvatarConsents::class)->give($rachel, $school, UploadedFile::fake()->create('sample.mp4', 4_000, 'video/mp4'), ConsentMethod::Web));

            return auditCase($paul, 'PUT', "/school/instructors/{$rachel->id}/twins", ['heygen' => 'twin_01'], tenant: $school->id);
        },
        // Recruiting: broker offers to candidates who opted in (A10.3b).
        'recruiting.offer' => function () {
            [$lone, $linda] = auditBrokerage();
            $lone->forceFill(['states' => ['TX']])->save();
            $ana = User::factory()->withRole(Role::Candidate, Organisation::platform())->create();
            LicenceJourney::query()->create(['user_id' => $ana->id, 'state_code' => 'TX', 'steps' => [], 'kit' => [], 'attempts' => [], 'weak_topics' => [], 'reminded' => [], 'offers_opt_in' => true, 'offers_city' => 'Katy']);

            return auditCase($linda, 'PUT', "/recruiting/candidates/{$ana->id}/offer", ['office_city' => 'Katy', 'split_percent' => 70, 'monthly_fee_cents' => 0, 'mentoring' => true], tenant: $lone->id);
        },
        'recruiting.withdraw' => function () {
            [$lone, $linda] = auditBrokerage();
            $ana = User::factory()->withRole(Role::Candidate, Organisation::platform())->create();
            $offer = BrokerOffer::query()->create(['uuid' => (string) Str::uuid(), 'brokerage_id' => $lone->id, 'candidate_id' => $ana->id, 'office_city' => 'Katy', 'split_percent' => 70, 'monthly_fee_cents' => 0, 'mentoring' => true, 'status' => 'open']);

            return auditCase($linda, 'POST', "/recruiting/offers/{$offer->uuid}/withdraw", tenant: $lone->id);
        },
        // Association members (A18.1a): sync, CSV import, CE nudges.
        'association.members.sync' => function () {
            [$tr, $karen] = auditAssociation();
            IntegrationSetting::query()->updateOrCreate(['integration_id' => 'texas-realtors-membership'], ['mode' => IntegrationMode::Simulator]);

            return auditCase($karen, 'POST', '/association/members/sync', tenant: $tr->id);
        },
        'association.members.import' => function () {
            [$tr, $karen] = auditAssociation();

            return auditCase($karen, 'POST', '/association/members/import', ['file' => UploadedFile::fake()->createWithContent('m.csv', "nrds_id,first_name,last_name\n123456789,Rosa,Lima\n")], tenant: $tr->id);
        },
        'association.member-ce.nudge' => function () {
            [$tr, $karen] = auditAssociation();

            return auditCase($karen, 'POST', '/association/member-ce/nudge', tenant: $tr->id);
        },
        // Association events with CE and programs (A18.1b).
        'association.events.store' => function () {
            [$tr, $karen] = auditAssociation();

            return auditCase($karen, 'POST', '/association/events', ['title' => 'Legal Update I', 'format' => 'online', 'join_url' => 'https://meet.example.com/lu1', 'starts_at' => now()->addDays(3)->toIso8601String(), 'minutes' => 240], tenant: $tr->id);
        },
        'association.events.destroy' => function () {
            [$tr, $karen] = auditAssociation();
            $event = app(AssociationActivities::class)->schedule($tr, $karen, ['title' => 'Forecast', 'about' => null, 'format' => 'online', 'starts_at' => CarbonImmutable::now()->addDays(3), 'minutes' => 60, 'place' => null, 'join_url' => 'https://meet.example.com/f', 'capacity' => null, 'ce_course_number' => null, 'ce_hours' => null, 'ce_course_code' => null]);

            return auditCase($karen, 'DELETE', "/association/events/{$event->uuid}", tenant: $tr->id);
        },
        'association.events.attendance' => function () {
            [$tr, $karen] = auditAssociation();
            $event = app(AssociationActivities::class)->schedule($tr, $karen, ['title' => 'Forecast', 'about' => null, 'format' => 'online', 'starts_at' => CarbonImmutable::now()->addMinutes(5), 'minutes' => 60, 'place' => null, 'join_url' => 'https://meet.example.com/f', 'capacity' => null, 'ce_course_number' => null, 'ce_hours' => null, 'ce_course_code' => null]);
            test()->travel(10)->minutes();

            return auditCase($karen, 'PUT', "/association/events/{$event->uuid}/attendance", ['user_ids' => []], tenant: $tr->id);
        },
        'association.programs.store' => function () {
            [$tr, $karen] = auditAssociation();

            return auditCase($karen, 'POST', '/association/programs', ['title' => 'New Agent Success Program', 'audience' => 'new_agents'], tenant: $tr->id);
        },
        'association.programs.status' => function () {
            [$tr, $karen] = auditAssociation();
            $program = app(AssociationActivities::class)->createProgram($tr, $karen, ['title' => 'Leadership Academy', 'about' => null, 'audience' => 'brokers', 'starts_on' => null, 'ends_on' => null, 'capacity' => null]);

            return auditCase($karen, 'PUT', "/association/programs/{$program->uuid}/status", ['status' => 'closed'], tenant: $tr->id);
        },
        'association.programs.completion' => function () {
            [$tr, $karen] = auditAssociation();
            $program = app(AssociationActivities::class)->createProgram($tr, $karen, ['title' => 'Leadership Academy', 'about' => null, 'audience' => 'brokers', 'starts_on' => null, 'ends_on' => null, 'capacity' => null]);
            $ava = User::factory()->withRole(Role::Agent)->create();
            app(Tenancy::class)->asPlatform(fn () => AssociationProgramEnrolment::query()->create(['organisation_id' => $tr->id, 'association_program_id' => $program->id, 'user_id' => $ava->id, 'status' => 'enrolled']));

            return auditCase($karen, 'PUT', "/association/programs/{$program->uuid}/completion", ['user_id' => $ava->id, 'completed' => true], tenant: $tr->id);
        },
        // QuickBooks Online (B17.3): connect, map the accounts, export, disconnect.
        'accounting.connect' => function () {
            [$lone, $linda] = auditBrokerage();
            IntegrationSetting::query()->updateOrCreate(['integration_id' => 'quickbooks-online'], ['mode' => IntegrationMode::Simulator]);

            return auditCase($linda, 'POST', '/organisation/accounting/connect', tenant: $lone->id);
        },
        'accounting.accounts' => function () {
            [$lone, $linda] = auditBrokerage();
            auditQuickBooks($lone, $linda, mapped: false);

            return auditCase($linda, 'PUT', '/organisation/accounting/accounts', ['accounts' => array_combine(QuickBooksExports::ROLES, ['35', '81', '33', '34', '60', '36'])], tenant: $lone->id);
        },
        'accounting.export' => function () {
            [$lone, $linda] = auditBrokerage();
            auditQuickBooks($lone, $linda, mapped: true);

            return auditCase($linda, 'POST', '/organisation/accounting/export', tenant: $lone->id);
        },
        'accounting.disconnect' => function () {
            [$lone, $linda] = auditBrokerage();
            auditQuickBooks($lone, $linda, mapped: true);

            return auditCase($linda, 'DELETE', '/organisation/accounting', tenant: $lone->id);
        },
        // Recruiting (A17.2): a sponsored AI cap, and inviting an agent open to a move.
        'recruiting.cap' => function () {
            [$lone, $linda] = auditBrokerage();
            $ana = User::factory()->withRole(Role::Candidate, Organisation::platform())->create();
            $s = CandidateSponsorship::query()->create(['uuid' => (string) Str::uuid7(), 'brokerage_id' => $lone->id, 'candidate_id' => $ana->id, 'cap' => 100]);

            return auditCase($linda, 'PUT', "/recruiting/sponsorships/{$s->uuid}", ['cap' => 50], tenant: $lone->id);
        },
        'recruiting.invite' => function () {
            [$lone, $linda] = auditBrokerage();
            $lone->forceFill(['states' => ['TX']])->save();
            $other = Organisation::factory()->ofType(OrganisationType::Brokerage)->create();
            $omar = User::factory()->withRole(Role::Agent, $other)->create(['name' => 'Omar Haddad']);
            Licence::query()->create(['user_id' => $omar->id, 'state_code' => 'TX', 'type' => LicenceType::SalesAgent, 'number' => '0701234', 'status' => LicenceStatus::Active, 'licensed_on' => '2019-03-01', 'expires_on' => '2027-12-31', 'holder_name' => 'Omar Haddad', 'verified_by' => 'simulator', 'verified_at' => now()]);
            app(Consents::class)->grant($omar, ConsentPurpose::Recruiting, ConsentMethod::Web);

            return auditCase($linda, 'POST', "/recruiting/agents/{$omar->id}/invite", ['message' => 'Hi'], tenant: $lone->id);
        },
        // School: 1-on-1 session price limits (A10.2d).
        'school.instructors.session-limits' => function () {
            [$school, $paul] = auditSchoolCourse();

            return auditCase($paul, 'PUT', '/school/instructors/session-limits', ['max_30_cents' => 4000, 'max_60_cents' => null], tenant: $school->id);
        },
        'school.instructors.revoke' => function () {
            [$school, $paul] = auditSchoolCourse();
            $rachel = User::factory()->withRole(Role::Instructor, $school)->create();

            return auditCase($paul, 'DELETE', "/school/instructors/{$rachel->id}", tenant: $school->id);
        },
        'school.instructors.restore' => function () {
            [$school, $paul] = auditSchoolCourse();
            $rachel = User::factory()->create();

            return auditCase($paul, 'POST', "/school/instructors/{$rachel->id}/restore", tenant: $school->id);
        },
        // The course builder (A7.2, screen 43): an instructor who teaches the course.
        'builder.store' => function () {
            [$school, , , $rachel] = auditBuilder();

            return auditCase($rachel, 'POST', '/course-builder', ['title' => 'Legal Update I', 'type' => 'ce', 'delivery' => 'self_paced'], tenant: $school->id);
        },
        'builder.status' => function () {
            [$school, $paul, $course] = auditBuilder();
            $course->approvals()->create(['state_code' => 'TX', 'delivery' => 'self_paced', 'number' => 'TREC 0451', 'status' => 'approved']);

            return auditCase($paul, 'PUT', "/course-builder/{$course->id}/status", ['status' => 'live'], tenant: $school->id);
        },
        'builder.settings' => function () {
            [$school, , $course, $rachel] = auditBuilder();

            return auditCase($rachel, 'PUT', "/course-builder/{$course->id}/settings", ['language' => 'both', 'lesson_minutes' => 10, 'presenter' => 'stock'], tenant: $school->id);
        },
        'builder.seat-time' => function () {
            [$school, , $course, $rachel] = auditBuilder();

            return auditCase($rachel, 'POST', "/course-builder/{$course->id}/seat-time", ['hours' => 32, 'reason' => 'New contract forms.'], tenant: $school->id);
        },
        'builder.modules.store' => function () {
            [, , $course, $rachel] = auditBuilder();

            return auditCase($rachel, 'POST', "/course-builder/{$course->id}/modules", ['title' => 'Agency']);
        },
        'builder.modules.update' => function () {
            [, , , $rachel, $module] = auditBuilder();

            return auditCase($rachel, 'PATCH', "/course-builder/modules/{$module->id}", ['title' => 'Agency in Texas']);
        },
        'builder.modules.destroy' => function () {
            [, , , $rachel, $module] = auditBuilder();

            return auditCase($rachel, 'DELETE', "/course-builder/modules/{$module->id}");
        },
        'builder.sources.store' => function () {
            Storage::fake(config()->string('reos.content.disk'));
            [$school, , , $rachel, $module] = auditBuilder();

            return auditCase($rachel, 'POST', "/course-builder/modules/{$module->id}/sources", ['role' => 'script', 'name' => 'script.pdf', 'size' => 2048], tenant: $school->id);
        },
        'builder.sources.complete' => function () {
            [$school, , , $rachel, $module] = auditBuilder();
            Storage::fake(config()->string('reos.content.disk'));
            $source = $module->sources()->create(['role' => 'captions', 'kind' => 'captions', 'path' => "tenants/{$school->id}/courses/x.vtt", 'original_name' => 'x.vtt', 'mime' => 'text/vtt', 'size' => 8, 'status' => 'awaiting_upload']);
            LessonFiles::disk()->put($source->path, 'WEBVTT\n');

            return auditCase($rachel, 'POST', "/course-builder/sources/{$source->id}/complete", tenant: $school->id);
        },
        'builder.sources.destroy' => function () {
            Storage::fake(config()->string('reos.content.disk'));
            [$school, , , $rachel, $module] = auditBuilder();
            $source = $module->sources()->create(['role' => 'script', 'kind' => 'document', 'path' => "tenants/{$school->id}/courses/x.pdf", 'original_name' => 'x.pdf', 'mime' => 'application/pdf', 'size' => 8, 'status' => 'ready']);

            return auditCase($rachel, 'DELETE', "/course-builder/sources/{$source->id}", tenant: $school->id);
        },
        'builder.lessons.store' => function () {
            [, , , $rachel, $module] = auditBuilder();

            return auditCase($rachel, 'POST', "/course-builder/modules/{$module->id}/lessons", ['title' => 'Who you represent']);
        },
        'builder.lessons.update' => function () {
            [, , , $rachel, , $lesson] = auditBuilder();

            return auditCase($rachel, 'PATCH', "/course-builder/lessons/{$lesson->id}", ['title' => 'Who you represent in Texas']);
        },
        'builder.lessons.move' => function () {
            [$school, , $course, $rachel, $module, $lesson] = auditBuilder();
            Lesson::query()->create(['course_id' => $course->id, 'course_module_id' => $module->id, 'title' => 'Second', 'position' => 2, 'review_status' => 'draft']);

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/move", ['direction' => 'down'], tenant: $school->id);
        },
        // AI lessons (A7.3): generate a module, generate a lesson again.
        'builder.modules.generate' => function () {
            [$school, , , $rachel, $module] = auditAiModule();

            return auditCase($rachel, 'POST', "/course-builder/modules/{$module->id}/generate", tenant: $school->id);
        },
        'builder.lessons.regenerate' => function () {
            [$school, , $course, $rachel, $module] = auditAiModule();
            app(LessonPipeline::class)->generate($course, $module, 15, $rachel);
            app(LessonPipeline::class)->checkRenders();

            return auditCase($rachel, 'POST', '/course-builder/lessons/'.$module->lessons()->whereHas('versions')->sole()->id.'/regenerate', tenant: $school->id);
        },
        // AI lesson review (screen 44) and question bank (screen 45), A8.1.
        'builder.review.line' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/review/lines/0", ['action' => 'approve'], tenant: $school->id);
        },
        'builder.review.suggest' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson('Every student is guaranteed to pass with this course.');

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/review/lines/0/suggest", tenant: $school->id);
        },
        'builder.review.comment' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/review/lines/0/comments", ['body' => 'Cite the rule.'], tenant: $school->id);
        },
        'builder.review.item' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();
            $item = ReviewItem::query()->where('lesson_id', $lesson->id)->where('kind', 'flashcard')->firstOrFail();

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/review/items/{$item->id}", ['decision' => 'approve'], tenant: $school->id);
        },
        'builder.review.render' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();
            app(LessonReviews::class)->rerecord(LessonVersion::query()->where('lesson_id', $lesson->id)->firstOrFail(), 0, $rachel);

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/review/render", tenant: $school->id);
        },
        'builder.review.publish' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();
            $version = LessonVersion::query()->where('lesson_id', $lesson->id)->firstOrFail();
            $reviews = app(LessonReviews::class);
            foreach (array_keys($version->lines ?? []) as $n) {
                $reviews->approveLine($version->refresh(), $n, $rachel);
            }
            ReviewItem::query()->where('lesson_id', $lesson->id)->whereIn('kind', ['checkin', 'flashcard'])->update(['status' => 'approved']);

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/review/publish", tenant: $school->id);
        },
        'builder.review.send-back' => function () {
            [$school, $paul, , , $lesson] = auditReviewLesson();

            return auditCase($paul, 'POST', "/course-builder/lessons/{$lesson->id}/review/send-back", ['note' => 'Please rework it.'], tenant: $school->id);
        },
        // Course studio (screen 43, S23.23).
        'builder.studio.videos' => function () {
            [$school, , $course, $rachel, $lesson] = auditReviewLesson();

            return auditCase($rachel, 'POST', "/course-builder/{$course->id}/videos", ['lessons' => [$lesson->id]], tenant: $school->id);
        },
        'builder.studio.remake' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/video", tenant: $school->id);
        },
        'builder.studio.approve-all' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/review/approve-all", tenant: $school->id);
        },
        'builder.studio.approve-questions' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/questions/approve-all", tenant: $school->id);
        },
        'builder.studio.outcomes' => function () {
            [$school, , $course, $rachel] = auditBuilder();

            return auditCase($rachel, 'PUT', "/course-builder/{$course->id}/outcomes", ['outcomes' => ['Explain who you represent in Texas.']], tenant: $school->id);
        },
        'builder.studio.reorder' => function () {
            [$school, , $course, $rachel, $module, $lesson] = auditBuilder();
            Lesson::query()->create(['course_id' => $course->id, 'course_module_id' => $module->id, 'title' => 'The IABS', 'position' => 2, 'body' => 'Give the IABS.', 'review_status' => 'draft']);

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/reorder", ['index' => 1], tenant: $school->id);
        },
        'builder.questions.update' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();
            $item = ReviewItem::query()->where('lesson_id', $lesson->id)->where('kind', 'question')->firstOrFail();
            $language = ['prompt' => 'When is the form given?', 'options' => ['At first contact', 'At closing'], 'explanation' => 'First contact.'];

            return auditCase($rachel, 'PUT', "/question-bank/{$item->id}", ['en' => $language, 'es' => $language, 'correct' => 0, 'topic' => 'agency', 'difficulty' => 'easy', 'portion' => 'state'], tenant: $school->id);
        },
        'builder.questions.decide' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();
            $item = ReviewItem::query()->where('lesson_id', $lesson->id)->where('kind', 'question')->firstOrFail();

            return auditCase($rachel, 'POST', "/question-bank/{$item->id}/decision", ['decision' => 'reject', 'reason' => 'Not in the lesson.'], tenant: $school->id);
        },
        'builder.starter.decide' => function () {
            [$school, $paul] = auditSchoolCourse();
            $id = QuizQuestion::query()->where('key', 'like', 'starter-tx:%')->orderBy('id')->value('id');

            return auditCase($paul, 'POST', '/question-bank/starter', ['ids' => [$id], 'decision' => 'retire'], tenant: $school->id);
        },
        'builder.starter.update' => function () {
            [$school, $paul] = auditSchoolCourse();
            $question = QuizQuestion::query()->where('key', 'like', 'starter-tx:%')->orderBy('id')->firstOrFail();
            $language = fn (string $l): array => ['prompt' => $question->in($l)['question'], 'options' => $question->in($l)['options'], 'explanation' => $question->in($l)['explanation']];

            return auditCase($paul, 'PUT', "/question-bank/starter/{$question->id}", ['en' => $language('en'), 'es' => $language('es'), 'correct' => $question->correct_option, 'topic' => $question->topic->value, 'difficulty' => 'hard', 'portion' => $question->portion], tenant: $school->id);
        },
        'builder.questions.resolve' => function () {
            [$school, , , $rachel, $lesson] = auditReviewLesson();
            $item = ReviewItem::query()->where('lesson_id', $lesson->id)->where('kind', 'question')->firstOrFail();
            $question = app(QuestionBank::class)->approve($item, $rachel);
            $dispute = app(QuestionBank::class)->dispute($question, User::factory()->withRole(Role::Candidate)->create(), 'unclear', null);

            return auditCase($rachel, 'POST', "/question-bank/disputes/{$dispute->id}", ['outcome' => 'keep', 'resolution' => 'It matches the rule.'], tenant: $school->id);
        },
        'builder.lessons.approve' => function () {
            [$school, , , $rachel, , $lesson] = auditBuilder();

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/approve", tenant: $school->id);
        },
        'builder.lessons.destroy' => function () {
            [, , , $rachel, , $lesson] = auditBuilder();

            return auditCase($rachel, 'DELETE', "/course-builder/lessons/{$lesson->id}");
        },
        'builder.lessons.restore' => function () {
            [, , , $rachel, , $lesson] = auditBuilder();
            $lesson->delete();

            return auditCase($rachel, 'POST', "/course-builder/lessons/{$lesson->id}/restore");
        },
        'plans.splits' => function () {
            $ops = auditOps();
            $plan = auditPlan($ops);
            $school = Organisation::factory()->ofType(OrganisationType::School)->create();
            $plan->forceFill(['seller_organisation_id' => $school->id])->save();
            $rachel = User::factory()->withRole(Role::Instructor, $school)->create();

            return auditCase($ops, 'PUT', "/admin/plans/{$plan->id}/splits", ['splits' => [['email' => $rachel->email, 'role' => 'instructor', 'percent' => 15]]], confirmed: true);
        },
        'seats.request' => function () {
            [$lone, $linda] = auditBrokerage();
            auditOps();

            return auditCase($linda, 'POST', '/organisation/seats/request', tenant: $lone->id);
        },
        'roster.contacts' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/roster/contacts', ['lines' => '0722222, maria@example.com'], $lone->id);
        },
        'roster.invite' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/roster/invite', tenant: $lone->id);
        },
        'staff.update' => function () {
            [$lone, $linda] = auditBrokerage();
            $office = User::factory()->withRole(Role::Broker, $lone)->withTwoFactor()->create(['name' => 'Ana Office']);

            return auditCase($linda, 'PUT', "/organisation/staff/{$office->id}", ['duties' => ['approve_posts']], $lone->id);
        },
        // Broker: CE compliance and sponsorship (A16.2).
        'ce-compliance.remind' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/ce/remind', [], $lone->id);
        },
        'ce-compliance.assign' => function () {
            [$lone, $linda] = auditBrokerage();
            $james = User::factory()->withRole(Role::Agent, $lone)->create(['name' => 'James Miller']);
            $course = Course::query()->create(['title' => 'Legal Update I', 'slug' => 'legal-update-1', 'type' => 'ce', 'states' => ['TX'], 'status' => 'live']);

            return auditCase($linda, 'POST', '/organisation/ce/assign', ['course_id' => $course->id, 'agents' => [$james->id]], $lone->id);
        },
        'sponsorships.release' => function () {
            [$lone, $linda] = auditBrokerage();
            $james = User::factory()->withRole(Role::Agent, $lone)->create(['name' => 'James Miller']);

            return auditCase($linda, 'POST', '/organisation/sponsorships/release', ['agent_id' => $james->id, 'effective_on' => now()->addDays(5)->toDateString()], $lone->id);
        },
        // Broker: when agents are flagged (A16.1).
        'oversight.settings' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'PUT', '/organisation/oversight/settings', ['quiet_days' => 10, 'no_deal_days' => 60, 'new_days' => 90], $lone->id);
        },
        // Broker: one approvals queue (A15.3).
        'approvals.act' => function () {
            [$lone, $linda] = auditBrokerage();
            $james = User::factory()->withRole(Role::Agent, $lone)->create(['name' => 'James Miller']);
            AgentPage::query()->create(['user_id' => $james->id, 'handle' => 'james-miller', 'published' => false, 'bio' => 'Katy homes.'])->forceFill(['approval_requested_at' => now()])->save();

            return auditCase($linda, 'POST', '/organisation/approvals/page/james-miller', ['action' => 'approve'], $lone->id);
        },
        'approvals.settings' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'PUT', '/organisation/approvals/settings', ['fallback_hours' => 6], $lone->id);
        },
        'policies.rules.store' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'POST', '/organisation/policies/rules', ['topic' => 'Listings', 'text' => 'Send every new listing to the office first.'], $lone->id);
        },
        'policies.rules.update' => function () {
            [$lone, $linda] = auditBrokerage();
            $rule = app(BrokerageRules::class)->add($lone, $linda, 'Listings', 'Send every new listing to the office first.');

            return auditCase($linda, 'PUT', "/organisation/policies/rules/{$rule['id']}", ['topic' => 'Listings', 'text' => 'Send every new listing to the office within a day.'], $lone->id);
        },
        'policies.rules.destroy' => function () {
            [$lone, $linda] = auditBrokerage();
            $rule = app(BrokerageRules::class)->add($lone, $linda, 'Listings', 'Send every new listing to the office first.');

            return auditCase($linda, 'DELETE', "/organisation/policies/rules/{$rule['id']}", tenant: $lone->id);
        },
        'policies.rules.restore' => function () {
            [$lone, $linda] = auditBrokerage();
            $rule = app(BrokerageRules::class)->add($lone, $linda, 'Listings', 'Send every new listing to the office first.');
            app(BrokerageRules::class)->remove($lone, $linda, $rule['id']);

            return auditCase($linda, 'POST', "/organisation/policies/rules/{$rule['id']}/restore", tenant: $lone->id);
        },
        'seats.update' => function () {
            [$lone, $linda] = auditBrokerage();

            return auditCase($linda, 'PUT', '/organisation/seats', ['payer' => 'split', 'credits_pooled' => true], $lone->id);
        },
    ];
}

/**
 * Admin POSTs that only preview and change nothing: they carry a file, so
 * they can't be GETs (B20.2b). Each is shown to write no audit below.
 */
const ADMIN_PREVIEW_ROUTES = ['association.members.import.preview'];

/** Admin routes that change something: admin areas, tenant settings and consent screens. */
function adminMutatingRoutes(): array
{
    return collect(Route::getRoutes()->getRoutes())
        ->reject(static fn (LaravelRoute $route): bool => in_array($route->getName(), ADMIN_PREVIEW_ROUTES, true))
        ->filter(static function (LaravelRoute $route): bool {
            $middleware = implode(' ', $route->gatherMiddleware());

            return array_diff($route->methods(), ['GET', 'HEAD']) !== []
                && (str_contains($middleware, EnsureAdminTwoStep::class) || str_contains($middleware, 'can:') || str_starts_with($route->uri(), 'admin/')
                    || str_starts_with($route->uri(), 'support-access/') || $route->uri() === 'support-session');
        })
        ->map(static fn (LaravelRoute $route): string => (string) $route->getName())
        ->sort()->values()->all();
}

beforeEach(fn () => Notification::fake());

it('changes nothing on an admin preview', function () {
    [$tr, $karen] = auditAssociation();
    $before = (int) AuditEvent::query()->max('id');

    $this->actingAs($karen)->post('/association/members/import/preview', ['file' => UploadedFile::fake()->createWithContent('m.csv', "nrds_id,first_name,last_name\n123456789,Rosa,Lima\n")], ['Accept' => 'application/json'])
        ->assertOk()->assertJsonPath('data.added', 1);

    expect((int) AuditEvent::query()->max('id'))->toBe($before)
        ->and(ADMIN_PREVIEW_ROUTES)->each->toBeIn(collect(Route::getRoutes()->getRoutes())->map->getName()->all());
});

it('knows every admin route that changes something', function () {
    expect(adminMutatingRoutes())->toEqualCanonicalizing(array_keys(adminActions()));
});

it('audits the admin action', function (string $name) {
    $case = adminActions()[$name]($this);
    $before = (int) AuditEvent::query()->max('id');

    $request = $this->actingAs($case['actor'])->withServerVariables(['REMOTE_ADDR' => '203.0.113.7']);

    if ($case['confirmed']) {
        $request = $request->withSession(['auth.password_confirmed_at' => time()]);
    }

    $response = $request->call($case['method'], $case['uri'], $case['data']);

    expect($response->status())->toBeLessThan(400, "{$name} answered {$response->status()}");
    $rows = AuditEvent::query()->where('id', '>', $before)->get();
    expect($rows)->not->toBeEmpty("{$name} wrote no audit row");

    $row = $rows->firstWhere('actor_id', $case['actor']->id);
    expect($row)->not->toBeNull("{$name}: no audit row names the person who did it")
        ->and($row?->ip_address)->toBe('203.0.113.7');

    if ($case['tenant'] !== null) {
        expect($rows->pluck('organisation_id')->all())->toContain($case['tenant']);
    }

    // Changes to a value carry what it was and what it became.
    if (in_array($name, CHANGES, true)) {
        $props = $row?->properties ?? [];
        expect((array_key_exists('before', $props) && array_key_exists('after', $props)) || (array_key_exists('from', $props) && array_key_exists('to', $props)))
            ->toBeTrue("{$name}: no before and after values");
    }
})->with(array_keys(adminActions()));

/** Routes that change a value (rather than add, remove or start something). */
const CHANGES = [
    'organisation.advertising.update', 'organisation.mentors.update', 'organisation.mentors.review', 'organisation.rewards.goals', 'organisation.rewards.campaigns.end', 'points.update',
    'organisation.virtual-broker.settings',
    'integrations.mode.update', 'integrations.catalogue.update', 'integrations.pause', 'states.update', 'states.prepare', 'states.rules.publish',
    'tenants.update', 'tenants.status', 'branding.update', 'sso.update', 'sso.test-provider', 'invites.destroy',
    'compliance.privacy.update', 'content.courses.update', 'content.courses.status', 'content.modules.update', 'plans.update', 'plans.status', 'plans.prices.store', 'plans.prices.destroy', 'plans.ios-buy-link', 'tenants.codes.destroy',
    'gateways.update', 'gateways.pause', 'gateways.resume', 'plans.splits', 'tenants.pool.fund', 'tenants.points-statements.paid', 'school.settings.instructors.share', 'gateways.refund-policy', 'provider-categories.update', 'ai.update',
    'features.rollout', 'features.kill', 'features.restore', 'releases.store', 'people.consents.update', 'compliance.reports.resolve',
];

/** A challenge at Lone Star (S23.16). */
function auditChallenge(Organisation $lone, User $linda): BrokerageChallenge
{
    return BrokerageChallenge::query()->create(['uuid' => (string) Str::uuid7(), 'organisation_id' => $lone->id, 'title' => 'Posts this week', 'metric' => 'posts',
        'starts_on' => now()->toDateString(), 'ends_on' => now()->addDays(6)->toDateString(), 'created_by' => $linda->id]);
}

/**
 * Two versions of Lone Star's manual: the first replaced, the second in use (S23.16).
 *
 * @return array{0: PolicyManual, 1: PolicyManual}
 */
function auditManualVersions(Organisation $lone, User $linda): array
{
    Storage::fake(config()->string('reos.content.disk'));
    $knowledge = app(PolicyKnowledge::class);
    $old = $knowledge->upload($lone, UploadedFile::fake()->createWithContent('manual.txt', "# Advertising\nEvery ad shows the brokerage name."), $linda);
    $new = $knowledge->upload($lone, UploadedFile::fake()->createWithContent('manual-2.txt', "# Advertising\nEvery ad shows the brokerage name and phone."), $linda);

    return [$old->fresh() ?? $old, $new];
}
