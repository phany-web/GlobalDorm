<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bill extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'student_id',
        'bill_number',
        'title',
        'target_role',
        'month',
        'year',
        'monthly_rent',
        'electricity',
        'water',
        'internet',
        'cleaning_fee',
        'other_charges',
        'discounts',
        // The two halves of the discount line: the month-only discounts (the
        // room-wide and the individual one) and the student's comprehensive
        // one, which also reaches the late fees and the arrears.
        'month_discounts',
        'personal_discount',
        // The same discount cost by cost, as it was when the invoice was
        // written: [{"key": "monthly_rent", "label": "Rent", "amount": ...,
        // "off": ..., "net": ...}]. The three columns above are the totals of
        // it, so an invoice printed from either of them tells the same story.
        'discount_lines',
        'late_fees',
        'previous_balance',
        'amount_paid',
        'total_due',
        'remaining_balance',
        'status',
        'due_date',
        'notes',
    ];

    protected $casts = [
        'due_date' => 'date',
        'monthly_rent' => 'decimal:2',
        'electricity' => 'decimal:2',
        'water' => 'decimal:2',
        'internet' => 'decimal:2',
        'cleaning_fee' => 'decimal:2',
        'other_charges' => 'decimal:2',
        'discounts' => 'decimal:2',
        'month_discounts' => 'decimal:2',
        'personal_discount' => 'decimal:2',
        'discount_lines' => 'array',
        'late_fees' => 'decimal:2',
        'previous_balance' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'total_due' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * The discount of this invoice cost by cost, when it was written down.
     *
     * An invoice made before the discounts went cost by cost carries none of
     * these lines; the pages then fall back to the single "discounts" figure,
     * which is what those invoices always printed.
     *
     * @return array<int, array{key: string, label: string, amount: float, off: float, net: float}>
     */
    public function discountLines(): array
    {
        return array_values(array_filter((array) $this->discount_lines, 'is_array'));
    }
}