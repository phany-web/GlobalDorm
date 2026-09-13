<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * "My Profile" - every authenticated user (admin, leader, student) can edit
 * their own account here. Students additionally edit their student record
 * (study details, emergency contact, vehicle).
 */
class ProfileController extends Controller
{
    public function update(Request $request)
    {
        $user = $request->user();
        $isStudent = $user->role === 'student';

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,'.$user->id,
            'phone' => 'nullable|string|max:50',
            'photo' => 'nullable|image|max:4096',
        ];

        if ($isStudent) {
            $rules = array_merge($rules, [
                'gender' => 'sometimes|in:male,female',
                'date_of_birth' => 'nullable|date|before:today|after:1900-01-01',
                'university' => 'nullable|string|max:255',
                'faculty' => 'nullable|string|max:255',
                'major' => 'nullable|string|max:255',
                'year_of_study' => 'nullable|string|max:50',
                'study_type' => 'sometimes|in:study,work,work_study',
                'workplace' => 'nullable|string|max:255',
                'position' => 'nullable|string|max:255',
                'emergency_contact_name' => 'nullable|string|max:255',
                'emergency_contact_phone' => 'nullable|string|max:50',
                'vehicle_type' => 'sometimes|in:none,motorcycle,bicycle',
                'vehicle_plate' => 'nullable|string|max:50',
                'vehicle_model' => 'nullable|string|max:255',
                'vehicle_photo_1' => 'nullable|image|max:4096',
                'vehicle_photo_2' => 'nullable|image|max:4096',
            ]);
        }

        $request->validate($rules);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;

        if ($request->hasFile('photo')) {
            $this->deleteStoredFile($user->photo);
            $user->photo = Storage::url($request->file('photo')->store('avatars', 'public'));
        }

        $user->save();

        if ($isStudent && ($student = $user->student)) {
            // Keep the student record's display name in sync with the account
            // name, otherwise the admin keeps seeing the old name.
            $student->full_name = $user->name;

            $student->fill($request->only([
                'gender', 'date_of_birth', 'university', 'faculty', 'major',
                'year_of_study', 'study_type', 'workplace', 'position',
                'emergency_contact_name', 'emergency_contact_phone',
                'vehicle_type', 'vehicle_model',
            ]));

            // Only a motorcycle keeps a license plate.
            $student->vehicle_plate = $request->input('vehicle_type') === 'motorcycle'
                ? $request->input('vehicle_plate')
                : null;

            $hasVehicle = in_array($request->input('vehicle_type'), ['motorcycle', 'bicycle'], true);

            if (! $hasVehicle) {
                // "No vehicle" also removes any photos stored earlier.
                foreach (['vehicle_photo_1', 'vehicle_photo_2'] as $slot) {
                    $this->deleteStoredFile($student->{$slot});
                    $student->{$slot} = null;
                }
            } else {
                foreach (['vehicle_photo_1', 'vehicle_photo_2'] as $slot) {
                    if ($request->hasFile($slot)) {
                        $this->deleteStoredFile($student->{$slot});
                        $student->{$slot} = Storage::url($request->file($slot)->store('vehicles', 'public'));
                    }
                }
            }

            $student->save();
        }

        return response()->json([
            'message' => 'Profile updated.',
            'user' => $user->fresh()->toAuthArray(),
        ]);
    }

    /**
     * Change (or, for Google accounts, set) the local password.
     */
    public function password(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = $request->user();

        // Google-only accounts have no local password yet.
        if ($user->hasPassword() && ! Hash::check($request->current_password, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Your current password is incorrect.'],
            ]);
        }

        $user->password = $request->password; // the `hashed` cast does the hashing
        $user->save();

        return response()->json(['message' => 'Password updated.']);
    }

    /**
     * Remove a previously uploaded file. Google avatar URLs are left alone.
     */
    private function deleteStoredFile(?string $url): void
    {
        if (! $url || ! str_starts_with($url, '/storage/')) {
            return;
        }

        $path = ltrim(substr($url, strlen('/storage/')), '/');

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
