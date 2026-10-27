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
        // The identity card the student photographed at registration, and the
        // Facebook account the office can reach them on. Everything else on the
        // record is filled in from the profile page afterwards.
        'identity_card_number',
        'identity_card_front',
        'identity_card_back',
        'facebook',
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

    /** Always expose the computed age and the profile checklist to the SPA. */
    protected $appends = ['age', 'profile_completion'];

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

    /**
     * The parts of a student's own record, and whether each one is answered.
     *
     * Registration asks for an account, a phone number, a date of birth, the
     * person to call, the identity card and a Facebook account. The studies, the
     * vehicle and the workplace can be filled in from the profile page once the
     * office has let the student in, which is why they are still listed here.
     * This is the list both the profile page and the dashboard read to say what
     * is still missing.
     *
     * @return array<int, array{key: string, label: string, done: bool}>
     */
    public function profileChecklist(): array
    {
        return [
            [
                'key' => 'identity_card',
                'label' => 'Identity card number and both photos',
                'done' => filled($this->identity_card_number)
                    && filled($this->identity_card_front)
                    && filled($this->identity_card_back),
            ],
            [
                'key' => 'studies',
                'label' => 'University, major and year of study',
                'done' => filled($this->university) && filled($this->major) && filled($this->year_of_study),
            ],
            [
                'key' => 'emergency_contact',
                'label' => 'An emergency contact',
                'done' => filled($this->emergency_contact_name) && filled($this->emergency_contact_phone),
            ],
            [
                'key' => 'facebook',
                'label' => 'Your Facebook account',
                'done' => filled($this->facebook),
            ],
            [
                // A resident with no vehicle owes no picture of one; a resident
                // with a bike owes the gate both pictures.
                'key' => 'vehicle_photos',
                'label' => 'Photos of the vehicle you keep here',
                'done' => ! $this->hasVehicle()
                    || (filled($this->vehicle_photo_1) && filled($this->vehicle_photo_2)),
            ],
        ];
    }

    /**
     * How complete the record is, in the shape the pages read it:
     * `{ percent, complete, missing: [{ key, label }] }`.
     *
     * @return array{percent: int, complete: bool, missing: array<int, array{key: string, label: string}>}
     */
    public function getProfileCompletionAttribute(): array
    {
        $checklist = $this->profileChecklist();
        $missing = array_values(array_filter($checklist, fn (array $item) => ! $item['done']));
        $done = count($checklist) - count($missing);

        return [
            'percent' => (int) round($done / max(1, count($checklist)) * 100),
            'complete' => $missing === [],
            'missing' => array_map(
                fn (array $item) => ['key' => $item['key'], 'label' => $item['label']],
                $missing,
            ),
        ];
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