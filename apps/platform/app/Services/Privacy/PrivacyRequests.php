<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use App\Models\PrivacyRequest;
use App\Models\User;
use App\Notifications\PrivacyRequestUpdated;
use App\Services\Audit\AuditLogger;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Privacy requests under the Texas Data Privacy and Security Act (A4.3b,
 * screen 71). People ask from Settings › Profile; REOS answers within 45
 * days (once extendable by 45 more, with notice).
 *
 * - See my data: a JSON export is prepared at once and sent as a link that
 *   works for 7 days.
 * - Correct my data: a REOS admin makes the change and answers.
 * - Delete my account: the existing 30-day deletion (AccountDeletion), on
 *   hold until then; signing in again withdraws it.
 * Every step is audited and the person is told by email.
 */
final readonly class PrivacyRequests
{
    public const AUDIT_SUBJECT = 'privacy_request';

    public const DAYS = 45;

    public const LINK_DAYS = 7;

    /** Days the person has to appeal a decline, and REOS has to answer an appeal (§541.053(b)). */
    public const APPEAL_DAYS = 60;

    /** The Attorney General's online complaint form, given when an appeal is denied (§541.053(d), §541.152). */
    public const AG_COMPLAINTS = 'https://www.texasattorneygeneral.gov/consumer-protection/file-consumer-complaint/consumer-privacy-rights/texas-data-privacy-and-security-act';

    /** Days before a deadline that REOS's team is reminded. */
    public const WARN_DAYS = 7;

    public function __construct(private AuditLogger $audit, private DataExport $export) {}

    public function submit(User $user, string $kind, ?string $details): PrivacyRequest
    {
        if (! in_array($kind, [PrivacyRequest::ACCESS, PrivacyRequest::CORRECT, PrivacyRequest::OPT_OUT], true)) {
            throw ValidationException::withMessages(['kind' => __('privacy.errors.kind')]);
        }

        $waiting = PrivacyRequest::query()->where('user_id', $user->id)->where('kind', $kind)
            ->whereIn('status', [PrivacyRequest::OPEN, PrivacyRequest::IN_PROGRESS])->exists();

        if ($waiting) {
            throw ValidationException::withMessages(['kind' => __('privacy.errors.waiting')]);
        }

        $request = $this->create($user, $kind, $details, PrivacyRequest::OPEN);

        if ($kind === PrivacyRequest::ACCESS) {
            $this->prepareExport($request, null);
        } else {
            $this->tell($request);
        }

        return $request;
    }

    /** Account deletion asked for (AccountDeletion): on hold for its 30 days. */
    public function deletionRequested(User $user): PrivacyRequest
    {
        return $this->create($user, PrivacyRequest::DELETE, null, PrivacyRequest::HOLD);
    }

    /** Signed in again: the deletion is withdrawn. */
    public function deletionWithdrawn(User $user): void
    {
        PrivacyRequest::query()->where('user_id', $user->id)->where('kind', PrivacyRequest::DELETE)->where('status', PrivacyRequest::HOLD)
            ->update(['status' => PrivacyRequest::WITHDRAWN, 'completed_at' => now()]);
    }

    /** The account was deleted: done, and who it was is no longer kept. */
    public function deletionDone(User $user): void
    {
        PrivacyRequest::query()->where('user_id', $user->id)->update([
            'status' => PrivacyRequest::DONE,
            'completed_at' => now(),
            'name' => null,
            'email' => null,
            'details' => null,
            'appeal_reason' => null,
        ]);
    }

    /** Builds the export and sends the link. Done in one step: nothing to wait for. */
    public function prepareExport(PrivacyRequest $request, ?User $actor): PrivacyRequest
    {
        $user = $request->user ?? throw ValidationException::withMessages(['request' => __('privacy.errors.noAccount')]);
        $path = "privacy/exports/{$request->id}-".bin2hex(random_bytes(8)).'.json';
        // The file shows this request as done, as it is once the file is ready (S23.5, B047).
        $before = ['status' => $request->status, 'completed_at' => $request->completed_at];
        $request->forceFill(['status' => PrivacyRequest::DONE, 'completed_at' => now()])->save();
        Storage::put($path, (string) json_encode($this->export->for($user), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        // Back as it was, so the move below records the real before and after, and tells the person.
        $request->forceFill($before)->save();

        return $this->finish($request, PrivacyRequest::DONE, null, $actor, ['export_path' => $path]);
    }

    /** The 7-day link to the export, for the person who asked: the data file, or a readable page (S23.11). */
    public function downloadLink(PrivacyRequest $request, bool $readable = false): string
    {
        return URL::temporarySignedRoute('privacy.download', ($request->completed_at ?? now())->addDays(self::LINK_DAYS), ['privacyRequest' => $request->id, ...($readable ? ['format' => 'html'] : [])]);
    }

    /**
     * A REOS admin moves a request on (screen 71): start, done, decline or
     * extend (once, by 45 days, with a reason the person is told).
     */
    public function act(PrivacyRequest $request, string $action, ?string $note, User $actor): PrivacyRequest
    {
        if (! $request->waiting()) {
            throw ValidationException::withMessages(['request' => __('privacy.errors.closed')]);
        }

        return match ($action) {
            'start' => $this->move($request, ['status' => PrivacyRequest::IN_PROGRESS, 'handled_by' => $actor->id], $actor, tell: false),
            'done' => $request->kind === PrivacyRequest::ACCESS && $request->export_path === null
                ? $this->prepareExport($request, $actor)
                : $this->finish($request, PrivacyRequest::DONE, $note, $actor),
            'decline' => $this->finish($request, PrivacyRequest::DECLINED, $note ?? throw ValidationException::withMessages(['note' => __('privacy.errors.reason')]), $actor),
            // The extension and its reason must reach the person within the first 45 days (§541.052(b)).
            'extend' => $request->extended || $request->due_at->isPast()
                ? throw ValidationException::withMessages(['request' => __($request->extended ? 'privacy.errors.extended' : 'privacy.errors.tooLate')])
                : $this->move($request, [
                    'due_at' => $request->due_at->copy()->addDays(self::DAYS),
                    'extended' => true,
                    'response' => $note ?? throw ValidationException::withMessages(['note' => __('privacy.errors.reason')]),
                ], $actor),
            default => throw ValidationException::withMessages(['action' => __('privacy.errors.action')]),
        };
    }

    /**
     * The person appeals a decline (§541.053): within 60 days of it, once.
     *
     * @throws ValidationException
     */
    public function appeal(User $user, PrivacyRequest $request, string $reason): PrivacyRequest
    {
        if ($request->user_id !== $user->id) {
            throw new NotFoundHttpException;
        }
        if ($request->status !== PrivacyRequest::DECLINED || $request->appeal_status !== null) {
            throw ValidationException::withMessages(['request' => __('privacy.errors.cannotAppeal')]);
        }
        if ($request->completed_at !== null && $request->completed_at->copy()->addDays(self::APPEAL_DAYS)->isPast()) {
            throw ValidationException::withMessages(['request' => __('privacy.errors.appealLate')]);
        }

        $request->forceFill(['appealed_at' => now(), 'appeal_reason' => mb_substr(trim($reason), 0, 2000), 'appeal_due_at' => now()->addDays(self::APPEAL_DAYS), 'appeal_status' => 'open'])->save();
        $this->audit->record('privacy.appealed', self::AUDIT_SUBJECT, (string) $request->id, ['kind' => $request->kind, 'due' => $request->appeal_due_at?->toDateString()], $user);
        $user->notify(new PrivacyRequestUpdated($request));

        return $request;
    }

    /**
     * REOS answers an appeal in writing: uphold (the decline stands, with the
     * Attorney General's complaint form) or reverse (the request reopens).
     *
     * @throws ValidationException
     */
    public function decideAppeal(PrivacyRequest $request, bool $reverse, string $response, User $actor): PrivacyRequest
    {
        if (! $request->appealOpen()) {
            throw ValidationException::withMessages(['request' => __('privacy.errors.noAppeal')]);
        }

        $changes = ['appeal_status' => $reverse ? 'reversed' : 'upheld', 'appeal_response' => $response, 'appeal_decided_at' => now(), 'appeal_decided_by' => $actor->id];

        if ($reverse) {
            // Reopened, to be done by the appeal's own deadline.
            $changes += ['status' => PrivacyRequest::IN_PROGRESS, 'completed_at' => null, 'due_at' => $request->appeal_due_at ?? now()->addDays(self::DAYS), 'handled_by' => $actor->id];
        }

        $request->forceFill($changes)->save();
        $this->audit->record('privacy.appeal_decided', self::AUDIT_SUBJECT, (string) $request->id, ['kind' => $request->kind, 'after' => $request->appeal_status], $actor);
        $this->tell($request);

        return $request;
    }

    /**
     * What's due soon or late: waiting requests and open appeals due within
     * 7 days, soonest first.
     *
     * @return Collection<int, PrivacyRequest>
     */
    public function dueSoon(): Collection
    {
        $by = now()->addDays(self::WARN_DAYS);

        return PrivacyRequest::query()
            ->where(static fn ($q) => $q
                ->where(static fn ($w) => $w->whereIn('status', [PrivacyRequest::OPEN, PrivacyRequest::IN_PROGRESS])->where('due_at', '<=', $by))
                ->orWhere(static fn ($a) => $a->where('appeal_status', 'open')->where('appeal_due_at', '<=', $by)))
            ->orderByRaw('coalesce(appeal_due_at, due_at)')->limit(100)->get();
    }

    private function create(User $user, string $kind, ?string $details, string $status): PrivacyRequest
    {
        $request = PrivacyRequest::query()->create([
            'user_id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'kind' => $kind,
            'details' => $details === null || trim($details) === '' ? null : trim($details),
            'status' => $status,
            'due_at' => now()->addDays(self::DAYS),
        ]);
        $this->audit->record('privacy.requested', self::AUDIT_SUBJECT, (string) $request->id, ['kind' => $kind], $user);

        return $request;
    }

    /** @param  array<string, mixed>  $extra */
    private function finish(PrivacyRequest $request, string $status, ?string $note, ?User $actor, array $extra = []): PrivacyRequest
    {
        return $this->move($request, [
            ...$extra,
            'status' => $status,
            'response' => $note ?? $request->response,
            'completed_at' => now(),
            'handled_by' => $actor->id ?? $request->handled_by,
        ], $actor);
    }

    /** @param  array<string, mixed>  $changes */
    private function move(PrivacyRequest $request, array $changes, ?User $actor, bool $tell = true): PrivacyRequest
    {
        $before = ['status' => $request->status, 'due_at' => $request->due_at->toDateString()];
        $request->forceFill($changes)->save();
        $this->audit->record('privacy.updated', self::AUDIT_SUBJECT, (string) $request->id, [
            'kind' => $request->kind,
            'before' => $before,
            'after' => ['status' => $request->status, 'due_at' => $request->due_at->toDateString()],
        ], $actor);

        if ($tell) {
            $this->tell($request);
        }

        return $request;
    }

    private function tell(PrivacyRequest $request): void
    {
        $user = $request->user;

        if ($user !== null && $user->email !== null) {
            $user->notify(new PrivacyRequestUpdated($request, $request->status === PrivacyRequest::DONE && $request->kind === PrivacyRequest::ACCESS ? $this->downloadLink($request) : null));
        }
    }
}
