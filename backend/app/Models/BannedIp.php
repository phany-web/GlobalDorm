<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BannedIp extends Model
{
    use HasFactory;

    protected $table = 'banned_ips';

    protected $fillable = [
        'ip_address',
        'reason',
        'attack_type',
        'strike_count',
        'banned_until',
        'banned_by',
        'is_active',
    ];

    protected $casts = [
        'strike_count' => 'integer',
        'is_active' => 'boolean',
        'banned_until' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
