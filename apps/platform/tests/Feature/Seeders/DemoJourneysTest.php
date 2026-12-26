<?php

declare(strict_types=1);

use App\Associations\AssociationMembers;
use App\Billing\Ledger\Points;
use App\Brokerage\CeCompliance;
use App\Brokerage\Oversight;
use App\Connections\ConnectionStatus;
use App\Content\CourseStatus;
use App\Features\FlagWatch;
use App\Licences\Ce\CeWallet;
use App\Licences\Journey\BrokerOffers;
use App\Mentoring\MentorWorkspace;
use App\Mls\AgentPages;
use App\Models\AssociationEvent;
use App\Models\CeCompletion;
use App\Models\CeReportLine;
use App\Models\CommunityMember;
use App\Models\Connection;
use App\Models\Course;
use App\Models\Deal;
use App\Models\FeatureFlag;
use App\Models\InstructorQuestion;
use App\Models\KbPassage;
use App\Models\Lesson;
use App\Models\LessonVersion;
use App\Models\MlsListing;
use App\Models\OpenHouseVisit;
use App\Models\Order;
use App\Models\Organisation;
use App\Models\PodMember;
use App\Models\Product;
use App\Models\ProviderProfile;
use App\Models\ProviderReview;
use App\Models\QuizQuestion;
use App\Models\Referral;
use App\Models\SessionOffer;
use App\Models\TestAttempt;
use App\Models\User;
use App\Models\VideoSession;
use App\Notifications\MentorAssigned;
use App\Practice\Readiness;
use App\Practice\StudyPlans;
use App\ProviderNetwork\ProviderConnections;
use App\Schools\SchoolSettings;
use App\Studio\Celebrations\CandidateStudio;
use App\Teaching\InstructorInsights;
use App\Tenancy\Tenancy;
use App\VirtualBroker\VirtualBroker;
use Database\Seeders\Demo\Journeys\DemoCast;
use Database\Seeders\Demo\Personas;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/*
 * Demo data for every role's journey (S23.1): each persona finds real,
 * linked data on their screens, and the people around them sign in with the same demo password (S23.6).
 */

beforeEach(function () {
    Storage::fake('content');
    Storage::fake(config()->string('reos.content.disk'));
});

function persona(string $local): User
{
    return User::query()->where('email', Personas::email($local))->sole();
}

