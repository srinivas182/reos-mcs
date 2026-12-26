<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Content\Scanning\FileScanner;
use App\Content\Scanning\ScanResult;
use App\Services\Audit\AuditLogger;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Virus-scans any other upload (S23.17, security review gap 7): policy
 * manuals, contracts for review, social media, provider ID photos and
 * photos, problem-report screenshots, whiteboard images and avatar samples.
 * Infected: the file is deleted, so links to it stop working, and the
 * deletion is audited. Scanner unavailable: tried again in a minute.
 *
 * Images RealPod re-encodes itself (brand logos, site media, brand kits)
 * carry nothing executable and are not scanned.
 */
final class ScanStoredFile implements ShouldQueue
{
    use Queueable;

    public int $tries = 30;

    public function __construct(public string $disk, public string $path, public string $kind) {}

    /** Queues the scan once the upload's own transaction has committed. */
    public static function upload(string $disk, string $path, string $kind): void
    {
        self::dispatch($disk, $path, $kind)->afterCommit();
    }

    public function handle(FileScanner $scanner, AuditLogger $audit): void
    {
        $disk = Storage::disk($this->disk);
        $stream = $disk->readStream($this->path);

        if ($stream === null) {
            return;
        }

        try {
            $result = $scanner->scan($stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        if ($result === ScanResult::Unavailable) {
            $this->release(60);

            return;
        }

        if ($result === ScanResult::Infected) {
            $disk->delete($this->path);
            $audit->record('upload.infected', 'file', $this->path, ['kind' => $this->kind]);
        }
    }
}
