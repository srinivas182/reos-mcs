<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * CE a person completed (A5.2): a REOS course, another provider's, or a
 * commission meeting. The CE card counts it against the requirement.
 *
 * @property int $id
 * @property int $user_id
 * @property string $state_code
 * @property string $title
 * @property string|null $course_code The mandatory course it counts as, or null for an elective
 * @property string $hours Decimal, one place
 * @property string|null $provider
 * @property string $source `reos`, `other_provider` or `commission_meeting`
 * @property Carbon $completed_on
 * @property string|null $certificate_path The uploaded certificate (B10.3b), on the content disk
 * @property string|null $read_by `textract` or `simulator` when the certificate was read
 * @property int|null $course_id The REOS course behind a REOS completion (A11.2)
 * @property Carbon|null $confirmed_at When TREC's record showed the requirement met with this in the period (A11.2)
 * @property string|null $confirmed_by `trec-licence`
 * @property Carbon|null $created_at
 * @property-read User $user
 * @property-read Course|null $course
 * @property-read Collection<int, CeReportLine> $reportLines
 * @property Carbon|null $updated_at
 * @property string|null $licence_fix The licence number the school corrected after TREC rejected it (A18.2)
 * @property Carbon|null $fix_requested_at When the school asked the student to check their licence (A18.2)
 */
final class CeCompletion extends Model
{
    use SoftDeletes;

    public const SOURCES = ['reos', 'other_provider', 'commission_meeting', 'association_event'];

    protected $fillable = ['user_id', 'state_code', 'title', 'course_code', 'hours', 'provider', 'source', 'completed_on', 'course_id'];

    protected function casts(): array
    {
        return ['completed_on' => 'date', 'hours' => 'decimal:1', 'confirmed_at' => 'datetime', 'fix_requested_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<CeReportLine, $this> CE reports this completion went in (A11.3) */
    public function reportLines(): HasMany
    {
        return $this->hasMany(CeReportLine::class);
    }
}
