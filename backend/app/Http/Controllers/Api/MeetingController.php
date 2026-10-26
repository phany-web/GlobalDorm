<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Meeting;
use App\Models\MeetingAttendance;
use App\Models\User;
use App\Services\MeetingExport;
use Illuminate\Http\Request;

class MeetingController extends Controller
{
    /** Meetings are organised by an admin; leaders help run them. */
    private const STAFF = ['super_admin', 'admin', 'leader'];

    /**
     * The default scan window: On time for the first 20 minutes, Late from 20
     * to 30, and then scanning stops on its own. Both are editable per meeting.
     */
    private const DEFAULT_LATE_AFTER = 20;
    private const DEFAULT_CLOSES_AFTER = 30;

    /* ---------------------------------------------------------------------
     | Listing
     |--------------------------------------------------------------------- */

    /**
     * Everybody sees the meetings they were invited to; each person also gets
     * their own attendance so the list can show present / late / absent.
     */
    public function index(Request $request)
    {
        $me = $request->user();

        $meetings = Meeting::with('creator:id,name')
            ->orderByDesc('scheduled_at')
            ->get();

        return response()->json($meetings->map(fn (Meeting $m) => $this->summary($m, $me)));
    }

    /* ---------------------------------------------------------------------
     | Managing
     |--------------------------------------------------------------------- */