it('fills every role\'s journey with linked demo data', function () {
    $this->seed(DemoSeeder::class);
    $platform = fn (callable $work): mixed => app(Tenancy::class)->asPlatform($work);
    $association = Organisation::query()->where('name', 'Texas REALTORS®')->sole();
    $lone = Organisation::query()->where('name', 'Lone Star Realty')->sole();
    $james = persona('james.miller');

    // Association: members synced and linked, every CE state, a CE event that put hours in wallets.
    $ce = app(AssociationMembers::class)->ce($association)['counts'];
    expect($ce['done'] + $ce['on_track'])->toBeGreaterThan(0)
        ->and($ce['behind'])->toBeGreaterThan(0)
        ->and($ce['overdue'])->toBeGreaterThan(0)
        ->and($ce['not_linked'])->toBeGreaterThan(0)
        ->and($platform(fn () => AssociationEvent::query()->where('organisation_id', $association->id)->count()))->toBe(3)
        ->and(CeCompletion::query()->where('user_id', $james->id)->where('source', 'association_event')->exists())->toBeTrue();

    // Broker: approvals waiting, deals at risk, candidates asking for offers.
    // Admin endpoints need two-step outside the preview (S23.17); the demo leans on Preview::on().
    persona('linda.park')->forceFill(['two_factor_confirmed_at' => now()])->save();
    $this->actingAs(persona('linda.park'))->getJson('/api/v1/organisation/approvals')->assertOk()
        ->assertJsonPath('data.counts.posts', 2)->assertJsonPath('data.counts.pages', 1)->assertJsonPath('data.counts.questions', 2);
    expect(app(Oversight::class)->board(persona('linda.park'))['counts']['deals_at_risk'])->toBeGreaterThanOrEqual(2)
        ->and(count(app(BrokerOffers::class)->candidates($lone)))->toBe(3);

    // Agent: deals in every stage, an open house with visitors, referrals both ways, a pod.
    expect($platform(fn () => Deal::query()->where('user_id', $james->id)->pluck('stage')->countBy()->all()))->toMatchArray(['active' => 2, 'under_contract' => 2, 'closed' => 4])
        ->and($platform(fn () => OpenHouseVisit::query()->count()))->toBe(5)
        ->and($platform(fn () => Referral::query()->count()))->toBe(2)
        ->and(PodMember::query()->where('user_id', $james->id)->exists())->toBeTrue();
    // His four-day streak earned its points (S23.13, Usha 23), and his farm areas have MLS figures (Usha 14).
    expect(app(Points::class)->balance($james))->toBeGreaterThan(0)
        ->and(MlsListing::query()->where('city', 'Fulshear')->exists())->toBeTrue();

    // Candidate: three weeks of study, so readiness and the streak are real.
    $sofia = persona('sofia.reyes');
    expect(app(Readiness::class)->map($sofia)['percent'])->toBeGreaterThan(50)
        ->and(app(Readiness::class)->streak($sofia))->toBeGreaterThanOrEqual(8);

    // Instructor and school: questions waiting, a CE report with a rejected line.
    expect(InstructorQuestion::query()->where('status', 'waiting')->count())->toBe(3)
        ->and(CeReportLine::query()->pluck('status')->countBy()->all())->toMatchArray(['reported' => 2, 'rejected' => 1]);

    // Mentor: two mentees and a wrap-up to send.
    $workspace = app(MentorWorkspace::class)->today(persona('dana.brooks'));
    expect($workspace['mentees'])->toBe(2)->and($workspace['wrap_ups'])->toHaveCount(1);

    // Provider: Ana is live, reviewed, and leads a community.
    $ana = persona('ana.ruiz');
    expect(ProviderProfile::query()->where('user_id', $ana->id)->value('status'))->toBe(ProviderProfile::LIVE)
        ->and(ProviderReview::query()->count())->toBe(2)
        ->and(CommunityMember::query()->count())->toBe(4);

    // Providers and association admins have a Today too (S23.13, B297, B306).
    $this->actingAs($ana)->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('providerToday.connections', fn (int $n): bool => $n > 0)->where('associationToday', null));
    $this->actingAs(persona('karen.webb'))->withSession(['auth.password_confirmed_at' => time()])->get('/dashboard')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('associationToday.active', fn (int $n): bool => $n > 0)->where('providerToday', null));
});

it('lets QA sign in as the people around the personas with the demo password (S23.6)', function () {
    $this->seed(DemoSeeder::class);
    $marcus = DemoCast::user('Marcus Bell');

    expect($marcus)->not->toBeNull()
        ->and(Hash::check(config()->string('reos.demo_password'), (string) $marcus?->password))->toBeTrue();
});

it('matches what QA expects on first sign-in (S23.4)', function () {
    $this->seed(DemoSeeder::class);
    $user = static fn (string $persona): User => User::query()->where('email', Personas::email($persona))->firstOrFail();

    // B008: Sofia lands on her dashboard, not the three quick questions.
    expect($user('sofia.reyes')->onboarded_at)->not->toBeNull();

    // B018, B036: Rachel and Dana have weekly hours to book; Dana's mentoring is included.
    $rachel = SessionOffer::query()->where('user_id', $user('rachel.hughes')->id)->firstOrFail();
    $dana = SessionOffer::query()->where('user_id', $user('dana.brooks')->id)->firstOrFail();
    expect($rachel->hours)->toHaveKeys(['mon', 'fri'])->and($rachel->price_30_cents)->toBe(3500)
        ->and($dana->hours)->toHaveKey('wed')->and($dana->price_30_cents)->toBe(0)->and($dana->price_60_cents)->toBe(0);

    // B028: deal commissions are dollars, not "3".
    expect(Deal::query()->where('property', '2418 Willow Bend Dr')->value('commission'))->toEqual(12750);
});

