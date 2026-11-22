<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A KHQR code the app issued, until Bakong confirms it was paid (or it expires). */
class KhqrRequest extends Model
{
    protected $fillable = [
        'bill_id',
        'user_id',
        'md5',
        'amount',
        'currency',
        'exchange_rate',
        'amount_usd',
        'status',
        'expires_at',
        'check_count',
        'last_checked_at',
        'last_message',
        'payment_id',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'exchange_rate' => 'decimal:4',
        'amount_usd' => 'decimal:2',
        'expires_at' => 'datetime',
        'last_checked_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
