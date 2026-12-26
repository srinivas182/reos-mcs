<?php

declare(strict_types=1);

namespace App\Beta;

use App\Jobs\ScanStoredFile;
use App\Models\ProblemReport;
use App\Models\User;
use App\Notifications\ProblemFixed;
use App\Services\Audit\AuditLogger;
use App\Services\Authorization\ActiveRole;
use App\Services\Content\LessonFiles;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * "Report a problem" and the beta fix list (B19.4, ADR 0100).
 *
 * People send what went wrong from the web or the phone. The context is what
 * a person fixing it needs and would otherwise have to ask for:
 * - where they were;
 * - their role and organisation (taken from the server, not the device);
 * - the app version, device, language and text size;
 * - the last few errors the page saw.
 *
 * REOS's staff triage each report on the fix list. Its summary is the closed
 * beta's done-when: no blocker open, and the top 10 ease-of-use issues fixed.
 *
 * @phpstan-type Row array{id: string, kind: string, body: string, status: string, severity: string|null, ease_of_use: bool, created_at: string, reporter: array{name: string|null, email: string|null}, context: array<string, mixed>, screenshot: bool, duplicate_of: string|null, duplicates: int, assignee: array{id: int, name: string|null}|null, issue_url: string|null, triage_note: string|null}
 */
