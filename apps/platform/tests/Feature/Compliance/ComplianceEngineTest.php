<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Compliance\ComplianceEngine;
use App\Compliance\TexasAdRules;
use App\Compliance\Wording;
use App\Enums\LicenceStatus;
use App\Enums\LicenceType;
use App\Enums\OrganisationType;
use App\Models\Connection;
use App\Models\Licence;
use App\Models\Organisation;
use App\Models\User;
use App\Studio\StudioRenderer;
use App\Studio\Video\VideoFrames;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-27 15:00:00');
    Storage::fake('content');
    $this->james = User::factory()->withRole(Role::Agent)->create(['name' => 'James Miller']);
    Licence::query()->create([
        'user_id' => $this->james->id, 'state_code' => 'TX', 'type' => LicenceType::SalesAgent, 'number' => '0798765', 'status' => LicenceStatus::Active,
        'holder_name' => 'James Miller', 'sponsor_name' => 'Linda Park Realty', 'verified_by' => 'trec-licence', 'verified_at' => now(),
    ]);
});

function checkPost(object $test, User $agent, string $body): array
{
    return $test->actingAs($agent)->postJson('/api/v1/social/posts/check', ['body' => $body, 'media' => [], 'link' => null, 'targets' => [], 'when' => 'draft'])->assertOk()->json('data');
}

