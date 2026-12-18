<?php

declare(strict_types=1);

namespace Database\Seeders\Demo\Journeys;

use App\Authorization\Role;
use App\Enums\LicenceStatus;
use App\Enums\LicenceType;
use App\Models\CeCompletion;
use App\Models\Licence;
use App\Models\Organisation;
use App\Models\RegulatorRecord;
use App\Models\User;
use App\Services\Authorization\Memberships;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Personas;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * The people around the nine demo personas (S23.1), so every screen has
 * someone in it: Lone Star Realty's other agents, agents at Bayou Realty
 * who are open to a move, and Sofia's classmates at Texas Realty School.
 *
 * Agents use the Texas REALTORS® membership simulator's addresses, so the
 * association's member sync links them and Member CE shows each CE state:
 * done, on track, behind, overdue and a first renewal. They share the demo
 * password, so QA can check the other side of a journey (Omar's to-dos after
 * Dana's wrap-up, S23.6 B094).
 *
 * Safe to run again: each person is matched by email.
 */
final readonly class DemoCast
{
    /** Where the simulator's members live (SimulatedMembershipFeed). */
    public const MEMBER_DOMAIN = 'members.texasrealtors.example';

    /** Candidates who aren't association members yet. */
    public const LEARNER_DOMAIN = 'learners.realpod.example';

    /**
     * Lone Star Realty's other agents: name, licence number, licensed (months ago),
     * renewal due (days from today), CE hours done, team.
     *
     * @var list<array{0: string, 1: string, 2: int, 3: int, 4: float, 5: string|null}>
     */
    public const LONE_STAR = [
        ['Marcus Bell', '0712044', 58, 40, 10.0, 'Okoye Team'],
        ['Elena Torres', '0688213', 70, 410, 18.0, null],
        ['Grace Kim', '0731590', 30, 320, 7.0, 'Okoye Team'],
        ['Omar Haddad', '0654877', 82, -12, 11.0, null],
        ['Dev Patel', '0802316', 2, 700, 0.0, 'Okoye Team'],
    ];

    /** @var list<array{0: string, 1: string, 2: int}> Bayou Realty agents open to a move: name, licence, licensed (months ago). */
    public const BAYOU = [
        ['Luis Romero', '0699120', 48],
        ['Chloe Bennett', '0745561', 26],
        ['Andre Wallace', '0721877', 37],
    ];

    /** @var list<array{0: string, 1: string}> Sofia's classmates: name, city. */
    public const CLASSMATES = [
        ['Jordan Lee', 'Houston'],
        ['Camila Ortiz', 'Katy'],
        ['Tyler Brooks', 'Sugar Land'],
    ];

    public function __construct(private Memberships $memberships) {}

    public function seed(): void
    {
        $lone = self::org('Lone Star Realty');
        $bayou = self::org('Bayou Realty');
        $school = self::org('Texas Realty School');
        $today = CarbonImmutable::today('America/Chicago');

        if ($lone === null || $bayou === null || $school === null) {
            return;
        }

        $teams = Organisation::query()->where('parent_id', $lone->id)->get()->keyBy('name');

        foreach (self::LONE_STAR as [$name, $number, $months, $dueIn, $hours, $team]) {
            $user = $this->person($name, self::MEMBER_DOMAIN);
            $this->role($user, Role::Agent, $teams->get($team ?? '') ?? $lone);
            $licensed = $today->subMonths($months);
            // Licensed within two years: still on the first renewal (SAE, not CE).
            $licence = $this->licence($user, $number, $licensed, $today->addDays($dueIn), 'Linda Park', $licensed->greaterThan($today->subYears(2)));
            $this->ce($user, $licence, $hours);
            $this->trec($user, $number, $licence, '9012345', 'Linda Park');
        }

        foreach (self::BAYOU as [$name, $number, $months]) {
            $user = $this->person($name, self::MEMBER_DOMAIN);
            $this->role($user, Role::Agent, $bayou);
            $licence = $this->licence($user, $number, $today->subMonths($months), $today->addMonths(24 - ($months % 24)), 'Bayou Realty', false);
            $this->ce($user, $licence, 9.0);
        }

        foreach (self::CLASSMATES as [$name]) {
            $this->role($this->person($name, self::LEARNER_DOMAIN), Role::Candidate, $school);
        }

        // James, Linda and Dana on TREC's roster under Lone Star Realty, so the broker's
        // roster shows them as found by TREC (screen 22).
        foreach (['james.miller' => '0798765', 'linda.park' => '9012345', 'dana.brooks' => '0677402'] as $local => $number) {
            $user = User::query()->where('email', Personas::email($local))->first();

            if ($user === null) {
                continue;
            }

            $licence = $user->licences()->where('state_code', 'TX')->first()
                ?? $this->licence($user, $number, $today->subYears(9), $today->addMonths(8), 'Linda Park', false);
            $this->trec($user, $number, $licence, '9012345', 'Linda Park', $local === 'linda.park' ? 'BRK' : 'SALE');
        }
    }

    public static function email(string $name, string $domain = self::MEMBER_DOMAIN): string
    {
        return Str::lower(str_replace(' ', '.', $name)).'@'.$domain;
    }

    public static function user(string $name, string $domain = self::MEMBER_DOMAIN): ?User
    {
        return User::query()->where('email', self::email($name, $domain))->first();
    }

    public static function org(string $name): ?Organisation
    {
        return Organisation::query()->where('name', $name)->first();
    }

    /** One hash of the demo password for the whole cast, so seeding stays quick. */
    public static function password(): string
    {
        static $hash = null;

        return $hash ??= Hash::make(config()->string('reos.demo_password'));
    }

    private function person(string $name, string $domain): User
    {
        return User::query()->firstOrCreate(['email' => self::email($name, $domain)], [
            'name' => $name,
            // The demo password, so QA can sign in as the cast too (S23.6 B094).
            'password' => self::password(),
            'email_verified_at' => now(),
        ]);
    }

    private function role(User $user, Role $role, Organisation $organisation): void
    {
        foreach ($this->memberships->of($user) as $held) {
            if ($held->is($role, $organisation->id)) {
                return;
            }
        }

        $this->memberships->attach($user, $role, $organisation);
    }

    private function licence(User $user, string $number, CarbonImmutable $licensed, CarbonImmutable $expires, string $sponsor, bool $first): Licence
    {
        return Licence::query()->firstOrCreate(['user_id' => $user->id, 'state_code' => 'TX'], [
            'type' => $sponsor === 'Linda Park' && $number === '9012345' ? LicenceType::Broker : LicenceType::SalesAgent,
            'number' => $number, 'status' => LicenceStatus::Active, 'holder_name' => $user->name,
            'licensed_on' => $licensed->toDateString(), 'expires_on' => $expires->toDateString(), 'sponsor_name' => $sponsor,
            'first_renewal' => $first, 'verified_by' => 'simulator', 'verified_at' => now(),
        ]);
    }

    /** CE toward the current renewal: Legal Update first, then contracts, then electives. */
    private function ce(User $user, Licence $licence, float $hours): void
    {
        if ($hours <= 0 || CeCompletion::query()->where('user_id', $user->id)->exists()) {
            return;
        }

        $start = ($licence->expires_on !== null ? CarbonImmutable::instance($licence->expires_on)->subYears(2) : CarbonImmutable::today()->subYear())->addMonths(2);
        $courses = [
            ['Legal Update I: Laws, Rules and Forms', 'legal_update_1', 4.0], ['Legal Update II: Agency and Ethics', 'legal_update_2', 4.0],
            ['Real estate contracts', 'contracts', 3.0], ['Pricing strategy in a changing market', null, 3.0], ['Fair housing in practice', null, 2.0], ['Property tax protests for clients', null, 2.0],
        ];
        $left = $hours;

        foreach ($courses as $i => [$title, $code, $h]) {
            if ($left <= 0) {
                break;
            }

            $take = min($h, $left);
            $on = $start->addMonths($i * 3);
            CeCompletion::query()->create([
                'user_id' => $user->id, 'state_code' => 'TX', 'title' => $title, 'course_code' => $code, 'hours' => $take,
                'provider' => 'Texas Realty School', 'source' => 'reos', 'completed_on' => ($on->isFuture() ? CarbonImmutable::today()->subDays(10 + $i) : $on)->toDateString(),
            ]);
            $left -= $take;
        }
    }

    private function trec(User $user, string $number, Licence $licence, string $sponsorNumber, string $sponsorName, string $type = 'SALE'): void
    {
        RegulatorRecord::query()->updateOrCreate(['authority' => 'TREC', 'kind' => 'agents', 'number' => $number], [
            'licence_type' => $type, 'number_digits' => ltrim($number, '0'), 'name' => (string) $user->name, 'status' => '20', 'active' => true,
            'licensed_on' => $licence->licensed_on?->toDateString(), 'expires_on' => $licence->expires_on?->toDateString(),
            'education_status' => 0, 'mce_status' => 1, 'designated_supervisor' => $type === 'BRK',
            'sponsor_number' => $sponsorNumber, 'sponsor_name' => $sponsorName, 'imported_at' => now(),
        ]);
    }
}