it('matches the 14 December QA round in the demo data (S23.4b)', function () {
    $this->seed(DemoSeeder::class);
    $user = static fn (string $persona): User => User::query()->where('email', Personas::email($persona))->firstOrFail();
    $james = $user('james.miller');

    // B038: James's contacts come from Follow Up Boss, and it shows connected.
    expect(Connection::query()->where('owner_id', $james->id)->where('integration_id', 'follow-up-boss')->value('status'))->toBe(ConnectionStatus::Active);

    // B030: his MLS listings carry his deals' prices.
    expect(MlsListing::query()->where('listing_key', 'HAR-L1')->value('list_price'))->toBe(425000)
        ->and(MlsListing::query()->where('listing_key', 'HAR-L2')->value('list_price'))->toBe(389000);

    // B054: a live CE course the brokerage can assign; B078: the school's TREC details.
    $school = DemoCast::org('Texas Realty School');
    expect(Course::query()->where('slug', 'contracts-for-new-agents')->value('status'))->toBe(CourseStatus::Live)
        ->and(SchoolSettings::of($school)['trec_provider_number'])->toBe('0187')
        ->and(SchoolSettings::of($school)['ce_authority'])->toBeTrue();

    // B032: the virtual broker answers from the manual.
    $answer = app(VirtualBroker::class)->ask($james, 'Can I post a listing before the seller signs?', null);
    expect($answer->sources)->not->toBe([])->and($answer->answer)->toContain('listing agreement');
});

it('fixes the 15 December QA round in the demo (S23.5)', function () {
    $this->seed(DemoSeeder::class);
    $sofia = User::query()->where('email', Personas::email('sofia.reyes'))->firstOrFail();

    // B024: Sofia learns in English, so the Spanish course isn't in her plan.
    $planned = array_column(app(StudyPlans::class)->queue($sofia), 'lesson');
    expect(Lesson::query()->whereIn('id', $planned)->where('language', 'es')->exists())->toBeFalse();

    // B011: a wrong agency answer points to an agency lesson.
    $this->actingAs($sofia)->post('/practice/tests', ['kind' => 'topic', 'topic' => 'agency']);
    $attempt = TestAttempt::query()->where('user_id', $sofia->id)->latest('id')->firstOrFail();
    // Only questions a lesson teaches get one (S23.8, B146): at least one in the quiz does.
    $lessons = [];
    foreach ($attempt->question_ids as $id) {
        $question = QuizQuestion::query()->findOrFail($id);
        $lessons[] = $this->putJson("/practice/attempts/{$attempt->id}/answers/{$question->id}", ['choice' => ($question->correct_option + 1) % 4])->json('data.feedback.lesson');
    }
    expect(array_filter($lessons))->not->toBeEmpty();

    $linda = User::query()->where('email', Personas::email('linda.park'))->firstOrFail();
    $james = User::query()->where('email', Personas::email('james.miller'))->firstOrFail();

    // B054: the school's live CE course can be assigned; pre-license courses aren't offered.
    $ce = app(CeCompliance::class);
    $courses = collect($ce->table($linda)['courses']);
    expect($courses->pluck('type')->unique()->values()->all())->not->toContain('qualifying');
    $contracts = Course::query()->where('slug', 'contracts-for-new-agents')->value('id');
    expect($ce->assign($linda, $contracts, [$james->id], null)['assigned'])->toBe(1);

    // B063: the broker sees "young families" flagged on Dev's waiting page.
    $page = collect(app(AgentPages::class)->pending(DemoCast::org('Lone Star Realty')))->firstWhere('agent', 'Dev Patel');
    expect(array_column($page['issues'], 'phrase'))->toContain('young families');

    // B093: Dana's booked session with James is in her workspace.
    $dana = User::query()->where('email', Personas::email('dana.brooks'))->firstOrFail();
    $today = app(MentorWorkspace::class)->today($dana);
    expect(array_column($today['upcoming'], 'topic'))->toContain('Listing presentation practice')
        ->and(array_column($today['wrap_ups'], 'agent'))->toContain('Omar Haddad');

    // B084: Contracts for new agents counts 4 hours; Legal Update I is in James's wallet once.
    expect((float) CeCompletion::query()->where('user_id', $james->id)->where('course_code', 'contracts')->value('hours'))->toBe(4.0)
        ->and(CeCompletion::query()->where('user_id', $james->id)->where('course_code', 'legal_update_1')->count())->toBe(1);

    // B091: the demo lesson's author is the school's administrator, never a student.
    $version = LessonVersion::query()->latest('id')->first();
    expect($version?->created_by)->not->toBe($sofia->id);

    // B005: Sofia's simulation score is a moment she can post.
    expect(array_column(app(CandidateStudio::class)->moments($sofia), 'milestone'))->toContain('practice_score');

    // B096: Ana's plan is her category's Pro plan; B047: nobody bought the same package twice.
    $ana = User::query()->where('email', Personas::email('ana.ruiz'))->firstOrFail();
    expect(ProviderProfile::query()->where('user_id', $ana->id)->value('tier'))->toBe('pro')
        ->and(Product::query()->where('key', 'provider-pro')->exists())->toBeFalse()
        ->and(Order::query()->where('user_id', $sofia->id)->count())->toBe(Order::query()->where('user_id', $sofia->id)->distinct()->count('product_id'));
});

