<?php

declare(strict_types=1);

use App\Associations\AssociationMembers;
use App\Brokerage\Oversight;
use App\Licences\Journey\BrokerOffers;
use App\Mentoring\MentorWorkspace;
use App\Models\AssociationEvent;
use App\Models\CeCompletion;
use App\Models\CeReportLine;
use App\Models\CommunityMember;
use App\Models\Deal;
use App\Models\InstructorQuestion;
use App\Models\OpenHouseVisit;
use App\Models\Organisation;
use App\Models\PodMember;
use App\Models\ProviderProfile;
use App\Models\ProviderReview;
use App\Models\Referral;
use App\Models\SessionOffer;
use App\Models\User;
use App\Practice\Readiness;
use App\Tenancy\Tenancy;
use Database\Seeders\Demo\Journeys\DemoCast;
use Database\Seeders\Demo\Personas;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

/*
 * Demo data for every role's journey (S23.1): each persona finds real,
 * linked data on their screens, and the people around them can't sign in.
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
    $this->actingAs(persona('linda.park'))->getJson('/api/v1/organisation/approvals')->assertOk()
        ->assertJsonPath('data.counts.posts', 2)->assertJsonPath('data.counts.pages', 1)->assertJsonPath('data.counts.questions', 2);
    expect(app(Oversight::class)->board(persona('linda.park'))['counts']['deals_at_risk'])->toBeGreaterThanOrEqual(2)
        ->and(count(app(BrokerOffers::class)->candidates($lone)))->toBe(3);

    // Agent: deals in every stage, an open house with visitors, referrals both ways, a pod.
    expect($platform(fn () => Deal::query()->where('user_id', $james->id)->pluck('stage')->countBy()->all()))->toMatchArray(['active' => 2, 'under_contract' => 2, 'closed' => 4])
        ->and($platform(fn () => OpenHouseVisit::query()->count()))->toBe(5)
        ->and($platform(fn () => Referral::query()->count()))->toBe(2)
        ->and(PodMember::query()->where('user_id', $james->id)->exists())->toBeTrue();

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
});

it('keeps the people around the personas from signing in', function () {
    $this->seed(DemoSeeder::class);
    $marcus = DemoCast::user('Marcus Bell');

    expect($marcus)->not->toBeNull()
        ->and(Hash::check(config()->string('reos.demo_password'), (string) $marcus?->password))->toBeFalse();
    $this->post(route('login.store'), ['email' => DemoCast::email('Marcus Bell'), 'password' => config()->string('reos.demo_password')]);
    $this->assertGuest();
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
