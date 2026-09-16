<?php

namespace App\Models;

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
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'google_id',
        // The attendance code identifies somebody in person, so it must never
        // ride along in a list of users. It is handed out one at a time by
        // MeetingController::myCode() instead.
        'check_in_token',
    ];

    /** Always sent to the SPA so it can label Google accounts. */
    protected $appends = ['uses_google'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'approved_at' => 'datetime',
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
     * browsers refuse camera access on anything but a secure origin.
     */
    public function checkInUrl(): string
    {
        return url('/scan/'.$this->checkInToken());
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
}