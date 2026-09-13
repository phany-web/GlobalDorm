<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Accounts created with "Continue with Google" have no local password.
        if (!$user->hasPassword()) {
            throw ValidationException::withMessages([
                'email' => ['This account was created with Google. Please continue with Google.'],
            ]);
        }

        if (!Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Self-registered students cannot sign in until an admin confirms them.
        if (!$user->isApproved()) {
            return response()->json([
                'message' => $user->isPending()
                    ? 'Your account is waiting for admin approval. You will be able to sign in once the dorm office confirms it.'
                    : 'Your registration was rejected. Please contact the dorm office for help.',
                'code' => $user->approval_status,
                'approval_status' => $user->approval_status,
            ], 403);
        }

        $token = $user->createToken('dormpay-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userData($user),
        ]);
    }

    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'phone' => 'nullable|string',
            'photo' => 'nullable|image|max:4096',
            'student_id' => 'required|string|unique:students',
            'full_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female',
            'date_of_birth' => 'nullable|date|before:today|after:1900-01-01',
            'university' => 'nullable|string',
            'faculty' => 'nullable|string',
            'major' => 'nullable|string',
            'year_of_study' => 'nullable|string',
            'study_type' => 'nullable|in:study,work,work_study',
            'workplace' => 'nullable|string',
            'position' => 'nullable|string',

            // Vehicle: a motorcycle also needs a plate; both types need 2 photos.
            'vehicle_type' => 'required|in:none,motorcycle,bicycle',
            'vehicle_plate' => 'required_if:vehicle_type,motorcycle|nullable|string|max:50',
            'vehicle_model' => 'required_unless:vehicle_type,none|nullable|string|max:255',
            'vehicle_photo_1' => 'required_unless:vehicle_type,none|nullable|image|max:4096',
            'vehicle_photo_2' => 'required_unless:vehicle_type,none|nullable|image|max:4096',

            'emergency_contact_name' => 'nullable|string',
            'emergency_contact_phone' => 'nullable|string',
        ]);

        // Profile picture + vehicle photos are stored on the public disk so
        // the SPA can render them straight from the returned URL.
        $avatar = $request->hasFile('photo')
            ? Storage::url($request->file('photo')->store('avatars', 'public'))
            : null;

        $vehicleType = (string) $request->input('vehicle_type', 'none');
        $hasVehicle = in_array($vehicleType, ['motorcycle', 'bicycle'], true);

        $vehiclePhotos = [
            $hasVehicle && $request->hasFile('vehicle_photo_1')
                ? Storage::url($request->file('vehicle_photo_1')->store('vehicles', 'public'))
                : null,
            $hasVehicle && $request->hasFile('vehicle_photo_2')
                ? Storage::url($request->file('vehicle_photo_2')->store('vehicles', 'public'))
                : null,
        ];

        [$user] = DB::transaction(function () use ($request, $avatar, $vehicleType, $hasVehicle, $vehiclePhotos) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role' => 'student',
                'phone' => $request->phone,
                'photo' => $avatar,
                'approval_status' => 'pending',
            ]);

            $student = Student::create([
                'user_id' => $user->id,
                'student_id' => $request->student_id,
                'full_name' => $request->full_name,
                'gender' => $request->gender,
                'date_of_birth' => $request->date_of_birth,
                'university' => $request->university,
                'faculty' => $request->faculty,
                'major' => $request->major,
                'year_of_study' => $request->year_of_study,
                'study_type' => $request->study_type ?? 'study',
                'workplace' => $request->workplace,
                'position' => $request->position,
                'vehicle_type' => $vehicleType ?: 'none',
                'vehicle_plate' => $vehicleType === 'motorcycle' ? $request->vehicle_plate : null,
                'vehicle_model' => $hasVehicle ? $request->vehicle_model : null,
                'vehicle_photo_1' => $vehiclePhotos[0],
                'vehicle_photo_2' => $vehiclePhotos[1],
                'emergency_contact_name' => $request->emergency_contact_name,
                'emergency_contact_phone' => $request->emergency_contact_phone,
                'check_in_date' => now(),
                'status' => 'active',
            ]);

            return [$user, $student];
        });

        // Self-registration: no token yet - an admin must confirm the account
        // before the student can sign in.
        return response()->json([
            'message' => 'Registration submitted. The dorm office must confirm your account before you can sign in.',
            'pending' => true,
            'user' => $this->userData($user),
        ], 201);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    public function me(Request $request)
    {
        return response()->json([
            'user' => $this->userData($request->user()),
        ]);
    }

    private function userData(User $user)
    {
        $data = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'phone' => $user->phone,
            'photo' => $user->photo,
            'approval_status' => $user->approval_status,
            'approved_at' => $user->approved_at,
        ];

        if ($user->role === 'student') {
            $student = $user->student()->with(['bed.room.floor.building.dorm'])->first();
            if ($student) {
                $data['student'] = $student;
            }
        }

        if ($user->role === 'leader') {
            $data['floors'] = $user->floors()->with(['building.dorm'])->get();
        }

        return $data;
    }
}