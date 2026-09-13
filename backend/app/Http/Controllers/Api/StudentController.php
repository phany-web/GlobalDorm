<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Models\Bed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentController extends Controller
{
    public function index()
    {
        $students = Student::with(['user', 'bed.room.floor.building.dorm'])
            ->orderBy('created_at', 'desc')
            ->get();
        return response()->json($students);
    }

    /**
     * Students whose user account is still waiting for admin confirmation.
     * Oldest first - the admin works through this queue in order.
     */
    public function pending()
    {
        $students = Student::with(['user', 'bed.room.floor.building.dorm'])
            ->whereHas('user', fn ($query) => $query->where('approval_status', 'pending'))
            ->orderBy('created_at', 'asc')
            ->get();

        return response()->json([
            'data' => $students,
            'count' => $students->count(),
        ]);
    }

    /**
     * Confirm a self-registered student so they can sign in.
     */
    public function approve(Request $request, Student $student)
    {
        $student->user->approve($request->user());

        return response()->json([
            'message' => $student->user->name.' has been approved and can now sign in.',
            'data' => $student->fresh()->load(['user', 'bed.room.floor.building.dorm']),
        ]);
    }

    /**
     * Reject a self-registered student.
     */
    public function reject(Request $request, Student $student)
    {
        $student->user->reject($request->user());

        return response()->json([
            'message' => $student->user->name.' has been rejected.',
            'data' => $student->fresh()->load(['user', 'bed.room.floor.building.dorm']),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'phone' => 'nullable|string',
            'student_id' => 'required|string|unique:students',
            'full_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female',
            'university' => 'nullable|string',
            'faculty' => 'nullable|string',
            'major' => 'nullable|string',
            'year_of_study' => 'nullable|string',
            'study_type' => 'nullable|in:study,work,work_study',
            'workplace' => 'nullable|string',
            'position' => 'nullable|string',
            'bed_id' => 'nullable|exists:beds,id',
            'date_of_birth' => 'nullable|date',
            'vehicle_type' => 'nullable|in:none,motorcycle,bicycle',
            'vehicle_plate' => 'nullable|string|max:50',
            'vehicle_model' => 'nullable|string|max:255',
            'emergency_contact_name' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => 'student',
            'phone' => $request->phone,
        ]);

        $student = Student::create([
            'user_id' => $user->id,
            'student_id' => $request->student_id,
            'full_name' => $request->full_name,
            'gender' => $request->gender,
            'university' => $request->university,
            'faculty' => $request->faculty,
            'major' => $request->major,
            'year_of_study' => $request->year_of_study,
            'study_type' => $request->study_type ?? 'study',
            'workplace' => $request->workplace,
            'position' => $request->position,
            'bed_id' => $request->bed_id,
            'emergency_contact_name' => $request->emergency_contact_name,
            'emergency_contact_phone' => $request->emergency_contact_phone,
            'check_in_date' => now(),
            'status' => 'active',
        ]);

        if ($request->bed_id) {
            Bed::where('id', $request->bed_id)->update(['status' => 'occupied']);
        }

        $student->load(['user', 'bed.room.floor.building.dorm']);
        return response()->json($student, 201);
    }

    public function show(Student $student)
    {
        $student->load(['user', 'bed.room.floor.building.dorm', 'bills', 'payments']);
        return response()->json($student);
    }

    public function update(Request $request, Student $student)
    {
        $request->validate([
            'name' => 'sometimes|string|max:255',
            'phone' => 'nullable|string',
            'student_id' => 'sometimes|string|unique:students,student_id,' . $student->id,
            'full_name' => 'sometimes|string|max:255',
            'gender' => 'sometimes|in:male,female',
            'university' => 'nullable|string',
            'faculty' => 'nullable|string',
            'major' => 'nullable|string',
            'year_of_study' => 'nullable|string',
            'study_type' => 'sometimes|in:study,work,work_study',
            'workplace' => 'nullable|string',
            'position' => 'nullable|string',
            'bed_id' => 'nullable|exists:beds,id',
            'date_of_birth' => 'nullable|date',
            'vehicle_type' => 'nullable|in:none,motorcycle,bicycle',
            'vehicle_plate' => 'nullable|string|max:50',
            'vehicle_model' => 'nullable|string|max:255',
            'emergency_contact_name' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string',
            'status' => 'sometimes|in:active,inactive,graduated',
        ]);

        if ($request->has('name') || $request->has('phone')) {
            $student->user->update($request->only(['name', 'phone']));
        }

        $oldBedId = $student->bed_id;
        $student->update($request->except(['name', 'phone', 'email']));

        if ($request->has('bed_id') && $request->bed_id !== $oldBedId) {
            if ($oldBedId) {
                Bed::where('id', $oldBedId)->update(['status' => 'available']);
            }
            if ($request->bed_id) {
                Bed::where('id', $request->bed_id)->update(['status' => 'occupied']);
            }
        }

        // Keep the vehicle fields consistent with the chosen type.
        if ($request->has('vehicle_type')) {
            $type = $request->input('vehicle_type');

            if ($type !== 'motorcycle') {
                $student->vehicle_plate = null;
            }

            if ($type === 'none') {
                foreach (['vehicle_photo_1', 'vehicle_photo_2'] as $slot) {
                    if ($student->{$slot}) {
                        $path = ltrim(str_replace('/storage/', '', $student->{$slot}), '/');
                        if (! str_starts_with((string) $student->{$slot}, 'http') && Storage::disk('public')->exists($path)) {
                            Storage::disk('public')->delete($path);
                        }
                        $student->{$slot} = null;
                    }
                }
            }

            $student->save();
        }

        $student->load(['user', 'bed.room.floor.building.dorm']);
        return response()->json($student);
    }

    public function destroy(Student $student)
    {
        if ($student->bed_id) {
            Bed::where('id', $student->bed_id)->update(['status' => 'available']);
        }
        $student->user->delete();
        $student->delete();
        return response()->json(['message' => 'Student deleted']);
    }
}