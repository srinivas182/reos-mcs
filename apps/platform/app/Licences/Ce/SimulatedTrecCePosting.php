<?php

declare(strict_types=1);

namespace App\Licences\Ce;

use App\Licences\TrecLicenceLookup;
use App\Models\CeReport;
use App\Models\CeReportLine;
use Illuminate\Support\Str;

/**
 * TREC's CE Posting System, simulated (A18.2): a reference at once, and an
 * answer TREC would give. A line is rejected when its licence number isn't
 * a TREC number (six or seven digits), or when TREC's licence file shows
 * that licence as not active; otherwise accepted.
 */
final class SimulatedTrecCePosting implements TrecCePosting
{
    public function submit(CeReport $report): string
    {
        return 'SIM-'.strtoupper(Str::random(8));
    }

    /** @return array<int, array{accepted: bool, reason: string|null}> */
    public function status(CeReport $report): array
    {
        $out = [];

        foreach (CeReportLine::query()->where('ce_report_id', $report->id)->get() as $line) {
            $number = (string) $line->licence_number;
            $record = preg_match('/^\d{6,7}$/', $number) === 1 ? TrecLicenceLookup::record($number) : null;
            $out[$line->ce_completion_id] = match (true) {
                preg_match('/^\d{6,7}$/', $number) !== 1 => ['accepted' => false, 'reason' => self::line('ce.reports.trec.invalidLicence')],
                $record !== null && ! $record->active => ['accepted' => false, 'reason' => self::line('ce.reports.trec.inactiveLicence')],
                default => ['accepted' => true, 'reason' => null],
            };
        }

        return $out;
    }

    private static function line(string $key): string
    {
        $line = __($key);

        return is_string($line) ? $line : $key;
    }
}
