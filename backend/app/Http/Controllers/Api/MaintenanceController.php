<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MaintenanceRequest;
use App\Models\Notification;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    public function index(Request $request)
    {
        $query = MaintenanceRequest::with(['student.user', 'room.floor.building.dorm', 'bed', 'assignedTo']);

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
            'photo' => 'nullable|image|max:5120',
            'room_id' => 'required|exists:rooms,id',
            'bed_id' => 'nullable|exists:beds,id',
        ]);

        $student = $request->user()->student;

        $data = [
            'student_id' => $student->id,
            'room_id' => $request->room_id,
            'bed_id' => $request->bed_id,
            'title' => $request->title,
            'description' => $request->description,
            'priority' => $request->priority ?? 'normal',
            'status' => 'submitted',
        ];

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('maintenance', 'public');
        }

        $maintenance = MaintenanceRequest::create($data);

        // Notify leaders of the floor
        $floor = $maintenance->room->floor;
        foreach ($floor->leaders as $leader) {
            Notification::create([
                'user_id' => $leader->id,
                'title' => 'New Maintenance Request',
                'message' => $student->full_name . ' submitted: ' . $request->title,
                'type' => 'maintenance_update',
            ]);
        }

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
        Notification::create([
            'user_id' => $maintenanceRequest->student->user_id,
            'title' => 'Maintenance Update',
            'message' => 'Your request "' . $maintenanceRequest->title . '" is now: ' . str_replace('_', ' ', $request->status ?? $maintenanceRequest->status),
            'type' => 'maintenance_update',
        ]);

        $maintenanceRequest->load(['student.user', 'room.floor.building.dorm', 'bed', 'assignedTo']);
        return response()->json($maintenanceRequest);
    }

    public function destroy(MaintenanceRequest $maintenanceRequest)
    {
        $maintenanceRequest->delete();
        return response()->json(['message' => 'Maintenance request deleted']);
    }
}