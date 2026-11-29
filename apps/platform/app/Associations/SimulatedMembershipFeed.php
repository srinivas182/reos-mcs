<?php

declare(strict_types=1);

namespace App\Associations;

use App\Models\Organisation;
use Database\Seeders\Demo\Personas;

/**
 * The membership simulator (A18.1a): Texas REALTORS® members with NRDS
 * numbers, including the demo personas who are agents and brokers, so sync
 * and sign-in run before the association's feed is connected. The test
 * identity provider sends the same NRDS numbers.
 *
 * @phpstan-import-type FeedMember from MembershipFeed
 */
final class SimulatedMembershipFeed implements MembershipFeed
{
    /** Personas who are members: agents, brokers and mentors. */
    private const MEMBER_ROLES = ['agent', 'broker', 'mentor'];

    private const LOCALS = ['Houston Association of REALTORS®', 'Austin Board of REALTORS®', 'San Antonio Board of REALTORS®', 'MetroTex Association of REALTORS®'];

    private const NAMES = [
        ['Ava', 'Nguyen'], ['Marcus', 'Bell'], ['Priya', 'Shah'], ['Elena', 'Torres'], ['Dev', 'Patel'], ['Grace', 'Kim'], ['Luis', 'Romero'], ['Hannah', 'Price'],
        ['Omar', 'Haddad'], ['Chloe', 'Bennett'], ['Andre', 'Wallace'], ['Mia', 'Castillo'], ['Ethan', 'Brooks'], ['Zoe', 'Ramirez'], ['Noah', 'Fisher'], ['Lily', 'Chen'],
    ];

    public function source(): string
    {
        return 'simulator';
    }

    public function members(Organisation $association): iterable
    {
        foreach (Personas::all() as $persona) {
            if (in_array($persona->role, self::MEMBER_ROLES, true)) {
                [$first, $last] = array_pad(explode(' ', $persona->name, 2), 2, '');
                yield self::member($first, $last, $persona->email, $persona->role === 'broker' ? 'broker' : 'realtor', $persona->organisation, 0);
            }
        }

        foreach (self::NAMES as $i => [$first, $last]) {
            $email = strtolower($first.'.'.$last).'@members.texasrealtors.example';
            yield self::member($first, $last, $email, $i === 7 ? 'affiliate' : 'realtor', null, $i + 1, match ($i) {
                14 => 'suspended',
                default => 'active',
            });
        }
    }

    /** The NRDS number the simulator gives this email (the test identity provider sends it). */
    public static function nrdsFor(string $email): string
    {
        return '1'.str_pad((string) (crc32(mb_strtolower($email)) % 100000000), 8, '0', STR_PAD_LEFT);
    }

    /** @return FeedMember */
    private static function member(string $first, string $last, string $email, string $type, ?string $office, int $n, string $status = 'active'): array
    {
        return [
            'nrds_id' => self::nrdsFor($email), 'first_name' => $first, 'last_name' => $last, 'email' => $email, 'member_type' => $type, 'status' => $status,
            'local_association' => self::LOCALS[$n % count(self::LOCALS)], 'office_name' => $office, 'licence_number' => $type === 'affiliate' ? null : (string) (600000 + $n * 137),
            'joined_on' => sprintf('20%02d-0%d-15', 12 + ($n % 12), 1 + ($n % 9)), 'paid_through' => '2027-12-31',
        ];
    }
}
