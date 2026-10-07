<?php

namespace Tests\Feature;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_own_profile(): void
    {
        $admin = User::create([
            'name' => 'Admin Person',
            'email' => 'admin@example.com',
            'password' => 'secret123',
            'role' => 'admin',
            'approval_status' => 'approved',
        ]);
        $token = $admin->createToken('test')->plainTextToken;

        $response = $this->withToken($token)->postJson('/api/profile', [
            'name' => 'New Admin Name',
            'email' => $admin->email,
            'phone' => '012345678',
        ]);

        $response->assertOk();
        $response->assertJsonPath('user.name', 'New Admin Name');
        $this->assertSame('New Admin Name', $admin->fresh()->name);
    }

    public function test_student_can_update_profile_with_blank_optional_fields(): void
    {
        $user = User::create([
            'name' => 'Student Person',
            'email' => 'student@example.com',
            'password' => 'secret123',
            'role' => 'student',
            'approval_status' => 'approved',
        ]);
        $student = Student::create([
            'user_id' => $user->id,
            'student_id' => 'STU001',
            'full_name' => $user->name,
            'gender' => 'male',
        ]);

        $token = $user->createToken('test')->plainTextToken;

        // Mirrors what the SPA sends: every student field appended, blank when
        // the student left it empty.
        $response = $this->withToken($token)->postJson('/api/profile', [
            'name' => 'Renamed Student',
            'email' => $user->email,
            'phone' => '',
            'gender' => 'female',
            'date_of_birth' => '',
            'university' => 'RUPP',
            'faculty' => 'Science',
            'major' => 'CS',
            'year_of_study' => 'Year 2',
            'study_type' => 'study',
            'workplace' => '',
            'position' => '',
            'emergency_contact_name' => 'Mom',
            'emergency_contact_phone' => '099',
            'vehicle_type' => 'none',
            'vehicle_plate' => '',
            'vehicle_model' => '',
        ]);

        $response->assertOk();
        $response->assertJsonPath('user.name', 'Renamed Student');
        $this->assertSame('Renamed Student', $student->fresh()->full_name);
        $this->assertSame('female', $student->fresh()->gender);
    }
}
