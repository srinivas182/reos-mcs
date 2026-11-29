<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * One backup or restore drill and how it went (B19.3, ADR 0099).
 *
 * @property int $id
 * @property string $kind database, files or drill
 * @property bool $ok
 * @property Carbon $started_at
 * @property Carbon $finished_at
 * @property int|null $size_bytes
 * @property string|null $location
 * @property array<string, mixed>|null $detail
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class BackupRun extends Model
{
    public const KINDS = ['database', 'files', 'drill'];

    protected $fillable = ['kind', 'ok', 'started_at', 'finished_at', 'size_bytes', 'location', 'detail'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['ok' => 'boolean', 'started_at' => 'datetime', 'finished_at' => 'datetime', 'size_bytes' => 'integer', 'detail' => 'array'];
    }

    /** The newest successful run of a kind, or null. */
    public static function lastGood(string $kind): ?self
    {
        return self::query()->where('kind', $kind)->where('ok', true)->latest('finished_at')->latest('id')->first();
    }
}
