<?php

namespace App\Models;

use App\Support\RouteCodes;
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
        'latitude',
        'longitude',
        'radius_meters',
        'require_location',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'closed_at' => 'datetime',
        'late_after' => 'integer',
        'closes_after' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_meters' => 'integer',
        'require_location' => 'boolean',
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
     * Is the scanner still taking codes? An open meeting accepts scans.
     */
    public function acceptingScans(): bool
    {
        return $this->isOpen();
    }

    /** What a scan happening right now would be recorded as. */
    public function statusForScan(): string
    {
        return now()->lessThan($this->onTimeUntil()) ? 'present' : 'late';
    }

    /** Where in the window we are: early | on_time | late | closed. */
    public function windowState(): string
    {
        if (! $this->isOpen()) {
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
            $query->whereIn('role', ['leader', 'admin', 'super_admin']);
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

    /**
     * The URL the QR code points at (uses the current request host).
     *
     * Built through RouteCodes::path() rather than written as '/checkin/...':
     * the page answers on the app's own segment behind a scrambled word
     * (app/Support/RouteCodes.php), so the code has to be minted with the
     * address the browser will really find.
     */
    public function checkInUrl(): string
    {
        return url(RouteCodes::path('/checkin/'.$this->qr_token));
    }

    /** Check if coordinates are within the meeting's protected radius. */
    public function isWithinRange(?float $lat, ?float $lng): bool
    {
        if (! $this->require_location || ! $this->latitude || ! $this->longitude) {
            return true;
        }

        if ($lat === null || $lng === null) {
            return false;
        }

        return $this->distanceTo($lat, $lng) <= (int) $this->radius_meters;
    }

    /** Distance in meters between the meeting location and given coordinates (Haversine formula). */
    public function distanceTo(float $lat, float $lng): int
    {
        $earthRadius = 6371000; // in meters

        $latFrom = deg2rad((float) $this->latitude);
        $lonFrom = deg2rad((float) $this->longitude);
        $latTo = deg2rad($lat);
        $lonTo = deg2rad($lng);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) +
            cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));

        return (int) round($angle * $earthRadius);
    }
}
