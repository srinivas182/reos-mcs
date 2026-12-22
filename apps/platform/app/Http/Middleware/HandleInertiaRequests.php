<?php

namespace App\Http\Middleware;

use App\Authorization\Membership;
use App\Authorization\Permission;
use App\Authorization\Role;
use App\Connections\ConnectionStatus;
use App\Enums\StateStatus;
use App\Features\Flags;
use App\Features\Releases;
use App\Integrations\Catalogue;
use App\Messaging\Conversations;
use App\Models\Connection;
use App\Models\State;
use App\Models\User;
use App\Monitoring\MonitoringRuntime;
use App\Services\Authorization\ActiveRole;
use App\Services\Authorization\Memberships;
use App\Services\States\PersonStates;
use App\Services\Tenancy\Brands;
use App\Services\Tenancy\SupportAccess;
use App\Support\Preview;
use App\Video\VideoSessions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Inertia\Inertia;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        self::successToast($request);

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            // The private preview for usability checks (P7.0): banner and code.
            'preview' => Preview::on() ? ['code' => Preview::code()] : null,
            'auth' => [
                'user' => $request->user(),
                // People who signed up with a phone, Google or Apple have no password.
                'hasPassword' => $request->user()?->password !== null,
                'can' => [
                    'manageIntegrations' => $request->user()?->can(Permission::IntegrationsManage->value) ?? false,
                    'managePeople' => $request->user()?->can(Permission::PeopleManage->value) ?? false,
                ],
                // Roles held, the one in use on this device, and what it allows (A3.2).
                'roles' => fn () => $this->roles($request),
            ],
            // The state chip in the top bar, a switcher when there's more than one (A5.1).
            'region' => fn (): ?array => $this->region($request),
            'preferences' => [
                'appearance' => View::shared('appearance', 'system'),
                'textSize' => View::shared('textSize', 'standard'),
                'locale' => app()->getLocale(),
            ],
            // Public settings for browser error tracking and analytics (2.4c).
            'monitoring' => fn () => app(MonitoringRuntime::class)->clientConfig('web'),
            // The tenant's brand (A4.2a): the role in use, or the tenant whose address this is.
            'brand' => fn (): ?array => app(Brands::class)->current($request)?->toArray(),
            // REOS support inside a tenant with the owner's consent (A4.1c): the banner.
            'supportSession' => fn (): ?array => $this->support($request),
            // Connections that stopped syncing and need the person to sign in again (B3.1).
            'connectionAlerts' => fn (): array => $this->connectionAlerts($request),
            // The bell's count (B6.2).
            'notifications' => fn (): ?array => $request->user() instanceof User ? ['unread' => $request->user()->unreadNotifications()->count()] : null,
            // Messages (B6.1): null unless rolled out to the person; the unread count for the menu badge.
            'messages' => fn (): ?array => $request->user() instanceof User && app(Flags::class)->forUser($request->user(), 'messages')
                ? ['unread' => app(Conversations::class)->unread($request->user()), 'user' => $request->user()->id]
                : null,
            // Video sessions (B6.3): null unless rolled out to the person; the next one for Home.
            'sessions' => fn (): ?array => $request->user() instanceof User && app(Flags::class)->forUser($request->user(), 'video_rooms')
                ? ['next' => app(VideoSessions::class)->next($request->user(), self::adminSchool($request->user()))]
                : null,
            // "What's new" for the person's role (A6.2), until dismissed.
            'whatsNew' => fn (): ?array => $request->user() instanceof User ? app(Releases::class)->card($request->user()) : null,
            // The public site's state chip and headline ("Now live in Texas").
            'liveStates' => fn (): array => State::query()->where('status', StateStatus::Live)->orderBy('name')->pluck('name')->all(),
            // One-time notices after a redirect (for example "You're on the list").
            'flash' => fn (): array => [
                'joined' => $request->hasSession() && $request->session()->get('joined') === true,
                // The website's contact form was sent (S22).
                'contactSent' => $request->hasSession() && $request->session()->get('contactSent') === true,
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }

    /**
     * The state in use, and every state the person can switch to.
     *
     * @return array{code: string, name: string, options: list<array{code: string, name: string}>, soon: list<array{code: string, name: string}>}|null
     */
    private function region(Request $request): ?array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        $switcher = app(PersonStates::class)->switcher($user);

        return [...$switcher['current'], 'options' => $switcher['options'], 'soon' => $switcher['soon']];
    }

    /**
     * The person's own connections needing a reconnect (organisation ones are
     * shown to their admins on the Connections screen, B3.2).
     *
     * @return list<array{id: int, integration: string, name: string, account: string|null, since: string|null}>
     */
    private function connectionAlerts(Request $request): array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return [];
        }

        $catalogue = app(Catalogue::class);
        $alerts = [];

        $connections = Connection::query()
            ->where('owner_type', Connection::OWNER_USER)
            ->where('owner_id', $user->id)
            ->where('status', ConnectionStatus::ReconnectNeeded)
            ->orderBy('id')
            ->get();

        foreach ($connections as $connection) {
            $alerts[] = [
                'id' => $connection->id,
                'integration' => $connection->integration_id,
                'name' => $catalogue->find($connection->integration_id)->name ?? $connection->integration_id,
                'account' => $connection->account_label,
                'since' => $connection->last_failed_at?->toIso8601String(),
            ];
        }

        return $alerts;
    }

    /** @return array{tenant: string, ends_at: string|null}|null */
    private function support(Request $request): ?array
    {
        $user = $request->user();
        $grant = $user instanceof User ? app(SupportAccess::class)->current($user, $request) : null;

        return $grant === null ? null : ['tenant' => $grant->organisation->name, 'ends_at' => $grant->ends_at?->toIso8601String()];
    }

    /**
     * @return array{held: list<array{role: string, organisation: array{id: int, name: string, type: string}, admin: bool}>, active: array{role: string, organisationId: int}|null, permissions: list<string>, twoStepEnabled: bool, twoStepRequired: bool}|null
     */
    private function roles(Request $request): ?array
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return null;
        }

        $active = app(ActiveRole::class);
        $current = $active->for($user);

        return [
            'held' => array_map(static fn (Membership $m): array => [
                'role' => $m->role->value,
                'organisation' => ['id' => $m->organisation->id, 'name' => $m->organisation->name, 'type' => $m->organisation->type->value],
                'admin' => $m->role->isAdmin(),
            ], app(Memberships::class)->of($user)),
            'active' => $current === null ? null : ['role' => $current->role->value, 'organisationId' => $current->organisation->id],
            'permissions' => $active->permissions($user),
            'twoStepEnabled' => ActiveRole::hasTwoStep($user),
            'twoStepRequired' => $active->needsTwoStep($user),
        ];
    }

    /**
     * A controller's `->with('success', …)` becomes a toast (S23.11, B248):
     * before, those confirmations were flashed but never shown.
     */
    private static function successToast(Request $request): void
    {
        $success = $request->hasSession() ? $request->session()->get('success') : null;

        if (is_string($success) && $success !== '' && ! isset(Inertia::getFlashed($request)['toast'])) {
            Inertia::flash('toast', ['type' => 'success', 'message' => $success]);
        }
    }

    /** The school a school admin is working in, for its live classes on Home. */
    private static function adminSchool(User $user): ?int
    {
        $membership = app(ActiveRole::class)->for($user);

        return $membership !== null && $membership->role === Role::SchoolAdmin ? $membership->organisation->id : null;
    }
}
