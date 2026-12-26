<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * "Forgot password" gives the same answer whether or not the email has an
 * account, and when it was asked too often (S23.17, security review gap 4),
 * so nobody can use it to find out who uses RealPod.
 */
final readonly class PasswordResetLinkAnswer implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    /** Fortify passes the broker's status; it is deliberately not shown. */
    public function __construct(public string $status = '') {}

    /** @param  Request  $request */
    public function toResponse($request): Response
    {
        $message = __('identity.security.resetLinkSent');
        $message = is_string($message) ? $message : '';

        return $request->wantsJson()
            ? new JsonResponse(['message' => $message], 200)
            : back()->with('status', $message);
    }
}
