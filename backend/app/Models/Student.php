<?php

namespace App\Models;

use App\Services\BillingCalculator;
use App\Services\MediaStorage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'bed_id',
        'student_id',
        'full_name',
        'gender',
        'date_of_birth',
        'university',
        'faculty',
        'major',
        'year_of_study',
        'study_type',
        'workplace',
        'position',
        'vehicle_type',
        'vehicle_plate',
        'vehicle_model',
        'vehicle_photo_1',
        'vehicle_photo_2',
        'emergency_contact_name',
        'emergency_contact_phone',
        'check_in_date',
        'check_out_date',
        'status',
        // The student's comprehensive discount (see
        // BillingCalculator::story): none | amount | percent. It is the one
        // discount that follows the student into every month and that also
        // reaches the late fees and the arrears - the room-wide and individual
        // discounts are only good for one month and live in monthly_discounts.
        'discount_type',
        'discount_value',
        'discount_note',
        // The same discount cost by cost ({"monthly_rent": {"type": ...}}). When
        // it is empty the three columns above are read as one rule over every
        // cost, which is what a student saved before the change carries.
        'discount_rules',
    ];

    protected $casts = [
        'check_in_date' => 'date',
        'check_out_date' => 'date',
        'date_of_birth' => 'date',
        'discount_value' => 'decimal:2',
        'discount_rules' => 'array',
    ];

    /**
     * The comprehensive discount as rules, one per cost.
     *
     * @return array<string, array{type: string, value: float, note: ?string}>
     */
    public function itemRules(): array
    {
        return BillingCalculator::normaliseRules($this->discount_rules, [
            'type' => $this->discount_type,
            'value' => (float) $this->discount_value,
            'note' => $this->discount_note,
        ]);
    }

    /** True when the student carries the comprehensive discount. */
    public function hasDiscount(): bool
    {
        return $this->itemRules() !== [];
    }

    /** How the office reads it at a glance: "Rent $2.00, Electricity 10%". */
    public function discountLabel(): string
    {
        return BillingCalculator::rulesLabel($this->itemRules());
    }

    /** Always expose the computed age to the SPA. */
    protected $appends = ['age'];

    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth ? $this->date_of_birth->age : null;
    }

    /** True when the student registered a motorcycle or a bicycle. */
    public function hasVehicle(): bool
    {
        return in_array($this->vehicle_type, ['motorcycle', 'bicycle'], true);
    }

    public function getVehiclePhotosAttribute(): array
    {
        return array_values(array_filter([
            MediaStorage::url($this->vehicle_photo_1),
            MediaStorage::url($this->vehicle_photo_2),
        ]));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bed(): BelongsTo
    {
        return $this->belongsTo(Bed::class);
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    /** The month-only discounts this student was given (one row per month). */
    public function monthlyDiscounts(): HasMany
    {
        return $this->hasMany(MonthlyDiscount::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function maintenanceRequests(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}