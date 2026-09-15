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
            'late_after' => 'nullable|integer|min:0|max:240',
        ]);

        $meeting = Meeting::create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'scheduled_at' => $data['scheduled_at'],
            'location' => $data['location'] ?? null,
            'audience' => $data['audience'] ?? 'all',
            'late_after' => $data['late_after'] ?? 15,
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
            'late_after' => 'sometimes|integer|min:0|max:240',
        ]);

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

        if (! $meeting->isOpen()) {
            return response()->json(['message' => 'Check-in for this meeting is closed.'], 422);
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

        $late = now()->greaterThan($meeting->lateThreshold());

        MeetingAttendance::updateOrCreate(
            ['meeting_id' => $meeting->id, 'user_id' => $me->id],
            [
                'status' => $late ? 'late' : 'present',
                'checked_in_at' => now(),
                'method' => 'qr',
                'note' => null,
                'marked_by' => null,
            ],
        );

        return response()->json([
            'message' => $late ? 'Checked in - you are marked late.' : 'Checked in. Thank you!',
            'already' => false,
            'status' => $late ? 'late' : 'present',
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
