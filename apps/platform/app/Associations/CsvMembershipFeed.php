<?php

declare(strict_types=1);

namespace App\Associations;

use App\Models\AssociationMember;
use App\Models\Organisation;
use Illuminate\Validation\ValidationException;

/**
 * A CSV export from the membership system (A18.1a), the fallback until its
 * API is connected. Columns (header row, any order): nrds_id, first_name,
 * last_name, email, member_type, status, local_association, office_name,
 * licence_number, joined_on, paid_through. Only nrds_id, first_name and
 * last_name are required.
 *
 * @phpstan-import-type FeedMember from MembershipFeed
 */
final readonly class CsvMembershipFeed implements MembershipFeed
{
    public const MAX_ROWS = 50000;

    /** @var list<FeedMember> */
    private array $rows;

    public function __construct(string $csv)
    {
        $lines = preg_split('/\r\n|\n|\r/', trim($csv)) ?: [];
        $header = array_map(static fn (?string $h): string => strtolower(trim((string) $h, " \t\"\u{FEFF}")), str_getcsv((string) array_shift($lines), escape: '\\'));

        foreach (['nrds_id', 'first_name', 'last_name'] as $needed) {
            if (! in_array($needed, $header, true)) {
                throw ValidationException::withMessages(['file' => __('associations.errors.columns', ['column' => $needed])]);
            }
        }

        if (count($lines) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => __('associations.errors.tooMany', ['max' => self::MAX_ROWS])]);
        }

        $rows = [];

        foreach ($lines as $n => $line) {
            if (trim($line) === '') {
                continue;
            }

            $values = array_combine($header, array_pad(array_slice(str_getcsv($line, escape: '\\'), 0, count($header)), count($header), ''));
            $get = static fn (string $key): ?string => ($v = trim((string) ($values[$key] ?? ''))) === '' ? null : $v;
            $nrds = $get('nrds_id');

            if ($nrds === null || preg_match('/^\d{6,12}$/', $nrds) !== 1 || $get('first_name') === null || $get('last_name') === null) {
                throw ValidationException::withMessages(['file' => __('associations.errors.row', ['row' => $n + 2])]);
            }

            $type = strtolower($get('member_type') ?? 'realtor');
            $status = strtolower($get('status') ?? 'active');
            $email = $get('email');
            $rows[] = [
                'nrds_id' => $nrds, 'first_name' => mb_substr((string) $get('first_name'), 0, 80), 'last_name' => mb_substr((string) $get('last_name'), 0, 80),
                'email' => $email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? mb_strtolower($email) : null,
                'member_type' => in_array($type, AssociationMember::TYPES, true) ? $type : 'realtor',
                'status' => in_array($status, AssociationMember::STATUSES, true) ? $status : 'active',
                'local_association' => $get('local_association'), 'office_name' => $get('office_name'), 'licence_number' => $get('licence_number'),
                'joined_on' => self::date($get('joined_on')), 'paid_through' => self::date($get('paid_through')),
            ];
        }

        $this->rows = $rows;
    }

    public function source(): string
    {
        return 'csv';
    }

    public function members(Organisation $association): iterable
    {
        return $this->rows;
    }

    private static function date(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $time = strtotime($value);

        return $time === false ? null : date('Y-m-d', $time);
    }
}
