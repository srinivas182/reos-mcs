<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * An association event (A18.1b): online or in person, for CE when it has an approved course number.
 *
 * @property int $id
 * @property string $uuid
 * @property int $organisation_id
 * @property string $title
 * @property string|null $about
 * @property string $format online or in_person
 * @property Carbon $starts_at
 * @property int $minutes
 * @property string|null $place
 * @property string|null $join_url
 * @property int|null $capacity
 * @property string|null $ce_course_number
 * @property string|null $ce_hours Decimal, one place
 * @property string|null $ce_course_code The mandatory course it counts as, or null for an elective
 * @property string $status scheduled, done or cancelled
 * @property int|null $member_price_cents what members pay (C21.7); null is free
 * @property int|null $public_price_cents what anyone else pays; null is members only
 * @property int|null $product_id what checkout sells at the public price
 * @property int|null $member_product_id what checkout sells at the member price
 * @property int|null $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
final class AssociationEvent extends Model
{
    protected $fillable = ['uuid', 'organisation_id', 'title', 'about', 'format', 'starts_at', 'minutes', 'place', 'join_url', 'capacity', 'ce_course_number', 'ce_hours', 'ce_course_code', 'member_price_cents', 'public_price_cents', 'product_id', 'member_product_id', 'status', 'created_by'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'member_price_cents' => 'integer', 'public_price_cents' => 'integer'];
    }

    public function forCe(): bool
    {
        return $this->ce_course_number !== null && (float) $this->ce_hours > 0;
    }
}
