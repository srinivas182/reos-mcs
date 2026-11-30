<?php

declare(strict_types=1);

namespace App\Schools;

use App\Authorization\Role;
use App\Billing\Payouts\PayeeRole;
use App\Enums\OrganisationType;
use App\Models\Organisation;
use App\Models\Product;
use App\Models\ProductSplit;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Authorization\Memberships;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * School settings (A18.2, ADR 0090; school admin web: Settings): TREC
 * provider number, the school's standing authority for REOS to submit CE
 * to TREC, contacts, and the instructors' default share of paid sessions.
 *
 * A share per instructor (C21.7, ADR 0111): the school can agree a
 * different share with one instructor. Their session products use it, so
 * their earnings and payouts do; everyone else keeps the default.
 *
 * @phpstan-type ShareRow array{user_id: int, name: string, share: int|null, effective: int}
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

    /** An instructor's share of a paid session the school sells (A10.2 session products): their own, else the default. */
    public static function instructorShare(Organisation $seller, ?User $instructor = null): int
    {
        if ($seller->type !== OrganisationType::School) {
            return 100;
        }

        return ($instructor === null ? null : self::shares($seller)[$instructor->id] ?? null) ?? self::of($seller)['instructor_share'];
    }

    /** @return array<int, int> each instructor's own share, by user id */
    public static function shares(Organisation $school): array
    {
        $raw = ($school->school_settings ?? [])['instructor_shares'] ?? [];
        $out = [];

        foreach (is_array($raw) ? $raw : [] as $id => $percent) {
            if (is_numeric($id) && is_int($percent)) {
                $out[(int) $id] = max(0, min(100, $percent));
            }
        }

        return $out;
    }

    /**
     * The school's instructors and their shares (school admin web: Settings).
     *
     * @return list<ShareRow>
     */
    public function instructors(Organisation $school): array
    {
        $shares = self::shares($school);
        $default = self::of($school)['instructor_share'];

        return array_values($this->memberships->holdersIn(Role::Instructor, $school)->sortBy('name')
            ->map(static fn (User $u): array => ['user_id' => $u->id, 'name' => (string) $u->name, 'share' => $shares[$u->id] ?? null, 'effective' => $shares[$u->id] ?? $default])->values()->all());
    }

    /**
     * Sets one instructor's own share, or (null) puts them back on the
     * default. Their session products take it at once, so the next sale
     * pays it. Audited.
     *
     * @return list<ShareRow>
     */
    public function setShare(Organisation $school, User $actor, int $instructorId, ?int $percent): array
    {
        $instructor = $this->memberships->holdersIn(Role::Instructor, $school)->firstWhere('id', $instructorId) ?? throw new NotFoundHttpException;
        $before = self::instructorShare($school, $instructor);
        $shares = self::shares($school);

        if ($percent === null) {
            unset($shares[$instructor->id]);
        } else {
            $shares[$instructor->id] = max(0, min(100, $percent));
        }

        $school->forceFill(['school_settings' => [...($school->school_settings ?? []), 'instructor_shares' => $shares]])->save();
        $after = self::instructorShare($school, $instructor);
        $this->reprice($school, $instructor, $after);
        $this->audit->record('school.instructor_share_changed', 'user', (string) $instructor->id, ['before' => $before, 'after' => $after, 'own' => $percent !== null], $actor, $school->id);

        return $this->instructors($school);
    }

    /** The instructor's session products from this school pay the new share from the next sale. */
    private function reprice(Organisation $school, User $instructor, int $share): void
    {
        $products = Product::query()->where('seller_organisation_id', $school->id)->where('key', 'like', "session-{$instructor->id}-%")->pluck('id');
        ProductSplit::query()->whereIn('product_id', $products)->where('payee_user_id', $instructor->id)->where('role', PayeeRole::Instructor)->update(['percent' => $share]);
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
            // The instructors' own shares (C21.7) are kept.
            ...($school->school_settings ?? []),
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
