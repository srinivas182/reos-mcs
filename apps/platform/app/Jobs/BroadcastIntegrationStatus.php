<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\PushDevice;
use App\Notifications\Centre\Push\PushSenderFactory;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * A silent update to every signed-in phone (B18.2, ADR 0094): the tools
 * paused now. No title or sound; the app updates its list at once. Sent in
 * batches of 100, Expo's limit, on the default queue.
 */
final class BroadcastIntegrationStatus implements ShouldQueue
{
    use Queueable;

    private const BATCH = 100;

    /** @param  list<string>  $paused */
    public function __construct(public readonly array $paused)
    {
        $this->onQueue('default');
    }

    public function handle(PushSenderFactory $senders): void
    {
        $sender = $senders->make();

        if ($sender === null) {
            return;
        }

        PushDevice::query()->select(['id', 'token'])->chunkById(self::BATCH, function ($devices) use ($sender): void {
            $sender->send(array_values($devices->map(fn (PushDevice $d): array => [
                'to' => $d->token,
                'data' => ['kind' => 'integrations', 'paused' => $this->paused],
                '_contentAvailable' => true,
                'priority' => 'high',
                'ttl' => 300,
            ])->all()));
        });
    }
}