it('fixes the 16 December QA round in the demo (S23.6)', function () {
    $this->seed(DemoSeeder::class);
    $password = config()->string('reos.demo_password');

    // B094: the people around the personas (Omar) sign in with the demo password too.
    $omar = User::query()->where('email', DemoCast::email('Omar Haddad'))->firstOrFail();
    expect(Hash::check($password, $omar->password))->toBeTrue();

    // B100: lesson 6.3 has its own video and captions.
    $appointed = Lesson::query()->where('title', '6.3 Intermediary and appointed agents')->firstOrFail();
    expect($appointed->media()->pluck('original_name')->all())->toContain('appointed-agents.mp4')->toContain('appointed-agents.vtt');

    // B110: the live Contracts course has lessons, and "option period" is in one.
    $contracts = Course::query()->where('slug', 'contracts-for-new-agents')->firstOrFail();
    expect(Lesson::query()->where('course_id', $contracts->id)->count())->toBe(3)
        ->and(KbPassage::query()->where('course_id', $contracts->id)->where('content', 'like', '%option period%')->exists())->toBeTrue();

    // B105: James's association Legal Update I reads as recorded by the association.
    $james = User::query()->where('email', Personas::email('james.miller'))->firstOrFail();
    $lu1 = CeCompletion::query()->where('user_id', $james->id)->where('course_code', 'legal_update_1')->firstOrFail();
    expect(CeWallet::status($lu1))->toBe('association_reported');

    // B071: Insights link each topic to a lesson that teaches it, never the agency lesson for contracts or math.
    $rachel = User::query()->where('email', Personas::email('rachel.hughes'))->firstOrFail();
    foreach (app(InstructorInsights::class)->insights($rachel)['topics'] as $topic) {
        if ($topic['topic'] !== 'agency' && $topic['lesson'] !== null) {
            expect($topic['lesson']['title'])->not->toContain('Agency disclosure');
        }
    }
});

it('fixes the 22 December QA round in the demo (S23.15)', function () {
    $this->seed(DemoSeeder::class);
    $dana = persona('dana.brooks');

    // B364: Dana's done 1-on-1s are ended sessions, so they show under Past.
    $ended = VideoSession::query()->where('host_id', $dana->id)->where('status', VideoSession::ENDED)->count();
    expect($ended)->toBeGreaterThanOrEqual(2);

    // B363: James and Omar already have sessions with Dana, so no "suggest a first session".
    foreach (DatabaseNotification::query()->where('notifiable_id', $dana->id)->where('type', MentorAssigned::class)->get() as $note) {
        expect((string) json_encode($note->data))->not->toContain('Suggest a first session');
    }

    // B362: an agent who never signed in reads "Not active yet", not "Quiet".
    foreach (app(MentorWorkspace::class)->mentees($dana) as $mentee) {
        expect($mentee['signal'] === 'not_active')->toBe($mentee['last_active'] === null);
    }

    // B369: every connection of Ana's has a chat to open.
    $ana = persona('ana.ruiz');
    $chats = app(ProviderConnections::class)->forProvider($ana);
    foreach ($chats as $connection) {
        expect($connection['conversation'])->not->toBeNull();
    }

    // B371: Linda sees her own CE above her agents'.
    expect(app(CeCompliance::class)->table(persona('linda.park'))['me'])->not->toBeNull();

    // B377: each feature has its own traffic.
    $uses = static fn (string $key): int => FlagWatch::sinceRollout(FeatureFlag::query()->where('key', $key)->sole())['uses'];
    expect($uses('virtual_broker'))->not->toBe($uses('spanish_ui'))
        ->and($uses('notification_centre'))->toBeGreaterThan(0);
});
