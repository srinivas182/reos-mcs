<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Crm\CsvImports;
use App\Models\ContactImport;
use App\Queue\FairlyQueued;
use App\Queue\FairPerTenant;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Imports a mapped CSV of contacts (B8.3b), in the background. */
final class ImportContactsCsv implements FairlyQueued, ShouldQueue
{
    use Queueable;

    /** Three real attempts; waiting for a fair turn doesn't count (A19.1). */
    public int $maxExceptions = 3;

    public int $timeout = 600;

    public function __construct(public readonly int $importId)
    {
        $this->onQueue('connections');
    }

    public function retryUntil(): CarbonImmutable
    {
        return CarbonImmutable::now()->addHour();
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [FairPerTenant::for($this)];
    }

    public function fairKey(): string
    {
        $user = ContactImport::query()->whereKey($this->importId)->value('user_id');

        return 'user:'.(is_numeric($user) ? (int) $user : 0);
    }

    public function handle(CsvImports $imports): void
    {
        $imports->run($this->importId);
    }

    /** Out of attempts: the import shows as not imported instead of importing forever. */
    public function failed(?\Throwable $e): void
    {
        app(CsvImports::class)->failed($this->importId);
    }
}
