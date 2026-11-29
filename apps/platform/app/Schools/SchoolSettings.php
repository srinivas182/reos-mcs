<?php

declare(strict_types=1);

namespace App\Schools;

use App\Authorization\Role;
use App\Enums\OrganisationType;
use App\Models\Organisation;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Authorization\Memberships;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * School settings (A18.2, ADR 0090; school admin web: Settings): TREC
 * provider number, the school's standing authority for REOS to submit CE
 * to TREC, contacts, and the instructors' default share of paid sessions.
 *
 * @phpstan-type Settings array{trec_provider_number: string|null, contact_name: string|null, contact_email: string|null, contact_phone: string|null, ce_authority: bool, ce_authority_by: string|null, ce_authority_at: string|null, instructor_share: int}
 */
final readonly class SchoolSettings
{
    public const DEFAULT_SHARE = 100;

    public function __construct(private Memberships $memberships, private AuditLogger $audit) {}

    /** The school the admin runs (404 for anyone else). */
    public function schoolOf(User $admin): Organisation
    {
        foreach ($this->memberships->of($admin) as $m) {
            if ($m->role === Role::SchoolAdmin && $m->organisation->type === OrganisationType::School) {
                return $m->organisation;
            }
        }

        throw new NotFoundHttpException;
    }

    /** @return Settings */
    public static function of(Organisation $school): array
    {
        $s = $school->school_settings ?? [];
        $text = static fn (string $key): ?string => is_string($s[$key] ?? null) && $s[$key] !== '' ? $s[$key] : null;
        $share = $s['instructor_share'] ?? self::DEFAULT_SHARE;

        return [
            'trec_provider_number' => $text('trec_provider_number'), 'contact_name' => $text('contact_name'), 'contact_email' => $text('contact_email'), 'contact_phone' => $text('contact_phone'),
            'ce_authority' => ($s['ce_authority'] ?? false) === true, 'ce_authority_by' => $text('ce_authority_by'), 'ce_authority_at' => $text('ce_authority_at'),
            'instructor_share' => is_int($share) ? max(0, min(100, $share)) : self::DEFAULT_SHARE,
        ];
    }

    /** An instructor's share of a paid session the school sells (A10.2 session products). */
    public static function instructorShare(Organisation $seller): int
    {
        return $seller->type === OrganisationType::School ? self::of($seller)['instructor_share'] : 100;
    }

    /**
     * @param  array{trec_provider_number: string|null, contact_name: string|null, contact_email: string|null, contact_phone: string|null, ce_authority: bool, instructor_share: int}  $values
     * @return Settings
     */
    public function save(Organisation $school, array $values, User $actor): array
    {
        $before = self::of($school);
        $authority = $values['ce_authority'];
        $next = [
            ...$values,
            'ce_authority_by' => $authority ? ($before['ce_authority'] ? $before['ce_authority_by'] : (string) $actor->name) : null,
            'ce_authority_at' => $authority ? ($before['ce_authority'] ? $before['ce_authority_at'] : now()->toIso8601String()) : null,
        ];
        $school->forceFill(['school_settings' => $next])->save();
        $after = self::of($school);
        $this->audit->record('school.settings_changed', 'organisation', (string) $school->id, ['before' => $before, 'after' => $after], $actor, $school->id);

        return $after;
    }
}
