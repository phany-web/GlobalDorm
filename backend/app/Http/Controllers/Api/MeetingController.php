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
    private const STAFF = ['admin', 'leader'];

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
        $data = $request->validate(['token' => 'required|string']);

        $meeting = Meeting::where('qr_token', $data['token'])->first();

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

        $existing = MeetingAttendance::where('meeting_id', $meeting->id)
            ->where('user_id', $me->id)
            ->first();

        if ($existing && in_array($existing->status, ['present', 'late'], true)) {
            return response()->json([
                'message' => 'You are already checked in.',
                'already' => true,
                'status' => $existing->status,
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
            ],
        );

        return response()->json([
            'message' => $status === 'late'
                ? 'Checked in - you are marked late.'
                : 'Checked in on time. Thank you!',
            'already' => false,
            'status' => $status,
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
    public function myCode(Request $request)
    {
        $me = $request->user();

        return response()->json([
            'name' => $me->name,
            'token' => $me->checkInToken(),
            'url' => $me->checkInUrl(),
        ]);
    }

    /**
     * Replace the caller's code. Any card, screenshot or shared copy of the
     * old one stops working the moment this returns.
     */
    public function refreshMyCode(Request $request)
    {
        $me = $request->user();

        return response()->json([
            'message' => 'Your code has been replaced.',
            'name' => $me->name,
            'token' => $me->newCheckInToken(),
            'url' => $me->checkInUrl(),
        ]);
    }

    /**
     * Scan somebody in. The office points a camera at the person's own QR code
     * and this turns it into a Present (or Late) row, stamped with who did the
     * scanning.
     *
     * The person's name, role and photo come back with the result so whoever
     * is scanning can see they are looking at the right human being.
     */
    public function scan(Request $request)
    {
        $this->staffOnly($request);

        $data = $request->validate([
            'token' => 'required|string',
            'meeting_id' => 'nullable|integer',
        ]);

        $person = User::where('check_in_token', $this->codeFromScan($data['token']))->first();

        if (! $person) {
            return response()->json([
                'message' => 'That code is not recognised. It may have been replaced.',
            ], 404);
        }

        // The in-page scanner knows which meeting it is on. When the code was
        // opened by a phone's own camera app there is no such context, so the
        // meeting has to be worked out - or chosen.
        if (! empty($data['meeting_id'])) {
            $meeting = Meeting::find($data['meeting_id']);

            if (! $meeting) {
                return response()->json(['message' => 'That meeting no longer exists.'], 404);
            }
        } else {
            // Only registers whose window is genuinely still running. A meeting
            // still marked open whose 30 minutes have gone by must not be
            // offered here, or the scan would land on a dead session.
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
                // Two registers open at once: ask rather than guess, because
                // marking the wrong one is worse than one extra tap.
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

        $existing = MeetingAttendance::where('meeting_id', $meeting->id)
            ->where('user_id', $person->id)
            ->first();

        if ($existing && in_array($existing->status, ['present', 'late'], true)) {
            return response()->json([
                'message' => $person->name.' is already checked in.',
                'already' => true,
                'status' => $existing->status,
                'person' => $this->scanPerson($person),
                'meeting' => $this->summary($meeting, $request->user()),
            ]);
        }

        // Turning up overrides an earlier "absent" or "excused" by hand. On
        // time or Late follows from where we are in the window.
        $status = $meeting->statusForScan();

        MeetingAttendance::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $person->id],
            [
                'status' => $status,
                'checked_in_at' => now(),
                'method' => 'qr',
                'note' => null,
                'marked_by' => $request->user()->id,
            ],
        );

        return response()->json([
            'message' => $person->name.' is marked '.$status.'.',
            'already' => false,
            'status' => $status,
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
        abort_unless($request->user()->role === 'admin', 403, 'Only an administrator can do that.');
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

        if (preg_match('~/scan/([^/?#\s]+)~', $raw, $matches)) {
            return $matches[1];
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
            // Where the window stands right now, and when it shuts itself.
            'window' => $meeting->scanWindow(),
            'closed_at' => $meeting->closed_at,
            'creator' => $meeting->creator?->name,
            'my_attendance' => $mine ? [
                'status' => $mine->status,
                'checked_in_at' => $mine->checked_in_at,
                'method' => $mine->method,
                'note' => $mine->note,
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
            ];
        })->all();

        return $payload;
    }
}
