<?php

declare(strict_types=1);

namespace App\Licences\Ce;

use App\Models\CeReport;

/**
 * Posting CE completions to TREC and reading TREC's answer (A18.2, ADR 0090).
 * The simulator answers at once; TREC's CE Posting System access for
 * schools is on the register (`trec-ce-reporting`).
 */
interface TrecCePosting
{
    /** Submits the report's lines; returns TREC's reference. */
    public function submit(CeReport $report): string;

    /**
     * TREC's answer per line: accepted, or rejected with the reason. Null while TREC hasn't answered.
     *
     * @return array<int, array{accepted: bool, reason: string|null}>|null keyed by completion id
     */
    public function status(CeReport $report): ?array;
}