describe('the compliance engine (B13.1)', function () {
    it('blocks a post without the broker\'s name (the done-when)', function () {
        $nobroker = User::factory()->create(['name' => 'Sam Lee']);
        connectOnWeb($this, $nobroker, tool: 'meta')->assertRedirect();
        $page = ['connection' => Connection::query()->where('integration_id', 'meta')->sole()->id, 'channel' => 'facebook', 'id' => 'sim-page-1'];

        $check = checkPost($this, $nobroker, 'Open house Saturday at 88 Oak Ridge Dr.');
        $broker = collect($check['checks'])->firstWhere('code', 'broker');
        expect($check['ok'])->toBeFalse()->and($broker)->toMatchArray(['ok' => false, 'citation' => '22 TAC §535.155(c)']);
        $this->postJson('/api/v1/social/posts', ['body' => 'Open house Saturday at 88 Oak Ridge Dr.', 'media' => [], 'targets' => [$page], 'when' => 'now'])->assertUnprocessable();

        // With a brokerage, the attribution carries its name and the check passes.
        $check = checkPost($this, $this->james, 'Open house Saturday at 88 Oak Ridge Dr.');
        expect($check['attribution'])->toContain((string) app(ComplianceEngine::class)->brokerName($this->james))->and(collect($check['checks'])->firstWhere('code', 'broker')['ok'])->toBeTrue();
    });

    it('checks team names, titles and claims with their citations', function () {
        $team = collect(checkPost($this, $this->james, 'The Miller Realty Team has a new listing in Katy!')['checks'])->firstWhere('code', 'team_name');
        expect($team)->toMatchArray(['ok' => false, 'detail' => 'The Miller Realty Team', 'citation' => '22 TAC §535.154']);
        // A team name with the broker's name (on the attribution) and no brokerage words is fine.
        expect(collect(checkPost($this, $this->james, 'The Miller Team has a new listing in Katy!')['checks'])->firstWhere('code', 'team_name'))->toBeNull();

        $checks = collect(checkPost($this, $this->james, "As your broker, I'm offering a guaranteed sale.")['checks'])->keyBy('code');
        expect($checks['title']['ok'])->toBeFalse()->and($checks['claims'])->toMatchArray(['ok' => false, 'citation' => '22 TAC §535.155(d)']);
    });

    it('never flags place and room names, and asks for a second look at unclear wording', function () {
        $text = 'Big family room, two blocks from Indian Wells Park on Christian Street.';
        expect(Wording::find($text))->toBe([]);
        expect(collect(checkPost($this, $this->james, $text)['checks'])->firstWhere('code', 'fair_housing')['ok'])->toBeTrue();

        $fixed = $this->postJson('/api/v1/social/posts/fix', ['body' => 'Perfect for families: a big family room near Indian Wells.'])->assertOk()->json('data.body');
        expect($fixed)->toBe('A big family room near Indian Wells.');

        // "Walking distance" depends on how it's used. Without Claude configured, it's a warning, not a block.
        $check = checkPost($this, $this->james, 'Walking distance to the park and the farmers market.');
        expect(collect($check['checks'])->firstWhere('code', 'fair_housing')['ok'])->toBeTrue()->and($check['review'])->toBe(['walking distance']);
        // "Walking distance to church" is a known problem.
        expect(collect(checkPost($this, $this->james, 'Walking distance to church.')['checks'])->firstWhere('code', 'fair_housing')['ok'])->toBeFalse();
    });

    it('checks emails and texts to contacts, and fixes them automatically', function () {
        $issues = $this->actingAs($this->james)->postJson('/api/v1/compliance/check', ['channel' => 'text', 'text' => 'Hi Ana! Guaranteed to sell fast. Great for kids, no section 8.'])->assertOk()->json('data');
        expect($issues['ok'])->toBeFalse()
            ->and(array_column($issues['issues'], 'code'))->toEqualCanonicalizing(['claims', 'fair_housing', 'fair_housing'])
            // A one-to-one message isn't an ad, so the broker's name isn't required.
            ->and(array_column($issues['issues'], 'code'))->not->toContain('broker');

        $fixed = $this->postJson('/api/v1/compliance/fix', ['channel' => 'text', 'text' => 'Hi Ana! Great for kids, with a big family room.'])->assertOk()->json('data');
        expect($fixed)->toMatchArray(['text' => 'Hi Ana! With a big family room.', 'ok' => true]);
        $this->postJson('/api/v1/compliance/check', ['channel' => 'fax', 'text' => 'x'])->assertUnprocessable();
    });

    it('takes out a whole "guaranteed best price" claim, and flags "young families" (S23.4, B033; S23.8, B200)', function () {
        $text = '#KatyRealEstate Guaranteed best price in Katy!';
        $families = 'Perfect for young families! Three bedrooms.';
        expect(Wording::fix($text, Wording::find($text)))->toBe('#KatyRealEstate Great value in Katy!')
            ->and(array_column(Wording::find($families), 'phrase'))->toContain('perfect for young families')
            ->and(Wording::fix($families, Wording::find($families)))->toBe('Three bedrooms.')
            // The fix isn't said twice when the text already has it (S23.12, B272).
            ->and(Wording::fix($twice = 'Roomy layout, perfect for families. to impress!', Wording::find($twice)))->toBe('Roomy layout. To impress!')
            ->and(Wording::unclear('First-time buyers and young families.'))->toBe([]);
    });

    it('keeps the public page compliant before it is published', function () {
        $this->actingAs($this->james)->putJson('/api/v1/listings/page', ['published' => true, 'bio' => 'Katy homes, perfect for families.'])->assertUnprocessable()->assertJsonValidationErrors('bio');
        $this->putJson('/api/v1/listings/page', ['published' => true, 'bio' => 'Katy homes, twelve years.'])->assertOk()->assertJsonPath('data.published', true);
        $this->get('/agent/james-miller')->assertOk()->assertSee((string) app(ComplianceEngine::class)->brokerName($this->james));

        // An agent on a team with no brokerage and no sponsoring broker can't publish.
        $nobroker = User::factory()->withRole(Role::Agent, Organisation::factory()->create(['type' => OrganisationType::Team, 'name' => 'Bayou Home Group']))->create(['name' => 'Sam Lee']);
        $this->actingAs($nobroker)->putJson('/api/v1/listings/page', ['published' => true, 'bio' => null])->assertUnprocessable();
    });

    it('never cuts the broker\'s name off a design or a video', function () {
        $long = 'Christopher Alexander Montgomery-Hernandez · Lone Star Realty of Greater Houston';
        expect(StudioRenderer::attributionLines($long)[1])->toBe('Lone Star Realty of Greater Houston')
            // On a video the broker's name may take two lines; it's never shortened.
            ->and(implode(' ', array_slice(VideoFrames::attributionLines($long), 1)))->toBe('Lone Star Realty of Greater Houston');
        expect(VideoFrames::attributionLines('James Miller · Linda Park Realty'))->toBe(['James Miller · Linda Park Realty']);

        $engine = app(ComplianceEngine::class);
        $cut = $engine->check($this->james, ['channel' => 'video', 'text' => 'Just listed', 'attribution' => 'James Miller · Linda Park Realty', 'layout' => ['rendered' => 'James Miller · Linda Park…', 'broker_size' => 40, 'largest_contact' => 40]]);
        expect(array_column($cut['issues'], 'code'))->toContain('broker_size');
        $small = $engine->check($this->james, ['channel' => 'video', 'text' => 'Just listed', 'attribution' => 'James Miller · Linda Park Realty', 'layout' => ['rendered' => 'James Miller · Linda Park Realty', 'broker_size' => 18, 'largest_contact' => 40]]);
        expect(array_column($small['issues'], 'code'))->toContain('broker_size')
            ->and(TexasAdRules::rule('broker_size')->citation)->toBe('22 TAC §535.155(a)(2)');
    });
});

