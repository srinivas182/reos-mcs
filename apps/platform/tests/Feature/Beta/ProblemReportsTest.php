<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\Models\ProblemReport;
use App\Models\User;
use App\Notifications\Centre\NotificationKind;
use App\Notifications\ProblemFixed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

uses(RefreshDatabase::class);

/* "Report a problem" on web and phone, and the beta fix list (B19.4, ADR 0100). */

beforeEach(function () {
    config(['reos.content.disk' => 'local']);
    Storage::fake('local');
    $this->james = User::factory()->withRole(Role::Agent)->create(['name' => 'James Miller']);
    $this->ops = User::factory()->superAdmin()->create(['name' => 'Ops Srini']);
});

function problemReport(array $overrides = []): ProblemReport
{
    $report = new ProblemReport;
    $report->forceFill([
        'uuid' => (string) Str::uuid7(), 'user_id' => User::query()->first()?->id, 'kind' => 'broken', 'body' => 'It broke.', 'context' => ['surface' => 'web'], 'status' => 'new', ...$overrides,
    ])->save();

    return $report;
}

describe('reporting', function () {
    it('takes a report from the web with where it happened, and the role from RealPod, not the page', function () {
        $this->actingAs($this->james)->post('/problem-reports', [
            'kind' => 'broken',
            'body' => 'Send for signature does nothing on Oak Street.',
            'screenshot' => UploadedFile::fake()->image('deal.png', 800, 600),
            'context' => [
                'path' => '/deals/42',
                'browser' => 'Mozilla/5.0 Safari/17.4',
                'locale' => 'en',
                'text_size' => 'standard',
                'role' => 'super_admin',
                'secret' => 'not kept',
                'errors' => ['E1', 'E2', 'E3', 'E4', 'E5', 'E6', str_repeat('x', 900)],
            ],
        ])->assertRedirect()->assertInertiaFlash('toast.message', 'Thanks. Your report reached the RealPod team.');

        $report = ProblemReport::query()->sole();
        expect($report->user_id)->toBe($this->james->id)
            ->and($report->status)->toBe('new')
            ->and($report->context['surface'])->toBe('web')
            ->and($report->context['path'])->toBe('/deals/42')
            ->and($report->context['role'])->toBe('agent')
            ->and($report->context)->not->toHaveKey('secret')
            ->and($report->context['errors'])->toHaveCount(5)
            ->and(mb_strlen($report->context['errors'][4]))->toBe(300);
        Storage::disk('local')->assertExists($report->screenshot_path);
    });

    it('takes a report from the phone through the API', function () {
        $this->actingAs($this->james, 'sanctum')->postJson('/api/v1/problem-reports', [
            'kind' => 'hard',
            'body' => 'I couldn’t find where to change my exam date.',
            'context' => ['path' => '/licence-journey', 'app_version' => '0.19.0', 'build' => '412', 'platform' => 'ios', 'os' => 'iOS 19.1', 'device' => 'iPhone 16', 'locale' => 'es', 'text_size' => 'largest'],
        ])->assertCreated()->assertJsonPath('data.kind', 'hard')->assertJsonPath('data.status', 'new');

        expect(ProblemReport::query()->sole()->context)->toMatchArray(['surface' => 'phone', 'device' => 'iPhone 16', 'text_size' => 'largest']);
    });

    it('refuses empty reports, other kinds, files that aren’t images, and visitors', function () {
        $this->actingAs($this->james)->post('/problem-reports', ['kind' => 'rant', 'body' => ''])->assertSessionHasErrors(['kind', 'body']);
        $this->actingAs($this->james)->post('/problem-reports', [
            'kind' => 'broken', 'body' => 'See file', 'screenshot' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('screenshot');
        auth()->logout();
        $this->post('/problem-reports', ['kind' => 'broken', 'body' => 'Hello there'])->assertRedirect('/login');
        $this->postJson('/api/v1/problem-reports', ['kind' => 'broken', 'body' => 'Hello there'])->assertUnauthorized();

        expect(ProblemReport::query()->count())->toBe(0);
    });
});

describe('the fix list', function () {
    it('shows open reports worst first, with the done-when', function () {
        $minor = problemReport(['severity' => 'minor', 'status' => 'triaged']);
        $blocker = problemReport(['severity' => 'blocker', 'status' => 'fixing']);
        problemReport(['status' => 'fixed']);
        $ease = problemReport(['ease_of_use' => true, 'status' => 'triaged', 'body' => 'Hard to find the exam date']);
        problemReport(['status' => 'duplicate', 'duplicate_of_id' => $ease->id]);

        $this->actingAs($this->ops)->get('/admin/beta')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('admin/beta/index')
            ->where('status', 'open')
            // Fixed and duplicate reports are done with.
            ->has('reports', 3)
            ->where('reports.0.id', $blocker->uuid)
            ->where('reports.1.id', $minor->uuid)
            ->where('summary.open_blockers', 1)
            ->where('summary.ease', ['fixed' => 0, 'total' => 1])
            ->where('summary.top.0.count', 2)
            ->where('assignees.0.name', 'Ops Srini'));
    });

    it('triages: severity, ease of use, an assignee, a duplicate, and fixed', function () {
        $first = problemReport();
        $again = problemReport();

        $this->actingAs($this->ops)->patch("/admin/beta/{$first->uuid}", [
            'severity' => 'blocker', 'status' => 'new', 'ease_of_use' => true, 'assignee_id' => $this->ops->id, 'issue_url' => 'https://github.com/srinivas182/reos-mcs/issues/412', 'triage_note' => 'Envelope id lost on retry.',
        ])->assertRedirect();
        $first->refresh();
        expect($first->status)->toBe('triaged')->and($first->triaged_at)->not->toBeNull()->and($first->assignee_id)->toBe($this->ops->id);

        $this->actingAs($this->ops)->patch("/admin/beta/{$again->uuid}", ['status' => 'duplicate', 'duplicate_of' => $first->uuid])->assertRedirect();
        expect($again->refresh()->duplicate_of_id)->toBe($first->id);

        $this->actingAs($this->ops)->patch("/admin/beta/{$first->uuid}", ['severity' => 'blocker', 'status' => 'fixed', 'ease_of_use' => true])->assertRedirect();
        expect($first->refresh()->fixed_at)->not->toBeNull();
        $this->actingAs($this->ops)->get('/admin/beta')->assertInertia(fn (Assert $page) => $page
            ->where('summary.open_blockers', 0)->where('summary.ease', ['fixed' => 1, 'total' => 1]));

        // A duplicate needs the report it repeats; an issue link must be https.
        $this->actingAs($this->ops)->patch("/admin/beta/{$again->uuid}", ['status' => 'duplicate', 'issue_url' => 'http://x.test'])->assertSessionHasErrors(['duplicate_of', 'issue_url']);
    });

    it('tells the reporter, and people who reported the same thing, once it’s fixed', function () {
        Notification::fake();
        $ana = User::factory()->withRole(Role::Candidate)->create(['locale' => 'es']);
        $first = problemReport(['user_id' => $this->james->id, 'body' => "The exam date   isn't on Today.", 'context' => ['surface' => 'web', 'path' => '/today']]);
        $same = problemReport(['user_id' => $ana->id, 'context' => ['surface' => 'phone', 'path' => '/today'], 'status' => 'duplicate', 'duplicate_of_id' => $first->id]);
        $alsoJames = problemReport(['user_id' => $this->james->id, 'status' => 'duplicate', 'duplicate_of_id' => $first->id]);

        $this->actingAs($this->ops)->patch("/admin/beta/{$first->uuid}", ['severity' => 'major', 'status' => 'triaged', 'triage_note' => 'Internal: Today query misses exams.'])->assertRedirect();
        Notification::assertNothingSent();

        $this->actingAs($this->ops)->patch("/admin/beta/{$first->uuid}", ['severity' => 'major', 'status' => 'fixed', 'triage_note' => 'Internal: Today query misses exams.'])->assertRedirect();

        // James once (his two reports are one problem), Ana once; their own words, never the team's note.
        Notification::assertSentToTimes($this->james, ProblemFixed::class, 1);
        Notification::assertSentTo($this->james, ProblemFixed::class, function (ProblemFixed $n) {
            $inbox = $n->inbox($this->james);

            return $inbox['body'] === "You told us: “The exam date isn't on Today.” Thank you for reporting it." && str_ends_with((string) $inbox['url'], '/today')
                && ! str_contains(json_encode($inbox), 'Internal');
        });
        Notification::assertSentTo($ana, ProblemFixed::class, fn (ProblemFixed $n) => $n->path === null && $n->appPath() === '/notifications');

        // Saving it again as fixed doesn't send it again.
        $this->actingAs($this->ops)->patch("/admin/beta/{$first->uuid}", ['severity' => 'major', 'status' => 'fixed'])->assertRedirect();
        Notification::assertSentToTimes($this->james, ProblemFixed::class, 1);
        expect(NotificationKind::ProblemFixed->group())->toBe('account')->and(NotificationKind::ProblemFixed->defaults())->toBe(['inbox', 'push']);
    });

    it('shows one day’s reports', function () {
        problemReport(['created_at' => now()->subDay()]);
        $today = problemReport();

        $this->actingAs($this->ops)->get('/admin/beta?day='.now()->toDateString())->assertInertia(fn (Assert $page) => $page
            ->where('day', now()->toDateString())->where('status', null)->has('reports', 1)->where('reports.0.id', $today->uuid));
    });

    it('opens a screenshot for staff only', function () {
        $this->actingAs($this->james)->post('/problem-reports', ['kind' => 'broken', 'body' => 'Look at this', 'screenshot' => UploadedFile::fake()->image('s.png')]);
        $report = ProblemReport::query()->sole();

        $this->actingAs($this->ops)->get("/admin/beta/{$report->uuid}/screenshot")->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->james)->get("/admin/beta/{$report->uuid}/screenshot")->assertForbidden();
        $this->actingAs($this->james)->get('/admin/beta')->assertForbidden();
        $this->actingAs($this->james)->patch("/admin/beta/{$report->uuid}", ['status' => 'fixed'])->assertForbidden();
    });
});