final readonly class ProblemReports
{
    /** Context fields a device may send, and their longest length. */
    public const CONTEXT = [
        'path' => 300, 'title' => 200, 'app_version' => 40, 'build' => 40, 'platform' => 40, 'os' => 60,
        'device' => 120, 'browser' => 300, 'viewport' => 20, 'locale' => 10, 'text_size' => 10, 'timezone' => 60,
    ];

    /** The most recent errors kept, and the longest message. */
    public const ERRORS = 5;

    public const ERROR_LENGTH = 300;

    /** How many ease-of-use issues the done-when counts. */
    public const TOP = 10;

    public function __construct(private ActiveRole $active, private AuditLogger $audit) {}

    /**
     * @param  array<string, mixed>  $context  From the device; only known fields are kept.
     */
    public function submit(User $user, string $surface, string $kind, string $body, array $context, ?UploadedFile $screenshot): ProblemReport
    {
        $uuid = (string) Str::uuid7();
        $kept = ['surface' => $surface];

        foreach (self::CONTEXT as $field => $max) {
            $value = $context[$field] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $kept[$field] = Str::limit(trim($value), $max, '');
            }
        }

        $errors = is_array($context['errors'] ?? null) ? array_values(array_filter($context['errors'], is_string(...))) : [];
        if ($errors !== []) {
            $kept['errors'] = array_map(static fn (string $e): string => Str::limit($e, self::ERROR_LENGTH, ''), array_slice($errors, -self::ERRORS));
        }

        // The role in use comes from REOS, so a device can't claim another.
        $membership = $this->active->for($user);
        if ($membership !== null) {
            $kept['role'] = $membership->role->value;
            $kept['organisation'] = ['id' => $membership->organisation->id, 'name' => $membership->organisation->name];
        }

        $path = null;
        if ($screenshot !== null) {
            $extension = strtolower($screenshot->guessExtension() ?? 'png');
            $path = 'problem-reports/'.$uuid.'.'.$extension;
            LessonFiles::disk()->putFileAs('problem-reports', $screenshot, $uuid.'.'.$extension);
            ScanStoredFile::upload(config()->string('reos.content.disk'), $path, 'problem_screenshot');
        }

        return ProblemReport::query()->create([
            'uuid' => $uuid,
            'user_id' => $user->id,
            'kind' => $kind,
            'body' => $body,
            'context' => $kept,
            'screenshot_path' => $path,
            'status' => 'new',
            'ease_of_use' => false,
        ]);
    }

    /**
     * The fix list: one day's reports (newest first), or every open one, plus
     * the done-when.
     *
     * @return array{day: string|null, status: string|null, reports: list<Row>, summary: array{open_blockers: int, new_today: int, open: int, ease: array{fixed: int, total: int}, top: list<array{id: string, body: string, status: string, count: int}>}}
     */
    public function board(?CarbonImmutable $day, ?string $status): array
    {
        $query = ProblemReport::query()->with(['user', 'assignee', 'duplicateOf'])->withCount('duplicates');

        if ($day !== null) {
            $query->whereBetween('created_at', [$day->startOfDay(), $day->endOfDay()]);
        }

        if ($status === 'open') {
            $query->whereNotIn('status', ProblemReport::CLOSED);
        } elseif ($status !== null) {
            $query->where('status', $status);
        }

        $reports = $query->orderByRaw("case severity when 'blocker' then 0 when 'major' then 1 when 'minor' then 2 else 3 end")
            ->latest()->latest('id')->limit(300)->get();

        return [
            'day' => $day?->toDateString(),
            'status' => $status,
            'reports' => array_values($reports->map(fn (ProblemReport $r): array => $this->row($r))->all()),
            'summary' => $this->summary(),
        ];
    }

    /**
     * The closed beta's done-when, as numbers.
     *
     * @return array{open_blockers: int, new_today: int, open: int, ease: array{fixed: int, total: int}, top: list<array{id: string, body: string, status: string, count: int}>}
     */
    public function summary(): array
    {
        // The ease-of-use issues most people hit: each report counts once,
        // with every report marked a duplicate of it.
        $top = ProblemReport::query()->where('ease_of_use', true)->where('status', '!=', 'duplicate')
            ->withCount('duplicates')->orderByDesc('duplicates_count')->orderBy('created_at')->orderBy('id')
            ->limit(self::TOP)->get();

        return [
            'open_blockers' => ProblemReport::query()->where('severity', 'blocker')->whereNotIn('status', ProblemReport::CLOSED)->count(),
            'new_today' => ProblemReport::query()->where('created_at', '>=', CarbonImmutable::now()->startOfDay())->count(),
            'open' => ProblemReport::query()->whereNotIn('status', ProblemReport::CLOSED)->count(),
            'ease' => ['fixed' => $top->where('status', 'fixed')->count(), 'total' => $top->count()],
            'top' => array_values($top->map(static fn (ProblemReport $r): array => [
                'id' => $r->uuid,
                'body' => Str::limit($r->body, 140),
                'status' => $r->status,
                'count' => 1 + self::count($r),
            ])->all()),
        ];
    }

    /**
     * @param  array{severity: string|null, status: string, ease_of_use: bool, duplicate_of: string|null, assignee_id: int|null, issue_url: string|null, triage_note: string|null}  $triage
     */
    public function triage(ProblemReport $report, array $triage, User $by): ProblemReport
    {
        $duplicateOf = $triage['duplicate_of'] === null ? null
            : ProblemReport::query()->where('uuid', $triage['duplicate_of'])->whereKeyNot($report->id)->value('id');
        $status = $triage['status'];
        $now = CarbonImmutable::now();
        $wasFixed = $report->fixed_at !== null;

        $report->forceFill([
            'severity' => $triage['severity'],
            'status' => $status === 'new' ? 'triaged' : $status,
            'ease_of_use' => $triage['ease_of_use'],
            'duplicate_of_id' => $status === 'duplicate' ? $duplicateOf : null,
            'assignee_id' => $triage['assignee_id'],
            'issue_url' => $triage['issue_url'],
            'triage_note' => $triage['triage_note'],
            'triaged_at' => $report->triaged_at ?? $now,
            'fixed_at' => $status === 'fixed' ? ($report->fixed_at ?? $now) : null,
        ])->save();

        $this->audit->record('problem_report.triaged', 'problem_report', $report->uuid, ['after' => [
            'status' => $report->status, 'severity' => $report->severity, 'ease_of_use' => $report->ease_of_use,
        ]], $by);

        if ($report->status === 'fixed' && ! $wasFixed) {
            $this->tellReporters($report);
        }

        return $report;
    }

    /**
     * The reporter, and everyone whose report was marked as the same
     * problem, hear it's fixed: once each, whatever triage says next.
     */
    private function tellReporters(ProblemReport $report): void
    {
        $reports = collect([$report])->concat($report->duplicates()->with('user')->get());

        foreach ($reports->unique('user_id') as $reported) {
            $reported->user->notify(ProblemFixed::for($reported));
        }
    }

    /** The screenshot, for the fix list; never public. */
    public function screenshot(ProblemReport $report): ?StreamedResponse
    {
        if ($report->screenshot_path === null || ! LessonFiles::disk()->exists($report->screenshot_path)) {
            return null;
        }

        return LessonFiles::disk()->response($report->screenshot_path, null, ['Cache-Control' => 'private, no-store']);
    }

    /** @return Row */
    private function row(ProblemReport $r): array
    {
        return [
            'id' => $r->uuid,
            'kind' => $r->kind,
            'body' => $r->body,
            'status' => $r->status,
            'severity' => $r->severity,
            'ease_of_use' => $r->ease_of_use,
            'created_at' => $r->created_at?->toIso8601String() ?? '',
            'reporter' => ['name' => $r->user->name, 'email' => $r->user->email],
            'context' => $r->context,
            'screenshot' => $r->screenshot_path !== null,
            'duplicate_of' => $r->duplicateOf?->uuid,
            'duplicates' => self::count($r),
            'assignee' => $r->assignee === null ? null : ['id' => $r->assignee->id, 'name' => $r->assignee->name],
            'issue_url' => $r->issue_url,
            'triage_note' => $r->triage_note,
        ];
    }

    /** Reports marked as duplicates of this one (from `withCount`). */
    private static function count(ProblemReport $r): int
    {
        $count = $r->getAttribute('duplicates_count');

        return is_numeric($count) ? (int) $count : 0;
    }
}
