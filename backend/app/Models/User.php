<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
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