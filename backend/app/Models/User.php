<?php

namespace App\Models;

use App\Support\RouteCodes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_LEADER = 'leader';
    public const ROLE_STUDENT = 'student';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'photo',
        'google_id',
        'approval_status',
        'approved_at',
        'approved_by',
        'is_suspended',
        'suspended_until',
        'suspended_reason',
        'suspended_at',
        'suspended_by',
    ];

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN], true);
    }

    public function isLeader(): bool
    {
        return $this->role === self::ROLE_LEADER;
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    public function isSuspended(): bool
    {
        if (!$this->is_suspended) {
            return false;
        }

        // If suspension expiration time has passed, automatically lift the suspension
        if ($this->suspended_until && now()->greaterThanOrEqualTo($this->suspended_until)) {
            $this->update([
                'is_suspended' => false,
                'suspended_until' => null,
                'suspended_reason' => null,
                'suspended_at' => null,
                'suspended_by' => null,
            ]);
            return false;
        }

        return true;
    }

    public function suspender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suspended_by');
    }

    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
        // The attendance code identifies somebody in person, so it must never
        // ride along in a list of users. It is handed out one at a time by
        // MeetingController::myCode() instead.
        'check_in_token',
        'dynamic_check_in_token',
    ];

    /** Always sent to the SPA so it can label Google accounts. */
    protected $appends = ['uses_google'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'approved_at' => 'datetime',
            'is_suspended' => 'boolean',
            'suspended_until' => 'datetime',
            'suspended_at' => 'datetime',
            'qr_latitude' => 'float',
            'qr_longitude' => 'float',
            'qr_generated_at' => 'datetime',
        ];
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    /**
     * False for accounts created through "Continue with Google",
     * which have no local password.
     */
    public function hasPassword(): bool
    {
        return !empty($this->password);
    }

    /**
     * True when the user signed up / signs in with Google.
     */
    public function usesGoogle(): bool
    {
        return !empty($this->google_id);
    }

    /**
     * Serialised as `uses_google` (the raw google_id stays hidden).
     */
    public function getUsesGoogleAttribute(): bool
    {
        return $this->usesGoogle();
    }

    /*
    |--------------------------------------------------------------------------
    | Attendance QR code
    |--------------------------------------------------------------------------
    | Each person carries their own code, which the office scans at a meeting.
    | It belongs to the person rather than to one session, so the same code
    | works month after month and can be printed onto a card that still works
    | with no signal in the hall.
    |
    | Staff confirm who they are looking at from the photo and name that come
    | back with the scan, and a code that has leaked can be replaced at any
    | time - which kills the old one immediately.
    */

    /** This person's code, minted the first time it is asked for. */
    public function checkInToken(): string
    {
        if (empty($this->check_in_token)) {
            $this->newCheckInToken();
        }

        return $this->check_in_token;
    }

    /** Replace the code; the previous one stops working straight away. */
    public function newCheckInToken(): string
    {
        do {
            $token = Str::random(40);
        } while (static::where('check_in_token', $token)->exists());

        // forceFill rather than fill: the code is deliberately not mass
        // assignable, so no request payload can ever set somebody's identity.
        $this->forceFill(['check_in_token' => $token])->save();

        return $token;
    }

    /**
     * The URL the QR code carries. Encoding a URL rather than the bare code
     * means a phone's own camera app can open it too, which matters because
     * browsers refuse camera access on anything but a secure origin - and the
     * URL is the scrambled one, because that is where the page answers
     * (app/Support/RouteCodes.php).
     */
    public function checkInUrl(?string $token = null): string
    {
        return url(RouteCodes::path('/scan/'.($token ?: $this->checkInToken())));
    }

    /**
     * Mint a short-lived dynamic check-in token tagged with the student's GPS coordinates.
     * Prevents sharing screenshots or proxy scanning.
     */
    public function generateDynamicCheckInToken(?float $lat = null, ?float $lng = null): string
    {
        $token = 'dyn_' . Str::random(36);

        $this->forceFill([
            'dynamic_check_in_token' => $token,
            'qr_latitude' => $lat,
            'qr_longitude' => $lng,
            'qr_generated_at' => now(),
        ])->save();

        return $token;
    }

    /**
     * Invalidate the dynamic token immediately after being scanned (single-use).
     */
    public function invalidateDynamicCheckInToken(): void
    {
        $this->forceFill([
            'dynamic_check_in_token' => null,
        ])->save();
    }

    /**
     * The shape the SPA receives after login / register / me / profile update.
     * Role-specific data (student record, leader floors) is attached here so
     * every endpoint returns an identical payload.
     */
    public function toAuthArray(): array
    {
        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'phone' => $this->phone,
            'photo' => $this->photo,
            'approval_status' => $this->approval_status,
            'approved_at' => $this->approved_at,
            // Two flags the SPA cannot work out on its own: whether the account
            // came in through Google, and whether there is a local password to
            // confirm before it is replaced. `google_id` itself stays hidden.
            'uses_google' => $this->usesGoogle(),
            'has_password' => $this->hasPassword(),
            'is_suspended' => (bool) $this->is_suspended,
            'suspended_until' => $this->suspended_until?->toIso8601String(),
            'suspended_reason' => $this->suspended_reason,
        ];

        if ($this->role === 'student') {
            $student = $this->student()->with(['bed.room.floor.building.dorm'])->first();
            if ($student) {
                $data['student'] = $student;
            }
        }

        if ($this->role === 'leader') {
            $data['floors'] = $this->floors()->with(['building.dorm'])->get();
        }

        return $data;
    }

    /*
    |--------------------------------------------------------------------------
    | Admin approval
    |--------------------------------------------------------------------------
    | Self-registered students are created as "pending" and cannot sign in
    | until an admin confirms them.
    */

    public function isApproved(): bool
    {
        return $this->approval_status === 'approved';
    }

    public function isPending(): bool
    {
        return $this->approval_status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->approval_status === 'rejected';
    }

    /** The admin who approved / rejected this account. */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approve(?User $admin = null): void
    {
        $this->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $admin ? $admin->id : null,
        ]);
    }

    public function reject(?User $admin = null): void
    {
        $this->update([
            'approval_status' => 'rejected',
            'approved_at' => now(),
            'approved_by' => $admin ? $admin->id : null,
        ]);
    }

    public function floors(): BelongsToMany
    {
        return $this->belongsToMany(Floor::class, 'leader_floors');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }

    public function maintenanceAssigned(): HasMany
    {
        return $this->hasMany(MaintenanceRequest::class, 'assigned_to');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(Bill::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}