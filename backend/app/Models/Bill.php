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
        'student_id',
        'bill_number',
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
        'late_fees' => 'decimal:2',
        'previous_balance' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'total_due' => 'decimal:2',
        'remaining_balance' => 'decimal:2',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}