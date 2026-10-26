<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Send the same notification to every administrator.
     *
     * Admins had no notifications of their own at all - a new registration or a
     * payment coming in never reached them.
     */
    public static function toAdmins(string $title, string $message, string $type = 'general'): void
    {
        foreach (User::whereIn('role', ['admin', 'super_admin'])->pluck('id') as $adminId) {
            static::create([
                'user_id' => $adminId,
                'title' => $title,
                'message' => $message,
                'type' => $type,
            ]);
        }
    }
}