describe('Spanish advertising (A21.3)', function () {
    it('holds a Spanish post with a steering phrase, with the fix in Spanish (the done-when)', function () {
        $check = checkPost($this, $this->james, 'Casa perfecta para familias en un vecindario seguro de Katy.');
        $fair = collect($check['checks'])->firstWhere('code', 'fair_housing');
        expect($check['ok'])->toBeFalse()->and($fair)->toMatchArray(['ok' => false, 'citation' => '42 U.S.C. §3604(c)']);

        $fixed = $this->postJson('/api/v1/social/posts/fix', ['body' => 'Casa perfecta para familias en un vecindario seguro de Katy.'])->assertOk()->json('data.body');
        expect($fixed)->toBe('Casa en un vecindario tranquilo de Katy.');
    });

    it('catches claims, Spanish team names that sound like a brokerage, and a sales agent as "su bróker"', function () {
        $claims = collect(checkPost($this, $this->james, '¡Venta garantizada, el precio más bajo de Katy!')['checks'])->firstWhere('code', 'claims');
        expect($claims['ok'])->toBeFalse();

        $team = collect(checkPost($this, $this->james, 'El Grupo Inmobiliario Miller tiene una casa nueva en Katy.')['checks'])->firstWhere('code', 'team_name');
        expect($team)->toMatchArray(['ok' => false, 'detail' => 'Grupo Inmobiliario Miller']);
        // "Equipo Miller" with the broker's name on the attribution and no brokerage words is fine.
        expect(collect(checkPost($this, $this->james, 'El Equipo Miller tiene una casa nueva en Katy.')['checks'])->firstWhere('code', 'team_name'))->toBeNull();

        $title = collect(checkPost($this, $this->james, 'Como su bróker, le ayudo a encontrar su casa.')['checks'])->firstWhere('code', 'title');
        expect($title['ok'])->toBeFalse();
    });

    it('never flags Spanish room names, asks about unclear Spanish wording, and keeps candidates from advertising services', function () {
        expect(Wording::find('Amplio cuarto familiar y sala familiar con chimenea.'))->toBe([]);
        expect(checkPost($this, $this->james, 'A poca distancia del parque y del mercado.')['review'])->toBe(['a poca distancia']);

        $candidate = User::factory()->withRole(Role::Candidate)->create(['name' => 'Ana Torres']);
        $unlicensed = collect(checkPost($this, $candidate, '¡Mi listado nuevo! Llámeme para verlo.')['checks'])->firstWhere('code', 'unlicensed');
        expect($unlicensed['ok'])->toBeFalse();
        expect(collect(checkPost($this, $candidate, 'Estoy estudiando para mi licencia de bienes raíces en Texas.')['checks'])->firstWhere('code', 'unlicensed')['ok'] ?? true)->toBeTrue();
    });

    it('stops a candidate from claiming a license or the REALTOR title (S23.4)', function () {
        $candidate = User::factory()->withRole(Role::Candidate)->create(['name' => 'Ana Torres']);
        $claim = fn (string $text) => collect(checkPost($this, $candidate, $text)['checks'])->firstWhere('code', 'unlicensed');

        foreach ([
            'Proud to be a licensed real estate agent in Texas! #Realtor',
            "I'm your licensed Texas agent, ready to help.",
            'Officially licensed in Texas!',
            'Now a REALTOR® in Houston.',
            '¡Ya soy agente de bienes raíces con licencia!',
        ] as $text) {
            expect($claim($text)['ok'] ?? true)->toBeFalse("Not flagged: {$text}");
        }

        foreach ([
            'I passed my Texas real estate exam today!',
            'One step closer to getting licensed. Studying every day.',
            // Said about the future, it's true (S23.8, B161).
            'Licensed agent soon!',
            'Future licensed agent, studying every night.',
            'Estoy estudiando para mi licencia de bienes raíces en Texas.',
        ] as $text) {
            expect($claim($text)['ok'] ?? true)->toBeTrue("Wrongly flagged: {$text}");
        }
    });
});

// S23.15, B342: a phrase inside a longer flagged one is listed once.
it('lists a phrase inside a longer flagged phrase once', function () {
    expect(array_column(Wording::find('New listing. Perfect for young families.'), 'phrase'))->toBe(['perfect for young families']);
});
