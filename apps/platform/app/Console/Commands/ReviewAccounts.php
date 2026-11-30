<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Authorization\Membership;
use App\Authorization\Role;
use App\Crm\Contacts;
use App\Enums\OrganisationType;
use App\Messaging\Conversations;
use App\Models\Connection;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Organisation;
use App\Models\User;
use App\Services\Authorization\Memberships;
use App\Tenancy\Tenancy;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * App Store and Google Play review accounts (A20.1, ADR 0101).
 *
 * Reviewers need to sign in on production as each role the phone app serves.
 * This creates (or refreshes) one account per role in three review
 * organisations, all sandboxed: they reach only each other, real people
 * never see them, and nothing they send leaves the sandbox. A little content
 * (contacts, a conversation) makes the screens worth reviewing.
 *
 * The password is set once and printed once; keep it in Secrets Manager and
 * paste it into App Store Connect and the Play Console.
 */
#[Signature('reos:review:accounts {--password= : The password to set; a random one when left out} {--keep-password : Leave existing passwords as they are}')]
#[Description('Create or refresh the sandboxed App Store and Google Play review accounts (A20.1)')]
final class ReviewAccounts extends Command
{
    /** The review organisations and their kind. */
    public const ORGANISATIONS = [
        'brokerage' => ['App Review Realty', OrganisationType::Brokerage],
        'school' => ['App Review School', OrganisationType::School],
        'provider' => ['App Review Home Loans', OrganisationType::ProviderBusiness],
    ];

    /**
     * One account per role the phone app serves: the role, its name, where it
     * works, and any other role it holds (brokers and mentors are agents too).
     *
     * @var array<string, array{0: Role, 1: string, 2: string, 3: list<Role>}>
     */
    public const ACCOUNTS = [
        'candidate' => [Role::Candidate, 'Review Candidate', 'school', []],
        'agent' => [Role::Agent, 'Review Agent', 'brokerage', []],
        'broker' => [Role::Broker, 'Review Broker', 'brokerage', [Role::Agent]],
        'mentor' => [Role::Mentor, 'Review Mentor', 'brokerage', [Role::Agent]],
        'instructor' => [Role::Instructor, 'Review Instructor', 'school', []],
        'provider' => [Role::Provider, 'Review Provider', 'provider', []],
    ];

    public function handle(Memberships $memberships, Tenancy $tenancy, Contacts $contacts, Conversations $conversations): int
    {
        $given = $this->option('password');
        $password = is_string($given) && $given !== '' ? $given : Str::password(20, symbols: false);
        $keep = (bool) $this->option('keep-password');

        if (mb_strlen($password) < 12) {
            $this->error('The password must be at least 12 characters.');

            return self::FAILURE;
        }

        foreach (self::ACCOUNTS as $key => [$role, $name, $where, $also]) {
            $organisation = self::organisation($where);
            $user = User::query()->firstOrNew(['email' => self::email($key)]);
            $user->forceFill([
                'name' => $name,
                'email_verified_at' => $user->email_verified_at ?? now(),
                'sandbox' => true,
                ...($keep && $user->exists ? [] : ['password' => Hash::make($password)]),
            ])->save();

            foreach ([$role, ...$also] as $held) {
                if (! collect($memberships->of($user))->contains(static fn (Membership $m): bool => $m->is($held, $organisation->id))) {
                    $memberships->attach($user, $held, $organisation);
                }
            }
        }

        $agent = User::query()->where('email', self::email('agent'))->firstOrFail();
        $broker = User::query()->where('email', self::email('broker'))->firstOrFail();

        $tenancy->asPlatform(function () use ($agent, $broker, $contacts, $conversations): void {

            // Contacts with reserved example addresses and 555-01xx numbers: nobody real.
            if (! Contact::query()->where('owner_type', Connection::OWNER_USER)->where('owner_id', $agent->id)->exists()) {
                $days = static fn (int $n): string => CarbonImmutable::now()->subDays($n)->toIso8601String();
                foreach ([
                    ['first_name' => 'Maria', 'last_name' => 'Lopez', 'emails' => ['maria.lopez@example.com'], 'phones' => ['(832) 555-0123'], 'stage' => 'Lead', 'updated_at' => $days(2)],
                    ['first_name' => 'David', 'last_name' => 'Chen', 'emails' => ['david.chen@example.com'], 'phones' => ['(713) 555-0142'], 'stage' => 'Active client', 'updated_at' => $days(5)],
                    ['first_name' => 'Priya', 'last_name' => 'Shah', 'emails' => ['priya.shah@example.com'], 'stage' => 'Nurture', 'updated_at' => $days(9)],
                ] as $i => $record) {
                    $contacts->receive(Connection::OWNER_USER, $agent->id, Contacts::REOS, null, ['external_id' => 'review-'.($i + 1), ...$record]);
                }
            }

            // A conversation between the agent and their broker, as Messages shows.
            if (! Conversation::query()->whereHas('participants', static fn ($p) => $p->where('user_id', $agent->id))->exists()) {
                $conversations->start($broker, [$agent->id], 'Welcome to App Review Realty. Your first listing appointment is on your calendar for Thursday.');
            }
        });

        $this->table(['Role', 'Email'], array_map(static fn (string $key): array => [$key, self::email($key)], array_keys(self::ACCOUNTS)));

        if (! $keep || $given !== null) {
            $this->warn("Password (shown once; keep it in Secrets Manager): {$password}");
        }

        return self::SUCCESS;
    }

    /** A review organisation, sandboxed, made on first use. */
    private static function organisation(string $key): Organisation
    {
        [$name, $type] = self::ORGANISATIONS[$key] ?? throw new \InvalidArgumentException("Unknown review organization {$key}");
        $organisation = Organisation::query()->firstOrCreate(['name' => $name, 'type' => $type], ['states' => ['TX']]);

        if (! $organisation->sandbox) {
            $organisation->forceFill(['sandbox' => true])->save();
        }

        return $organisation;
    }

    /** Review accounts sign in with a REOS address that REOS's team reads. */
    public static function email(string $role): string
    {
        return "review.{$role}@".config()->string('reos.review.email_domain');
    }
}
