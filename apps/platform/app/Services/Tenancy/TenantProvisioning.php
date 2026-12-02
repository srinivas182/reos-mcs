<?php

declare(strict_types=1);

namespace App\Services\Tenancy;

use App\Associations\AssociationMembers;
use App\Associations\CsvMembershipFeed;
use App\Authorization\Role;
use App\Enums\OrganisationType;
use App\Http\Requests\Admin\Tenants\StoreTenantRequest;
use App\Http\Requests\Admin\Tenants\UpdateTenantRequest;
use App\Http\Requests\Organisation\UpdateBrandRequest;
use App\Models\Organisation;
use App\Models\User;
use App\Services\Authorization\Memberships;
use App\Tenancy\TenantPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Pilot tenants from a file (B20.2b, ADR 0103).
 *
 * One JSON file per tenant says what it is (name, type, plan, states,
 * seats), its features and limits, its brand, its own domain, the people to
 * invite and, for an association, its members' export. The same services
 * as the back office do the work, so every change is checked and audited
 * the same way, and running a file again changes only what's different.
 *
 * A preview runs every step inside a transaction that is always rolled
 * back, and asks only for previews (who would be invited, what the member
 * import would do, whether the domain can be added), so nothing is kept and
 * nothing leaves REOS. A real run previews first and stops on any problem.
 *
 * @phpstan-type Group array{role: string, people?: list<string>, file?: string, locale?: string}
 * @phpstan-type Spec array{name: string, type: string, plan: string, states: list<string>, seats?: int|null, trial_days?: int|null, features?: array<string, bool>, limits?: array<string, mixed>, brand?: array{primary?: string|null, app_label?: string|null, email_from_name?: string|null, reply_to?: string|null}, domain?: string|null, locale?: string, invite?: list<Group>, members?: string|null}
 * @phpstan-type Step array{step: string, outcome: 'same'|'change'|'warn'|'fail', detail: string}
 */
