<?php

namespace App\Models;

use App\Services\BillingCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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
        // One rule per cost: {"monthly_rent": {"type": "amount", "value": 2}}.
        // A row saved before the discounts went cost by cost has none, and its
        // own type and value then mean every cost (see itemRules).
        'rules',
        'discount_note',
        'month',
        'year',
        'created_by',
    ];

    protected $casts = [
        'discount_value' => 'decimal:2',
        'rules' => 'array',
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

    /**
     * The rules of this discount: one per cost, keyed by the cost it belongs to.
     *
     * A row saved before the office could pick the costs carries no rules at
     * all, so the type and the value it was saved with are read as one rule over
     * every cost - which is exactly what they always meant.
     *
     * @return array<string, array{type: string, value: float, note: ?string}>
     */
    public function itemRules(): array
    {
        return BillingCalculator::normaliseRules($this->rules, [
            'type' => $this->discount_type,
            'value' => (float) $this->discount_value,
            'note' => $this->discount_note,
        ]);
    }

    public function hasValue(): bool
    {
        return $this->itemRules() !== [];
    }

    /** How the office reads it at a glance: "Rent $2.00, Electricity 10%". */
    public function label(): string
    {
        return BillingCalculator::rulesLabel($this->itemRules());
    }
}
