<?php

namespace App\Models;

use App\Services\BillingCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A discount that is only good for the month it was given for.
 *
 * Two of the three discounts the office can give live here, because both of
 * them expire with their month:
 *
 *   target = room    - the room-wide discount: every occupant's share of that
 *                      month's rent, water, electricity and other fees. A
 *                      percentage is each occupant's own share of it, while a
 *                      fixed amount is typed against the room's total for the
 *                      month and divided between the occupants.
 *   target = student - the individual discount: one student, on the same lines
 *                      of their own invoice for that month.
 *
 * Neither of them reaches the arrears or the late fees - the student's
 * comprehensive discount (students.discount_*) is the one that does.
 *
 * A row is deleted when the office takes the discount away, and the unique key
 * on (target holder, month, year) keeps one discount per person and month. A
 * month that was never discounted therefore simply has no row, which is why a
 * discount for one month can never leak into another one.
 */
class MonthlyDiscount extends Model
{
    use HasFactory;

    /** One student's own discount, for one month. */
    public const TARGET_STUDENT = 'student';

    /** The whole room's discount, for one month. */
    public const TARGET_ROOM = 'room';

    protected $fillable = [
        'target',
        'student_id',
        'room_id',
        'discount_type',
        'discount_value',
        'discount_note',
        'month',
        'year',
        'created_by',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'year' => 'integer',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /** The rows that belong to one month. */
    public function scopeForMonth(Builder $query, ?string $month, ?int $year): Builder
    {
        return $query->where('month', $month)->where('year', $year);
    }

    /** The month's discount of one room. */
    public function scopeForRoom(Builder $query, int $roomId): Builder
    {
        return $query->where('target', self::TARGET_ROOM)->where('room_id', $roomId);
    }

    /** The month's discount of one student. */
    public function scopeForStudent(Builder $query, int $studentId): Builder
    {
        return $query->where('target', self::TARGET_STUDENT)->where('student_id', $studentId);
    }

    /** True when the row really takes something off an invoice. */
    public function hasValue(): bool
    {
        return in_array($this->discount_type, ['amount', 'percent'], true)
            && (float) $this->discount_value > 0;
    }

    /** How the office reads it at a glance: "$5.00" or "10%". */
    public function label(): string
    {
        return BillingCalculator::label($this->discount_type, (float) $this->discount_value);
    }
}
