<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Meeting extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'scheduled_at',
        'location',
        'audience',
        'status',
        'late_after',
        'closes_after',
        'qr_token',
        'created_by',
        'closed_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'closed_at' => 'datetime',
        'late_after' => 'integer',
        'closes_after' => 'integer',
    ];

    /** The check-in secret stays out of every normal response. */
    protected $hidden = ['qr_token'];

    protected static function booted(): void
    {
        static::creating(function (self $meeting) {
            $meeting->qr_token ??= Str::random(40);
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(MeetingAttendance::class);
    }

    public function attendanceFor(int $userId): ?MeetingAttendance
    {
        return $this->attendances->firstWhere('user_id', $userId)
            ?? $this->attendances()->where('user_id', $userId)->first();
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /** Until this moment a scan counts as On time. */
    public function onTimeUntil(): Carbon
    {
        return $this->scheduled_at->copy()->addMinutes((int) $this->late_after);
    }

    /** After this moment the scanner stops accepting anything, on its own. */
    public function closesAt(): Carbon
    {
        return $this->scheduled_at->copy()->addMinutes((int) $this->closes_after);
    }

    /**
     * Is the scanner still taking codes? Both have to hold: somebody left the
     * register open, and the session's own window has not run out yet.
     */
    public function acceptingScans(): bool
    {
        return $this->isOpen() && now()->lessThan($this->closesAt());
    }

    /** What a scan happening right now would be recorded as. */
    public function statusForScan(): string
    {
        return now()->lessThan($this->onTimeUntil()) ? 'present' : 'late';
    }

    /** Where in the window we are: early | on_time | late | closed. */
    public function windowState(): string
    {
        if (now()->greaterThanOrEqualTo($this->closesAt())) {
            return 'closed';
        }

        if (now()->lessThan($this->scheduled_at)) {
            return 'early';
        }

        return now()->lessThan($this->onTimeUntil()) ? 'on_time' : 'late';
    }

    /**
     * Everything the screens need in order to show the window and count it
     * down. `server_now` travels with it so a device with a wrong clock still
     * counts down against the server's idea of the time rather than its own.
     */
    public function scanWindow(): array
    {
        return [
            'state' => $this->windowState(),
            'accepts_scans' => $this->acceptingScans(),
            'on_time_until' => $this->onTimeUntil()->toIso8601String(),
            'closes_at' => $this->closesAt()->toIso8601String(),
            'server_now' => now()->toIso8601String(),
        ];
    }

    /** Everybody expected to be at this meeting. */
    public function eligibleUsers()
    {
        $query = User::query()->where(function ($q) {
            // Pending / rejected accounts cannot sign in, so they cannot attend.
            $q->where('approval_status', 'approved')->orWhereNull('approval_status');
        });

        if ($this->audience === 'students') {
            $query->where('role', 'student');
        } elseif ($this->audience === 'leaders') {
            $query->whereIn('role', ['leader', 'admin']);
        }

        return $query->orderBy('name')->get();
    }

    /** Counts per status, including people with no record at all. */
    public function stats(): array
    {
        $expected = $this->eligibleUsers()->count();
        $counts = $this->attendances()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $present = (int) ($counts['present'] ?? 0);
        $late = (int) ($counts['late'] ?? 0);
        $excused = (int) ($counts['excused'] ?? 0);
        $recorded = array_sum($counts);

        return [
            'expected' => $expected,
            'present' => $present,
            'late' => $late,
            'excused' => $excused,
            // Anybody without a row is, by definition, absent.
            'absent' => max(0, $expected - $present - $late - $excused),
            'recorded' => $recorded,
            'attended' => $present + $late,
        ];
    }

    /** The URL the QR code points at (uses the current request host). */
    public function checkInUrl(): string
    {
        return url('/checkin/'.$this->qr_token);
    }
}
