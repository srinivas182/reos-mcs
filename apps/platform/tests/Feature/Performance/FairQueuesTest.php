<?php

declare(strict_types=1);

use App\Jobs\ImportContactsCsv;
use App\Jobs\ReviewContract;
use App\Monitoring\PlatformOverview;
use App\Notifications\Centre\NotificationKind;
use App\Notifications\PrivacyDeadlinesDue;
use App\Queue\FairlyQueued;
use App\Queue\FairPerTenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

/* Queue lanes and fair shares per tenant (A19.1, ADR 0096). */

it('puts urgent messages first and broadcasts last', function () {
    expect(NotificationKind::NewDevice->lane())->toBe('urgent')
        ->and(NotificationKind::PaymentFailed->lane())->toBe('urgent')
        ->and(NotificationKind::Announcement->lane())->toBe('bulk')
        ->and(NotificationKind::WeeklyReport->lane())->toBe('bulk')
        ->and(NotificationKind::Message->lane())->toBe('default');

    $notice = new PrivacyDeadlinesDue(1, 0);
    expect($notice->viaQueues())->toHaveKeys(['database', 'mail'])
        ->and(array_unique(array_values($notice->viaQueues())))->toBe(['default']);
    expect(PlatformOverview::QUEUES[0])->toBe('urgent')
        ->and(PlatformOverview::QUEUES[array_key_last(PlatformOverview::QUEUES)])->toBe('bulk');
});

it('lets each tenant run its share of heavy jobs a minute, then waits its turn', function () {
    RateLimiter::clear('fair-queue:org:7');
    RateLimiter::clear('fair-queue:org:8');
    $job = fn (string $key) => new class($key) implements FairlyQueued
    {
        public ?int $released = null;

        public function __construct(private string $key) {}

        public function fairKey(): string
        {
            return $this->key;
        }

        public function release(int $delay): void
        {
            $this->released = $delay;
        }
    };
    $ran = 0;
    $middleware = new FairPerTenant('org:7', 2);

    foreach (range(1, 3) as $i) {
        $middleware->handle($job('org:7'), function () use (&$ran): void {
            $ran++;
        });
    }
    $third = $job('org:7');
    $middleware->handle($third, function () use (&$ran): void {
        $ran++;
    });

    expect($ran)->toBe(2)->and($third->released)->toBeGreaterThan(0);

    // Another tenant isn't held back.
    (new FairPerTenant('org:8', 2))->handle($job('org:8'), function () use (&$ran): void {
        $ran++;
    });
    expect($ran)->toBe(3);
});

it('applies the fair share to imports and contract reviews', function () {
    expect((new ImportContactsCsv(1))->middleware()[0])->toBeInstanceOf(FairPerTenant::class)
        ->and((new ReviewContract(1))->middleware()[0])->toBeInstanceOf(FairPerTenant::class)
        ->and((new ImportContactsCsv(1))->maxExceptions)->toBe(3);
});
