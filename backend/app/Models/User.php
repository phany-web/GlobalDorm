<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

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