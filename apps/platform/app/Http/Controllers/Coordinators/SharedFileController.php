<?php

declare(strict_types=1);

namespace App\Http\Controllers\Coordinators;

use App\Coordinators\DealShares;
use App\Http\Controllers\Controller;
use App\Http\Requests\Coordinators\GuestLinkRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * One shared file, for a coordinator outside REOS (A21.2, ADR 0106). The
 * emailed link works once and starts a session for this file only; when
 * it's spent or expired, the page offers a new link, sent only to the
 * address the agent gave.
 */
final class SharedFileController extends Controller
{
    /** A session for one file lasts this long. */
    public const SESSION_HOURS = 12;

    public function open(string $share, string $token, Request $request, DealShares $shares): RedirectResponse
    {
        $opened = $shares->openGuestLink($share, $token);

        if ($opened !== null) {
            $request->session()->put("shared_files.{$share}", now()->addHours(self::SESSION_HOURS)->getTimestamp());
        }

        // Off the link at once, so it isn't left in history or passed on as a referrer.
        return redirect()->route('shared-files.show', ['share' => $share]);
    }

    public function show(string $share, Request $request, DealShares $shares): View
    {
        $until = $request->session()->get("shared_files.{$share}");
        $file = is_int($until) && $until > now()->getTimestamp() ? $shares->guestFile($share) : null;

        if ($file === null) {
            return view('shared-files.expired', ['share' => $share, 'sent' => $request->session()->get('link_sent', false)]);
        }

        app()->setLocale($file['locale']);

        return view('shared-files.show', ['file' => $file]);
    }

    public function resend(string $share, GuestLinkRequest $request, DealShares $shares): RedirectResponse
    {
        $shares->resendGuestLink($share, (string) $request->string('email'));

        return redirect()->route('shared-files.show', ['share' => $share])->with('link_sent', true);
    }
}