final readonly class TenantProvisioning
{
    public function __construct(
        private Tenants $tenants,
        private Brands $brands,
        private TenantDomains $domains,
        private Invitations $invitations,
        private AssociationMembers $members,
        private Memberships $memberships,
    ) {}

    /**
     * Reads and checks a tenant file. Paths in it (`file`, `members`) are
     * relative to the file. Throws with every problem at once.
     *
     * @return array{spec: Spec, dir: string}
     */
    public function read(string $path): array
    {
        $json = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;

        if (! is_array($json)) {
            throw ValidationException::withMessages(['file' => "{$path} isn't a readable JSON object."]);
        }

        $store = array_diff_key((new StoreTenantRequest)->rules(), ['parent_id' => true]);
        $update = (new UpdateTenantRequest)->rules();
        $brand = (new UpdateBrandRequest)->rules();
        $types = array_values(array_filter(OrganisationType::cases(), static fn (OrganisationType $t): bool => ! in_array($t, [OrganisationType::Platform, OrganisationType::Team], true)));

        $rules = [
            ...$store,
            'type' => ['required', Rule::enum(OrganisationType::class)->only($types)],
            'features' => $update['features'] ?? [],
            ...array_filter($update, static fn (string $key): bool => str_starts_with($key, 'limits'), ARRAY_FILTER_USE_KEY),
            'brand' => ['sometimes', 'array:primary,app_label,email_from_name,reply_to'],
            ...array_combine(array_map(static fn (string $key): string => "brand.{$key}", array_keys($brand)), array_values($brand)),
            'domain' => ['sometimes', 'nullable', 'string', 'max:253'],
            'locale' => ['sometimes', Rule::in(['en', 'es'])],
            'invite' => ['sometimes', 'array', 'list'],
            'invite.*' => ['array:role,people,file,locale'],
            'invite.*.role' => ['required', Rule::enum(Role::class)->except([Role::SuperAdmin])],
            'invite.*.people' => ['required_without:invite.*.file', 'array', 'list'],
            'invite.*.people.*' => ['string', 'max:300'],
            'invite.*.file' => ['required_without:invite.*.people', 'string'],
            'invite.*.locale' => ['sometimes', Rule::in(['en', 'es'])],
            'members' => ['sometimes', 'nullable', 'string', Rule::prohibitedIf(($json['type'] ?? null) !== OrganisationType::Association->value)],
        ];

        $known = ['name', 'type', 'plan', 'states', 'seats', 'trial_days', 'features', 'limits', 'brand', 'domain', 'locale', 'invite', 'members'];
        $validator = Validator::make($json, $rules);
        $validator->after(static function ($v) use ($json, $known, $path): void {
            foreach (array_diff(array_keys($json), $known) as $unknown) {
                $v->errors()->add((string) $unknown, "{$unknown} isn't a tenant setting.");
            }
            $dir = dirname($path);
            foreach ([...array_column(is_array($json['invite'] ?? null) ? $json['invite'] : [], 'file'), $json['members'] ?? null] as $file) {
                if (is_string($file) && ! is_readable("{$dir}/{$file}")) {
                    $v->errors()->add('file', "Can't read {$file} next to the tenant file.");
                }
            }
        });

        /** @var Spec $spec */
        $spec = $validator->validate();

        return ['spec' => $spec, 'dir' => dirname($path)];
    }

    /**
     * Provisions the tenant, or with $preview shows what it would do.
     *
     * @param  Spec  $spec
     * @return list<Step>
     */
    public function run(array $spec, string $dir, User $actor, bool $preview): array
    {
        if (! $this->isSuperAdmin($actor)) {
            throw ValidationException::withMessages(['as' => "{$actor->email} isn't a RealPod super admin."]);
        }

        if ($preview) {
            DB::beginTransaction();

            try {
                return $this->steps($spec, $dir, $actor, true);
            } finally {
                DB::rollBack();
            }
        }

        $plan = $this->run($spec, $dir, $actor, true);

        if (array_filter($plan, static fn (array $step): bool => $step['outcome'] === 'fail') !== []) {
            return $plan;
        }

        return $this->steps($spec, $dir, $actor, false);
    }

    /**
     * @param  Spec  $spec
     * @return list<Step>
     */
    private function steps(array $spec, string $dir, User $actor, bool $preview): array
    {
        $steps = [];
        $type = OrganisationType::from($spec['type']);
        $tenant = Organisation::query()->where('name', $spec['name'])->where('type', $type->value)->first();
        $would = static fn (string $done, string $todo): string => $preview ? $todo : $done;

        // The tenant, then what differs from the file.
        if ($tenant === null) {
            $tenant = $this->tenants->create([
                'type' => $type,
                'name' => $spec['name'],
                'states' => $spec['states'],
                'plan' => $spec['plan'],
                ...(array_key_exists('seats', $spec) ? ['seats' => $spec['seats']] : []),
                'trial_days' => $spec['trial_days'] ?? null,
            ], $actor);
            $steps[] = self::step('Tenant', 'change', $would('Created', 'Would create')." {$type->value} \"{$tenant->name}\" at {$tenant->slug}.".config()->string('reos.tenancy.base_domain'));
        } else {
            $steps[] = self::step('Tenant', 'same', "\"{$tenant->name}\" exists (#{$tenant->id}, {$tenant->slug}.".config()->string('reos.tenancy.base_domain').')');
        }

        $changes = array_filter([
            'plan' => $tenant->plan === TenantPlan::from($spec['plan']) ? null : $spec['plan'],
            'states' => $tenant->states === $spec['states'] ? null : $spec['states'],
            'features' => self::differs($tenant->features ?? [], $features = $spec['features'] ?? []) ? $features : null,
            'limits' => self::differs($tenant->limits ?? [], $limits = $spec['limits'] ?? []) ? $limits : null,
        ], static fn (mixed $value): bool => $value !== null);

        if ($changes !== []) {
            $this->tenants->update($tenant, $changes, $actor);
        }
        $steps[] = self::step('Settings', $changes === [] ? 'same' : 'change', $changes === [] ? 'Plan, states, features and limits match the file' : $would('Updated', 'Would update').' '.implode(', ', array_keys($changes)));

        // Brand.
        if (($spec['brand'] ?? []) !== []) {
            $before = $tenant->brand ?? [];
            $steps[] = self::attempt('Brand', function () use ($tenant, $spec, $actor, $before, $would): array {
                $after = $this->brands->update($tenant, $spec['brand'], $actor)->brand ?? [];
                $changed = array_keys(array_filter($after, static fn (mixed $v, string $k): bool => ($before[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH));

                return $changed === [] ? ['same', 'Matches the file'] : ['change', $would('Updated', 'Would update').' '.implode(', ', $changed)];
            });
        }

        // Its own domain: added once; the DNS records are shown in the back office.
        if (is_string($spec['domain'] ?? null) && $spec['domain'] !== '') {
            $hostname = TenantDomains::normalise($spec['domain']);
            $current = $this->domains->of($tenant);
            $steps[] = match (true) {
                $current?->hostname === $hostname => self::step('Domain', 'same', "{$hostname} is added ({$current->status})"),
                $current !== null => self::step('Domain', 'warn', "The tenant has {$current->hostname}; change it in the back office if {$hostname} replaces it"),
                $preview => ($problem = $this->domains->problem($tenant, $hostname)) === null
                    ? self::step('Domain', 'change', "Would add {$hostname}; its admin then sees the DNS records on Branding and domain")
                    : self::step('Domain', 'fail', $problem),
                default => self::attempt('Domain', function () use ($tenant, $hostname, $actor): array {
                    $domain = $this->domains->add($tenant, $hostname, $actor);

                    return ['change', "Added {$hostname} ({$domain->status}); its admin sees the DNS records on Branding and domain"];
                }),
            };
        }

        // An association's members: a full export, so its effect is shown first.
        if (is_string($spec['members'] ?? null)) {
            $steps[] = self::attempt('Members', function () use ($tenant, $spec, $dir, $actor, $preview): array {
                $feed = new CsvMembershipFeed((string) file_get_contents("{$dir}/{$spec['members']}"));
                $c = $preview ? $this->members->preview($tenant, $feed) : $this->members->sync($tenant, $actor, $feed)->only(['added', 'updated', 'dropped', 'linked']);
                $outcome = ($c['added'] + $c['updated'] + $c['dropped'] + $c['linked']) === 0 ? 'same' : ($c['dropped'] > 0 ? 'warn' : 'change');

                return [$outcome, ($preview ? 'Would add' : 'Added')." {$c['added']}, update {$c['updated']}, drop {$c['dropped']}, link {$c['linked']}".(isset($c['total']) ? "; {$c['total']} active after" : '')];
            });
        }

        // People: the admins first, then everyone else, as the file lists them.
        foreach ($spec['invite'] ?? [] as $group) {
            $role = Role::from($group['role']);
            $steps[] = self::attempt("Invite {$role->value}", function () use ($tenant, $group, $role, $dir, $spec, $actor, $preview): array {
                $text = isset($group['file']) ? (string) file_get_contents("{$dir}/{$group['file']}") : implode("\n", $group['people'] ?? []);
                $parsed = $this->invitations->parse($text);

                if ($parsed['invalid'] !== []) {
                    return ['fail', count($parsed['invalid']).' lines have no email or phone: '.implode('; ', array_slice($parsed['invalid'], 0, 3))];
                }

                $sent = 0;
                $skipped = [];
                foreach (array_chunk($parsed['people'], Invitations::MAX_BATCH) as $batch) {
                    $result = $preview
                        ? $this->invitations->preview($tenant, $actor, $batch, $role)
                        : $this->invitations->invite($tenant, $actor, $batch, $role, null, $group['locale'] ?? $spec['locale'] ?? 'en');
                    $sent += $result['sent'];
                    $skipped = [...$skipped, ...$result['skipped']];
                }

                $reasons = array_count_values(array_column($skipped, 'reason'));
                $detail = ($preview ? 'Would invite' : 'Invited')." {$sent}".($reasons === [] ? '' : '; skipped '.implode(', ', array_map(static fn (string $r, int $n): string => "{$n} {$r}", array_keys($reasons), $reasons)));

                return [$sent === 0 ? 'same' : 'change', $detail];
            });
        }

        return $steps;
    }

    private function isSuperAdmin(User $user): bool
    {
        return $this->memberships->holders(Role::SuperAdmin)->contains('id', $user->id);
    }

    /**
     * Whether the file sets anything the tenant doesn't already have.
     *
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $wanted
     */
    private static function differs(array $current, array $wanted): bool
    {
        foreach ($wanted as $key => $value) {
            if (! array_key_exists($key, $current) || $current[$key] !== $value) {
                return true;
            }
        }

        return false;
    }

    /**
     * A step that can be refused: its validation messages become the detail.
     *
     * @param  \Closure(): array{0: 'same'|'change'|'warn'|'fail', 1: string}  $work
     * @return Step
     */
    private static function attempt(string $name, \Closure $work): array
    {
        try {
            [$outcome, $detail] = $work();

            return self::step($name, $outcome, $detail);
        } catch (ValidationException $e) {
            return self::step($name, 'fail', implode(' ', array_map(static fn (mixed $m): string => is_string($m) ? $m : '', array_merge(...array_values($e->errors())))));
        }
    }

    /**
     * @param  'same'|'change'|'warn'|'fail'  $outcome
     * @return Step
     */
    private static function step(string $name, string $outcome, string $detail): array
    {
        return ['step' => $name, 'outcome' => $outcome, 'detail' => $detail];
    }
}
