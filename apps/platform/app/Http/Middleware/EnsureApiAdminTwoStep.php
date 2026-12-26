<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Authorization\RoleRefused;
use App\Models\User;
use App\Services\Authorization\ActiveRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The API's admin endpoints (S23.17, security review gap 1): brokerage,
 * school and association administration need two-step, as the web's admin
 * screens do (EnsureAdminTwoStep). Without it, a broker's stolen password
 * alone would open broker features through the phone app.
 *
 * It checks every admin role held, not only the active one, because these
 * endpoints act for the organisation whatever role the phone has chosen.
 * The answer is 403 with reason `roles.errors.twoStepRequired`, so the app
 * can send the person to set up two-step.
 */
final readonly class EnsureApiAdminTwoStep
{
    /** Paths under /api/v1 that administer an organisation. */
    public const array PREFIXES = ['api/v1/organisation', 'api/v1/association', 'api/v1/school'];

    public function __construct(private ActiveRole $active) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        // The token's user: this runs in the api group, before a route's own auth middleware.
        $user = self::guarded($request) ? $request->user('sanctum') : null;

        if ($user instanceof User && $this->active->holdsAdminWithoutTwoStep($user)) {
            throw RoleRefused::twoStepRequired();
        }

        return $next($request);
    }

    public static function guarded(Request $request): bool
    {
        $path = trim($request->path(), '/');

        foreach (self::PREFIXES as $prefix) {
            if ($path === $prefix || str_starts_with($path, $prefix.'/')) {
                return true;
            }
        }

        return false;
    }
}
