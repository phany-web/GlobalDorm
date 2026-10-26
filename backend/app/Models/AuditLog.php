<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'user_name',
        'user_email',
        'role',
        'action',
        'category',
        'severity',
        'description',
        'ip_address',
        'user_agent',
        'method',
        'url',
        'status',
        'status_code',
        'is_attack',
        'attack_type',
        'attack_vector',
        'attack_payload',
        'attack_explanation',
        'mitigation',
        'metadata',
    ];

    protected $casts = [
        'is_attack' => 'boolean',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
