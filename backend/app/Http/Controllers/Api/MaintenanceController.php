<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceRequest;
use App\Models\Notification;
use App\Services\MediaStorage;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $query = MaintenanceRequest::with(['student.user', 'room.floor.building.dorm', 'bed', 'assignedTo']);
        $user = $request->user();

        // Students only ever see their own requests. Without this they were sent
        // every request in the dorm, along with the other students' details.
        if ($user->role === 'student') {
            $query->where('student_id', $user->student?->id);
        }

        // Leaders only see requests for the floors they manage - the same
        // scoping the leader dashboard already applies.
        if ($user->role === 'leader') {
            $floorIds = $user->floors()->pluck('floors.id');
            $query->whereHas('room.floor', fn ($q) => $q->whereIn('floors.id', $floorIds));
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $requests = $query->orderBy('created_at', 'desc')->get();
        return response()->json($requests);
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'priority' => 'nullable|in:low,normal,high,urgent',
            'photo' => 'nullable|file|max:10240|photo',
            'room_id' => 'nullable|exists:rooms,id',
            'bed_id' => 'nullable|exists:beds,id',
        ]);

        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            return response()->json(['message' => 'No student profile is linked to this account.'], 422);
        }

        // A student's room is taken from their own bed, never from the request,
        // so a request can never be filed against someone else's room. The
        // student form only posts title/description/priority/photo, and room_id
        // used to be required here - which made every submission fail with 422.
        $bed = $student->bed;
        $roomId = $user->role === 'student' ? $bed?->room_id : ($request->room_id ?? $bed?->room_id);
        $bedId = $user->role === 'student' ? $bed?->id : ($request->bed_id ?? $bed?->id);

        if (! $roomId) {
            return response()->json([
                'message' => 'You do not have a room assigned yet, so a request cannot be filed.',
            ], 422);
        }

        $data = [
            'student_id' => $student->id,
            'room_id' => $roomId,
            'bed_id' => $bedId,
            'title' => $request->title,
            'description' => $request->description,
            'priority' => $request->priority ?? 'normal',
            'status' => 'submitted',
        ];

        if ($request->hasFile('photo')) {
            $data['photo'] = MediaStorage::put($request->file('photo'), 'maintenance');
        }

        $maintenance = MaintenanceRequest::create($data);

        // Notify the leaders of the floor the room sits on.
        $floor = $maintenance->room?->floor;
        foreach ($floor ? $floor->leaders : [] as $leader) {
            Notification::create([
                'user_id' => $leader->id,
                'title' => 'New Maintenance Request',
                'message' => $student->full_name . ' submitted: ' . $request->title,
                'type' => 'maintenance_update',
            ]);
        }

        // ...and the admins as well.
        Notification::toAdmins(
            'New maintenance request',
            $student->full_name.' submitted: '.$request->title,
            'maintenance_update',
        );

        $maintenance->load(['student.user', 'room.floor.building.dorm', 'bed']);
        return response()->json($maintenance, 201);
    }

    public function show(MaintenanceRequest $maintenanceRequest)
    {
        $maintenanceRequest->load(['student.user', 'room.floor.building.dorm', 'bed', 'assignedTo']);
        return response()->json($maintenanceRequest);
    }

    public function update(Request $request, MaintenanceRequest $maintenanceRequest)
    {
        $user = $request->user();
        if ($user->role === 'student') {
            return response()->json(['message' => 'Unauthorized. Only staff can update maintenance status.'], 403);
        }

        $request->validate([
            'status' => 'sometimes|in:submitted,in_progress,fixed,rejected',
            'priority' => 'sometimes|in:low,normal,high,urgent',
            'assigned_to' => 'nullable|exists:users,id',
            'resolution_notes' => 'nullable|string',
        ]);

        $maintenanceRequest->update($request->all());

        if ($request->has('status') && in_array($request->status, ['fixed', 'rejected'])) {
            $maintenanceRequest->update(['resolved_at' => now()]);
        }

        // Notify student
        if ($maintenanceRequest->student?->user_id) {
            Notification::create([
                'user_id' => $maintenanceRequest->student->user_id,
                'title' => 'Maintenance Update',
                'message' => 'Your request "' . $maintenanceRequest->title . '" is now: ' . str_replace('_', ' ', $request->status ?? $maintenanceRequest->status),
                'type' => 'maintenance_update',
            ]);
        }

        $maintenanceRequest->load(['student.user', 'room.floor.building.dorm', 'bed', 'assignedTo']);
        return response()->json($maintenanceRequest);
    }

    public function destroy(Request $request, MaintenanceRequest $maintenanceRequest)
    {
        $user = $request->user();
        if ($user->role === 'student' && $maintenanceRequest->student_id !== $user->student?->id) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $maintenanceRequest->delete();
        return response()->json(['message' => 'Maintenance request deleted']);
    }
}