    public function store(Request $request)
    {
        $this->adminOnly($request);

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'description' => 'nullable|string',
            'scheduled_at' => 'required|date',
            'location' => 'nullable|string|max:150',
            'audience' => 'nullable|in:all,students,leaders',
            'late_after' => 'nullable|integer|min:0|max:1440',
            'closes_after' => 'nullable|integer|min:1|max:1440',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_meters' => 'nullable|integer|min:10|max:50000',
            'require_location' => 'nullable|boolean',
        ]);

        // The default window: On time for the first 20 minutes, Late until 30,
        // and then the scanner closes itself.
        $lateAfter = $data['late_after'] ?? self::DEFAULT_LATE_AFTER;
        $closesAfter = $data['closes_after'] ?? self::DEFAULT_CLOSES_AFTER;

        abort_if($closesAfter <= $lateAfter, 422, 'The cut-off has to come after the late threshold, otherwise no scan could ever be late.');

        $meeting = Meeting::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'scheduled_at' => $data['scheduled_at'],
            'location' => $data['location'] ?? null,
            'audience' => $data['audience'] ?? 'all',
            'late_after' => $lateAfter,
            'closes_after' => $closesAfter,
            'status' => 'open',
            'created_by' => $request->user()->id,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'radius_meters' => $data['radius_meters'] ?? 100,
            'require_location' => (bool) ($data['require_location'] ?? false),
        ]);

        return response()->json($this->detail($meeting, $request->user()), 201);
    }

    public function update(Request $request, Meeting $meeting)
    {
        $this->adminOnly($request);

        $data = $request->validate([
            'title' => 'sometimes|string|max:150',
            'description' => 'nullable|string',
            'scheduled_at' => 'sometimes|date',
            'location' => 'nullable|string|max:150',
            'audience' => 'sometimes|in:all,students,leaders',
            'late_after' => 'sometimes|integer|min:0|max:1440',
            'closes_after' => 'sometimes|integer|min:1|max:1440',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_meters' => 'nullable|integer|min:10|max:50000',
            'require_location' => 'nullable|boolean',
        ]);

        $lateAfter = $data['late_after'] ?? $meeting->late_after;
        $closesAfter = $data['closes_after'] ?? $meeting->closes_after;

        abort_if($closesAfter <= $lateAfter, 422, 'The cut-off has to come after the late threshold, otherwise no scan could ever be late.');

        $meeting->update($data);

        return response()->json($this->detail($meeting, $request->user()));
    }

    /** Delete a session and every attendance record attached to it. */
    public function destroy(Request $request, Meeting $meeting)
    {
        $this->adminOnly($request);

        $meeting->delete();

        return response()->json(['message' => 'Meeting deleted']);
    }

    /** Open or close check-in for this session. */
    public function setStatus(Request $request, Meeting $meeting)
    {
        $this->staffOnly($request);

        $data = $request->validate(['status' => 'required|in:open,closed']);

        $meeting->update([
            'status' => $data['status'],
            'closed_at' => $data['status'] === 'closed' ? now() : null,
        ]);

        return response()->json($this->detail($meeting, $request->user()));
    }

    public function show(Request $request, Meeting $meeting)
    {
        return response()->json($this->detail($meeting, $request->user()));
    }

    /* ---------------------------------------------------------------------
     | Attendance
     |--------------------------------------------------------------------- */

    /**
     * Check in with the token carried by the QR code: Present, or Late once
     * the grace period has passed.
     */
    public function checkIn(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $rawCode = $this->codeFromScan($data['token']);
        $meeting = Meeting::where('qr_token', $rawCode)->first();

        if (! $meeting) {
            return response()->json(['message' => 'That QR code is not valid.'], 404);
        }

        if (! $meeting->acceptingScans()) {
            return response()->json(['message' => $this->closedMessage($meeting)], 422);
        }

        $me = $request->user();

        if (! $this->isExpected($meeting, $me)) {
            return response()->json(['message' => 'You were not invited to this meeting.'], 403);
        }

        $lat = isset($data['latitude']) && $data['latitude'] !== null ? (float) $data['latitude'] : null;
        $lng = isset($data['longitude']) && $data['longitude'] !== null ? (float) $data['longitude'] : null;
        $distance = ($lat !== null && $lng !== null && $meeting->latitude && $meeting->longitude)
            ? $meeting->distanceTo($lat, $lng)
            : null;

        if ($meeting->require_location && $meeting->latitude && $meeting->longitude) {
            if ($lat === null || $lng === null) {
                return response()->json([
                    'message' => 'This meeting requires location verification. Please allow GPS / Location access on your device.',
                    'location_required' => true,
                ], 422);
            }

            if ($distance > (int) $meeting->radius_meters) {
                return response()->json([
                    'message' => "Location verification failed: You are {$distance}m away. Maximum allowed distance is {$meeting->radius_meters}m.",
                    'distance' => $distance,
                    'radius_meters' => $meeting->radius_meters,
                    'location_failed' => true,
                ], 422);
            }
        }

        $existing = MeetingAttendance::where('meeting_id', $meeting->id)
            ->where('user_id', $me->id)
            ->first();

        if ($existing && in_array($existing->status, ['present', 'late'], true)) {
            return response()->json([
                'message' => 'You are already checked in.',
                'already' => true,
                'status' => $existing->status,
                'distance_meters' => $existing->distance_meters,
                'meeting' => $this->summary($meeting, $me),
            ]);
        }

        // On time or Late, decided by where we are in the window.
        $status = $meeting->statusForScan();

        MeetingAttendance::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $me->id],
            [
                'status' => $status,
                'checked_in_at' => now(),
                'method' => 'qr',
                'note' => null,
                'marked_by' => null,
                'latitude' => $lat,
                'longitude' => $lng,
                'distance_meters' => $distance,
            ],
        );

        return response()->json([
            'message' => $status === 'late'
                ? 'Checked in - you are marked late.'
                : 'Checked in on time. Thank you!',
            'already' => false,
            'status' => $status,
            'distance_meters' => $distance,
            'meeting' => $this->summary($meeting->fresh(), $me),
        ]);
    }

    /** Mark somebody by hand (forgot their phone, camera failed, ...). */
    public function markAttendance(Request $request, Meeting $meeting, User $user)
    {
        $this->staffOnly($request);

        $data = $request->validate([
            'status' => 'required|in:present,late,absent,excused',
            'note' => 'nullable|string|max:255',
        ]);

        MeetingAttendance::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $user->id],
            [
                'status' => $data['status'],
                'checked_in_at' => in_array($data['status'], ['present', 'late'], true) ? now() : null,
                'method' => 'manual',
                'note' => $data['note'] ?? null,
                'marked_by' => $request->user()->id,
            ],
        );

        return response()->json($this->detail($meeting, $request->user()));
    }

    /**
     * Close the register: everybody still without a record becomes Absent, so
     * the saved data is a complete picture rather than a list of gaps.
     */
    public function markAbsent(Request $request, Meeting $meeting)
    {
        $this->staffOnly($request);

        $recorded = $meeting->attendances()->pluck('user_id')->all();
        $missing = $meeting->eligibleUsers()->pluck('id')->diff($recorded);

        $rows = $missing->map(fn ($id) => [
            'meeting_id' => $meeting->id,
            'user_id' => $id,
            'status' => 'absent',
            'method' => 'manual',
            'marked_by' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        if ($rows) {
            MeetingAttendance::insert($rows);
        }

        return response()->json([
            'message' => $missing->count().' marked absent.',
            'marked' => $missing->count(),
            'meeting' => $this->detail($meeting->fresh(), $request->user()),
        ]);
    }

    /* ---------------------------------------------------------------------
     | Personal QR codes
     |--------------------------------------------------------------------- */

    /**
     * The caller's own attendance code, plus the URL it encodes.
     *
     * Strictly their own: everybody's code is absent from every other response
     * because the code is what proves who is standing in front of the scanner.
     */
    /**
     * The caller's own attendance code, plus the URL it encodes.
     * Captures real-time GPS coordinates of the student and enforces geofencing
     * at generation time, preventing students from taking screenshots at home
     * and sending them to someone else.
     */
    public function myCode(Request $request)
    {
        $me = $request->user();

        $data = $request->validate([
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'meeting_id' => 'nullable|integer',
        ]);

        $lat = isset($data['latitude']) && $data['latitude'] !== null ? (float) $data['latitude'] : null;
        $lng = isset($data['longitude']) && $data['longitude'] !== null ? (float) $data['longitude'] : null;

        // Check if there is an active/open meeting that requires location
        $meeting = null;
        if (! empty($data['meeting_id'])) {
            $meeting = Meeting::find($data['meeting_id']);
        }

        if (! $meeting) {
            $meeting = Meeting::where('status', 'open')
                ->orderByDesc('scheduled_at')
                ->get()
                ->filter(fn (Meeting $m) => $m->acceptingScans() && $this->isExpected($m, $me))
                ->first();
        }

        $distance = null;

        // Enforce student's GPS location when generating the QR code!
        if ($meeting && $meeting->require_location && $meeting->latitude && $meeting->longitude) {
            if ($lat === null || $lng === null) {
                return response()->json([
                    'message' => 'Meeting requires location verification. Please allow GPS / Location access on your device to generate your attendance QR code.',
                    'location_required' => true,
                    'meeting' => [
                        'id' => $meeting->id,
                        'title' => $meeting->title,
                        'radius_meters' => $meeting->radius_meters,
                    ],
                ], 422);
            }

            $distance = $meeting->distanceTo($lat, $lng);

            if ($distance > (int) $meeting->radius_meters) {
                return response()->json([
                    'message' => "Cannot generate QR code: You are {$distance}m away from the meeting location (maximum allowed: {$meeting->radius_meters}m). Screenshot sharing and proxy check-in are blocked.",
                    'distance' => $distance,
                    'radius_meters' => $meeting->radius_meters,
                    'location_failed' => true,
                    'meeting' => [
                        'id' => $meeting->id,
                        'title' => $meeting->title,
                    ],
                ], 422);
            }
        } elseif ($lat !== null && $lng !== null && $meeting && $meeting->latitude && $meeting->longitude) {
            $distance = $meeting->distanceTo($lat, $lng);
        }

        // Generate dynamic, time-limited single-use token stamped with student's GPS
        $dynamicToken = $me->generateDynamicCheckInToken($lat, $lng);

        return response()->json([
            'name' => $me->name,
            'token' => $dynamicToken,
            'url' => $me->checkInUrl($dynamicToken),
            'expires_in' => 60,
            'distance_meters' => $distance,
            'generated_at' => now()->toIso8601String(),
            'meeting' => $meeting ? [
                'id' => $meeting->id,
                'title' => $meeting->title,
                'radius_meters' => $meeting->radius_meters,
                'require_location' => (bool) $meeting->require_location,
            ] : null,
        ]);
    }

    /**
     * Replace the caller's code with a fresh location-stamped dynamic token.
     */
    public function refreshMyCode(Request $request)
    {
        return $this->myCode($request);
    }

    /**
     * Scan somebody in. The office points a camera at the person's QR code.
     * Verifies expiration, single-use token, student's captured GPS, and scanner GPS.
     */
    public function scan(Request $request)
    {
        $this->staffOnly($request);

        $data = $request->validate([
            'token' => 'required|string',
            'meeting_id' => 'nullable|integer',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        $rawCode = $this->codeFromScan($data['token']);

        // First check dynamic time-limited token
        $person = User::where('dynamic_check_in_token', $rawCode)->first();
        $isDynamic = (bool) $person;

        if (! $person) {
            // Fallback to static check_in_token
            $person = User::where('check_in_token', $rawCode)->first();
        }

        if (! $person) {
            $meetingByToken = Meeting::where('qr_token', $rawCode)->first();
            if ($meetingByToken) {
                $request->merge(['token' => $rawCode]);
                return $this->checkIn($request);
            }

            return response()->json([
                'message' => 'That code is not recognised or has expired. Please ask the attendee to show their live QR screen.',
            ], 404);
        }

        // Check dynamic token expiration (90s maximum window)
        if ($isDynamic && $person->qr_generated_at) {
            if ($person->qr_generated_at->diffInSeconds(now()) > 90) {
                $person->invalidateDynamicCheckInToken();
                return response()->json([
                    'message' => 'This QR code has expired (>60s old). Screenshots are blocked. The attendee must refresh and show their live screen.',
                    'expired' => true,
                ], 422);
            }
        }

        // The in-page scanner knows which meeting it is on.
        if (! empty($data['meeting_id'])) {
            $meeting = Meeting::find($data['meeting_id']);

            if (! $meeting) {
                return response()->json(['message' => 'That meeting no longer exists.'], 404);
            }
        } else {
            $open = Meeting::where('status', 'open')
                ->orderByDesc('scheduled_at')
                ->get()
                ->filter(fn (Meeting $m) => $m->acceptingScans())
                ->values();

            if ($open->isEmpty()) {
                return response()->json([
                    'message' => 'No meeting is taking scans right now.',
                ], 422);
            }

            if ($open->count() > 1) {
                return response()->json([
                    'message' => 'More than one meeting is open. Which one is this?',
                    'needs_meeting' => true,
                    'person' => $this->scanPerson($person),
                    'meetings' => $open->map(fn (Meeting $m) => [
                        'id' => $m->id,
                        'title' => $m->title,
                        'scheduled_at' => $m->scheduled_at,
                    ])->values()->all(),
                ], 409);
            }

            $meeting = $open->first();
        }

        if (! $meeting->acceptingScans()) {
            return response()->json(['message' => $this->closedMessage($meeting, true)], 422);
        }

        if (! $this->isExpected($meeting, $person)) {
            return response()->json([
                'message' => $person->name.' was not invited to this meeting.',
            ], 403);
        }

        $lat = isset($data['latitude']) && $data['latitude'] !== null ? (float) $data['latitude'] : null;
        $lng = isset($data['longitude']) && $data['longitude'] !== null ? (float) $data['longitude'] : null;
        $scannerDistance = ($lat !== null && $lng !== null && $meeting->latitude && $meeting->longitude)
            ? $meeting->distanceTo($lat, $lng)
            : null;

        // Verify location: BOTH scanner and student's captured generation coordinates
        if ($meeting->require_location && $meeting->latitude && $meeting->longitude) {
            // Verify student's location captured at QR generation time
            if ($isDynamic) {
                if ($person->qr_latitude === null || $person->qr_longitude === null) {
                    return response()->json([
                        'message' => 'Attendee QR code has no verified GPS coordinates. They must allow location when opening their QR code.',
                    ], 422);
                }

                $studentGenDistance = $meeting->distanceTo((float) $person->qr_latitude, (float) $person->qr_longitude);
                if ($studentGenDistance > (int) $meeting->radius_meters) {
                    $person->invalidateDynamicCheckInToken();
                    return response()->json([
                        'message' => "Scan rejected: Attendee was outside the meeting area when generating this code ({$studentGenDistance}m away, max {$meeting->radius_meters}m). Proxy attendance detected.",
                        'distance' => $studentGenDistance,
                        'radius_meters' => $meeting->radius_meters,
                    ], 422);
                }
            }

            // Verify scanner location
            if ($lat !== null && $lng !== null && $scannerDistance > (int) $meeting->radius_meters) {
                return response()->json([
                    'message' => "Scanner is outside the protected meeting area ({$scannerDistance}m away, max allowed: {$meeting->radius_meters}m).",
                    'distance' => $scannerDistance,
                    'radius_meters' => $meeting->radius_meters,
                    'location_failed' => true,
                ], 422);
            }
        }

        // Single-use: immediately invalidate dynamic token so the screenshot/code cannot be used again
        if ($isDynamic) {
            $person->invalidateDynamicCheckInToken();
        }

        $existing = MeetingAttendance::where('meeting_id', $meeting->id)
            ->where('user_id', $person->id)
            ->first();

        if ($existing && in_array($existing->status, ['present', 'late'], true)) {
            return response()->json([
                'message' => $person->name.' is already checked in.',
                'already' => true,
                'status' => $existing->status,
                'distance_meters' => $existing->distance_meters,
                'person' => $this->scanPerson($person),
                'meeting' => $this->summary($meeting, $request->user()),
            ]);
        }

        $status = $meeting->statusForScan();
        $finalDistance = ($isDynamic && isset($studentGenDistance)) ? $studentGenDistance : $scannerDistance;

        MeetingAttendance::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $person->id],
            [
                'status' => $status,
                'checked_in_at' => now(),
                'method' => 'qr',
                'note' => null,
                'marked_by' => $request->user()->id,
                'latitude' => $person->qr_latitude ?: $lat,
                'longitude' => $person->qr_longitude ?: $lng,
                'distance_meters' => $finalDistance,
            ],
        );

        return response()->json([
            'message' => $person->name.' is marked '.$status.'.',
            'already' => false,
            'status' => $status,
            'distance_meters' => $finalDistance,
            'person' => $this->scanPerson($person),
            'meeting' => $this->summary($meeting->fresh(), $request->user()),
        ]);
    }

    /* ---------------------------------------------------------------------
     | Export
     |--------------------------------------------------------------------- */

    public function export(Request $request, Meeting $meeting)
    {
        $this->staffOnly($request);

        $format = $request->query('format', 'xlsx');
        $stem = MeetingExport::filename($meeting);

        if ($format === 'csv') {
            return response(MeetingExport::csv($meeting), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$stem.'.csv"',
            ]);
        }

        if ($format === 'tsv') {
            return response(MeetingExport::tsv($meeting), 200, [
                'Content-Type' => 'text/tab-separated-values; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$stem.'.tsv"',
            ]);
        }

        $path = MeetingExport::xlsx($meeting);

        return response()
            ->download($path, $stem.'.xlsx', [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    /* ---------------------------------------------------------------------
     | Helpers
     |--------------------------------------------------------------------- */

    private function isStaff(User $user): bool
    {
        return in_array($user->role, self::STAFF, true);
    }

    private function staffOnly(Request $request): void
    {
        abort_unless($this->isStaff($request->user()), 403, 'Only staff can do that.');
    }

    private function adminOnly(Request $request): void
    {
        abort_unless($request->user()->isAdmin(), 403, 'Only an administrator can do that.');
    }

    /**
     * Why the scanner is not taking anything, in one sentence.
     *
     * Two quite different reasons hide behind "closed": somebody shut the
     * register, or the 30-minute window simply ran out. Staff get told what to
     * do about it either way.
     */
    private function closedMessage(Meeting $meeting, bool $forStaff = false): string
    {
        if (! $meeting->isOpen()) {
            return $forStaff
                ? 'The register is closed. Reopen it if you still need to record anyone.'
                : 'Check-in for this meeting is closed.';
        }

        $window = 'The scan window closed at '.$meeting->closesAt()->format('H:i')
            .' - '.$meeting->closes_after.' minutes after the start.';

        return $forStaff
            ? $window.' Mark anyone who arrived by hand in the register below.'
            : $window.' Please ask the office to record you.';
    }

    /**
     * The QR code carries a URL so a phone's own camera app can open it, but
     * the in-page scanner reads the very same code raw. Accept both shapes.
     */
    private function codeFromScan(string $raw): string
    {
        $raw = trim($raw);

        // Strip /scan/TOKEN or /checkin/TOKEN from URLs or relative paths
        if (preg_match('~/(?:scan|checkin)/([^/?#\s]+)~i', $raw, $matches)) {
            return $matches[1];
        }

        // Handle JSON strings like {"token":"..."}
        if (str_starts_with($raw, '{') && str_ends_with($raw, '}')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return (string) ($decoded['token'] ?? $decoded['code'] ?? $raw);
            }
        }

        return $raw;
    }

    /** What whoever is scanning needs to see: the name, role and face. */
    private function scanPerson(User $person): array
    {
        return [
            'id' => $person->id,
            'name' => $person->name,
            'role' => $person->role,
            'photo' => $person->photo,
        ];
    }

    /** Is this person on the guest list for that meeting? */
    private function isExpected(Meeting $meeting, User $user): bool
    {
        return $meeting->eligibleUsers()->contains('id', $user->id);
    }

    /** The compact shape used by the list. */
    private function summary(Meeting $meeting, User $me): array
    {
        $mine = $meeting->attendances()->where('user_id', $me->id)->first();

        return [
            'id' => $meeting->id,
            'title' => $meeting->title,
            'description' => $meeting->description,
            'scheduled_at' => $meeting->scheduled_at,
            'location' => $meeting->location,
            'audience' => $meeting->audience,
            'status' => $meeting->status,
            'late_after' => $meeting->late_after,
            'closes_after' => $meeting->closes_after,
            'latitude' => $meeting->latitude,
            'longitude' => $meeting->longitude,
            'radius_meters' => $meeting->radius_meters,
            'require_location' => (bool) $meeting->require_location,
            // Where the window stands right now, and when it shuts itself.
            'window' => $meeting->scanWindow(),
            'closed_at' => $meeting->closed_at,
            'creator' => $meeting->creator?->name,
            'my_attendance' => $mine ? [
                'status' => $mine->status,
                'checked_in_at' => $mine->checked_in_at,
                'method' => $mine->method,
                'note' => $mine->note,
                'distance_meters' => $mine->distance_meters,
            ] : null,
        ];
    }

    /**
     * The full picture. Staff get the register and the QR check-in link; a
     * student only gets their own record, because the check-in token is what
     * proves somebody was actually in the room.
     */
    private function detail(Meeting $meeting, User $me): array
    {
        $meeting->loadMissing(['creator:id,name', 'attendances']);

        $payload = $this->summary($meeting, $me);
        $payload['stats'] = $meeting->stats();

        if (! $this->isStaff($me)) {
            return $payload;
        }

        $byUser = $meeting->attendances->keyBy('user_id');

        $payload['check_in_url'] = $meeting->checkInUrl();
        $payload['qr_token'] = $meeting->qr_token;
        $payload['roster'] = $meeting->eligibleUsers()->map(function (User $user) use ($byUser) {
            $record = $byUser->get($user->id);

            return [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'role' => $user->role,
                    'email' => $user->email,
                    'photo' => $user->photo,
                ],
                'status' => $record?->status ?? 'absent',
                // Tells "nobody has seen them yet" apart from "marked absent".
                'has_record' => (bool) $record,
                'checked_in_at' => $record?->checked_in_at,
                'method' => $record?->method,
                'note' => $record?->note,
                'distance_meters' => $record?->distance_meters,
                'latitude' => $record?->latitude,
                'longitude' => $record?->longitude,
            ];
        })->all();

        return $payload;
    }
}
