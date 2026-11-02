<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Services\MediaStorage;
use Illuminate\Validation\Rule;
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
            'photo' => 'nullable|file|max:10240|photo',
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
                // The identity card the student photographed at registration:
                // the number and either side may be corrected from here, and a
                // new picture replaces the one on file.
                'identity_card_number' => [
                    'nullable',
                    'string',
                    'max:50',
                    Rule::unique('students', 'identity_card_number')->ignore($user->student?->id ?? 0),
                ],
                'identity_card_front' => 'nullable|file|max:10240|photo',
                'identity_card_back' => 'nullable|file|max:10240|photo',
                'facebook' => 'nullable|string|max:255',
                'vehicle_type' => 'sometimes|in:none,motorcycle,bicycle',
                'vehicle_plate' => 'nullable|string|max:50',
                'vehicle_model' => 'nullable|string|max:255',
                'vehicle_photo_1' => 'nullable|file|max:10240|photo',
                'vehicle_photo_2' => 'nullable|file|max:10240|photo',
            ]);
        }

        $request->validate($rules);

        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->phone;

        if ($request->hasFile('photo')) {
            MediaStorage::forget($user->photo);
            $user->photo = MediaStorage::put($request->file('photo'), 'avatars');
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

            // A blank identity card number or Facebook account is stored as
            // "not answered", not as an empty string: two blanks are not the
            // same person on the register.
            $student->identity_card_number = $request->filled('identity_card_number')
                ? trim((string) $request->input('identity_card_number'))
                : null;

            $student->facebook = $request->filled('facebook')
                ? trim((string) $request->input('facebook'))
                : null;

            foreach (['identity_card_front', 'identity_card_back'] as $slot) {
                if ($request->hasFile($slot)) {
                    MediaStorage::forget($student->{$slot});
                    $student->{$slot} = MediaStorage::put($request->file($slot), 'identity');
                }
            }

            // Only a motorcycle keeps a license plate.
            $student->vehicle_plate = $request->input('vehicle_type') === 'motorcycle'
                ? $request->input('vehicle_plate')
                : null;

            $hasVehicle = in_array($request->input('vehicle_type'), ['motorcycle', 'bicycle'], true);

            if (! $hasVehicle) {
                // "No vehicle" also removes any photos stored earlier.
                foreach (['vehicle_photo_1', 'vehicle_photo_2'] as $slot) {
                    MediaStorage::forget($student->{$slot});
                    $student->{$slot} = null;
                }
            } else {
                foreach (['vehicle_photo_1', 'vehicle_photo_2'] as $slot) {
                    if ($request->hasFile($slot)) {
                        MediaStorage::forget($student->{$slot});
                        $student->{$slot} = MediaStorage::put($request->file($slot), 'vehicles');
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
        $user = $request->user();

        /*
        | The current password is only demanded of an account that has one.
        |
        | A Google-only account has nothing to confirm, and demanding a field
        | the form cannot show would strand it with a 422. `has_password` (see
        | toAuthArray) is the flag that tells the two apart.
        */
        $request->validate([
            'current_password' => $user->hasPassword() ? 'required|string' : 'nullable|string',
            'password' => 'required|min:6|confirmed',
        ]);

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
     * Remove a previously uploaded file. Values that are not ours (a Google
     * avatar URL, for example) are left alone by MediaStorage.
     */
    private function deleteStoredFile(?string $url): void
    {
        MediaStorage::forget($url);
    }
}
