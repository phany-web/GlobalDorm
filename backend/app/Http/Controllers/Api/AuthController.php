<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\MediaStorage;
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

        // Suspended accounts cannot sign in. Return reason and reopening time.
        if ($user->isSuspended()) {
            $untilFormatted = $user->suspended_until
                ? $user->suspended_until->timezone(config('app.timezone', 'Asia/Phnom_Penh'))->format('d/m/Y H:i')
                : 'Further notice';
            $diffForHumans = $user->suspended_until ? $user->suspended_until->diffForHumans() : '';
            $reason = $user->suspended_reason ?: 'គ្មានមូលហេតុជាក់លាក់ (No specific reason provided)';

            return response()->json([
                'message' => "គណនីរបស់អ្នកត្រូវបានផ្អាកជាបណ្ដោះអាសន្ន។\nមូលហេតុ៖ {$reason}\nពេលវេលាបើកដំណើរការឡើងវិញ៖ {$untilFormatted} ({$diffForHumans})",
                'code' => 'account_suspended',
                'suspended' => true,
                'suspended_reason' => $reason,
                'suspended_until' => $user->suspended_until ? $user->suspended_until->toIso8601String() : null,
                'suspended_until_formatted' => $untilFormatted,
                'suspended_until_diff' => $diffForHumans,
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
            'phone' => 'required|string|max:50',
            'photo' => 'nullable|file|max:10240|photo',
            'full_name' => 'required|string|max:255',
            'gender' => 'required|in:male,female',
            'date_of_birth' => 'required|date|before:today|after:1900-01-01',

            /*
            | The studies and the workplace. Somebody who studies is asked
            | where, what and in which year, and the three are required exactly
            | then: the office files students by university and by year, and
            | cannot place a blank one. Somebody who only works is asked for
            | none of them, and the workplace and the position stay optional -
            | a student may be between jobs on the day they register. The
            | faculty is not part of the application any more; the office adds
            | it from the profile page.
            */
            'study_type' => 'nullable|in:study,work,work_study',
            'university' => 'required_if:study_type,study,work_study|nullable|string|max:255',
            'faculty' => 'nullable|string|max:255',
            'major' => 'required_if:study_type,study,work_study|nullable|string|max:255',
            'year_of_study' => 'required_if:study_type,study,work_study|nullable|string|max:50',
            'workplace' => 'nullable|string|max:255',
            'position' => 'nullable|string|max:255',

            /*
            | A vehicle kept at the dorm is declared here, because the gate has to
            | recognise it from day one: a motorcycle needs its plate, every
            | vehicle needs a model and two photographs.
            */
            'vehicle_type' => 'required|in:none,motorcycle,bicycle',
            'vehicle_plate' => 'required_if:vehicle_type,motorcycle|nullable|string|max:50',
            'vehicle_model' => 'required_unless:vehicle_type,none|nullable|string|max:255',
            'vehicle_photo_1' => 'required_unless:vehicle_type,none|nullable|file|max:10240|photo',
            'vehicle_photo_2' => 'required_unless:vehicle_type,none|nullable|file|max:10240|photo',

            // The person to call is part of the record, not a nice-to-have: the
            // office needs a name and a number the night something happens.
            'emergency_contact_name' => 'required|string|max:255',
            'emergency_contact_phone' => 'required|string|max:50',

            // The identity card itself, not a dorm number typed from memory: the
            // number printed on it, and a photograph of each side. The office
            // reads all three in Approvals before the account is let in.
            'identity_card_number' => 'required|string|max:50|unique:students,identity_card_number',
            'identity_card_front' => 'required|file|max:10240|photo',
            'identity_card_back' => 'required|file|max:10240|photo',
            // The account the office writes to when the phone does not answer.
            'facebook' => 'required|string|max:255',
        ]);

        // Profile picture + identity card sides are uploaded to Cloudinary
        // (falling back to the local public disk when it is not configured) so
        // the SPA - and the office in Approvals - can render them straight from
        // the returned URL.
        $avatar = $request->hasFile('photo')
            ? MediaStorage::put($request->file('photo'), 'avatars')
            : null;

        $identityCard = [
            'front' => MediaStorage::put($request->file('identity_card_front'), 'identity'),
            'back' => MediaStorage::put($request->file('identity_card_back'), 'identity'),
        ];

        // A declared vehicle is photographed too: the gate has to know what the
        // plate belongs to. "none" leaves both columns empty.
        $vehicleType = (string) $request->input('vehicle_type', 'none');
        $hasVehicle = in_array($vehicleType, ['motorcycle', 'bicycle'], true);

        $vehiclePhotos = [
            $hasVehicle && $request->hasFile('vehicle_photo_1')
                ? MediaStorage::put($request->file('vehicle_photo_1'), 'vehicles')
                : null,
            $hasVehicle && $request->hasFile('vehicle_photo_2')
                ? MediaStorage::put($request->file('vehicle_photo_2'), 'vehicles')
                : null,
        ];

        [$user, $student] = DB::transaction(function () use ($request, $avatar, $identityCard, $vehicleType, $hasVehicle, $vehiclePhotos) {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password,
                'role' => 'student',
                'phone' => $request->phone,
                'photo' => $avatar,
                'approval_status' => 'pending',
            ]);

            /*
            | The register number is generated here - the office's numbering is
            | not the student's to type - and the studies, the vehicle and the
            | person to call are whatever the form collected. Every one of them
            | may still be corrected from the profile page afterwards.
            */
            $student = Student::create([
                'user_id' => $user->id,
                'student_id' => $this->nextStudentId(),
                'identity_card_number' => trim((string) $request->identity_card_number),
                'identity_card_front' => $identityCard['front'],
                'identity_card_back' => $identityCard['back'],
                'facebook' => trim((string) $request->facebook),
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

        // Tell the admins somebody is waiting for approval.
        \App\Models\Notification::toAdmins(
            'New student registration',
            $student->full_name.' ('.$student->student_id.') is waiting for approval.',
        );

        // Self-registration: no token yet - an admin must confirm the account
        // before the student can sign in.
        return response()->json([
            'message' => 'Registration submitted. The dorm office must confirm your account before you can sign in.',
            'pending' => true,
            'user' => $this->userData($user),
        ], 201);
    }

    /**
     * The next register number for a self-registered student: `ST-2026-001`.
     *
     * The office owns this number - it is on the invoices, in the register and
     * in the export - and an admin may still correct it from Students. It is
     * generated here only because the registration form now asks for the
     * identity card instead, and a student cannot know the dorm's numbering.
     */
    private function nextStudentId(): string
    {
        $prefix = 'ST-'.now()->format('Y').'-';
        $number = Student::where('student_id', 'like', $prefix.'%')->count();

        do {
            $number++;
            $candidate = $prefix.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
        } while (Student::where('student_id', $candidate)->exists());

        return $candidate;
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
        return $user->toAuthArray();
    }
}