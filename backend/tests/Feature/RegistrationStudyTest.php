<?php

namespace Tests\Feature;

use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * What the API insists on, out of what the applicant said they do.
 *
 * A student who studies is filed by university, major and year, so `POST
 * /api/register` asks for all three - but only then. Somebody who only works
 * is never asked, and the workplace stays optional either way. The register
 * form applies the same rule before it posts (resources/js/utils/registration.js),
 * so these tests hold the two halves together: what the page leaves out must
 * not be refused here, and what the page draws must not be optional here.
 */
class RegistrationStudyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        // The photos go to the local disk in these tests, never to Cloudinary.
        config([
            'cloudinary.cloud_name' => null,
            'cloudinary.api_key' => null,
            'cloudinary.api_secret' => null,
        ]);
    }

    /** An application the API has no reason to refuse, with anything on top. */
    private function application(array $overrides = []): array
    {
        static $count = 0;
        $count++;

        return array_merge([
            'name' => 'New Student',
            'email' => "new.student.{$count}@example.com",
            'password' => 'secret123',
            'phone' => '012 345 678',
            'full_name' => 'New Student',
            'gender' => 'female',
            'date_of_birth' => '2004-02-11',
            'emergency_contact_name' => 'Parent of New Student',
            'emergency_contact_phone' => '098 765 432',
            'facebook' => 'facebook.com/new.student',
            'vehicle_type' => 'none',
            'identity_card_number' => 'ID-'.$count.'-778899',
            'identity_card_front' => UploadedFile::fake()->image('id-front.jpg', 400, 260),
            'identity_card_back' => UploadedFile::fake()->image('id-back.jpg', 400, 260),
        ], $overrides);
    }

    public function test_a_student_who_studies_must_say_where_what_and_which_year(): void
    {
        $this->post('/api/register', $this->application(['study_type' => 'study']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['university', 'major', 'year_of_study']);
    }

    public function test_studying_alone_and_studying_beside_a_job_are_asked_the_same(): void
    {
        $this->post('/api/register', $this->application(['study_type' => 'work_study']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['university', 'major', 'year_of_study']);
    }

    public function test_a_student_who_only_works_is_asked_for_nothing_academic(): void
    {
        $this->post('/api/register', $this->application(['study_type' => 'work']))
            ->assertCreated();

        $student = Student::where('full_name', 'New Student')->firstOrFail();

        $this->assertSame('work', $student->study_type);
        $this->assertNull($student->university);
        $this->assertNull($student->major);
        $this->assertNull($student->year_of_study);
    }

    public function test_the_workplace_and_the_position_stay_optional(): void
    {
        $this->post('/api/register', $this->application(['study_type' => 'work']))
            ->assertCreated();

        $student = Student::where('full_name', 'New Student')->firstOrFail();

        $this->assertNull($student->workplace);
        $this->assertNull($student->position);
    }

    public function test_a_student_who_does_both_keeps_both_halves_of_the_record(): void
    {
        $this->post('/api/register', $this->application([
            'study_type' => 'work_study',
            'university' => 'RUPP',
            'major' => 'Computer Science',
            'year_of_study' => 'Year 2',
            'workplace' => 'ABC Construction',
            'position' => 'Intern',
        ]))->assertCreated();

        $student = Student::where('full_name', 'New Student')->firstOrFail();

        $this->assertSame('RUPP', $student->university);
        $this->assertSame('Computer Science', $student->major);
        $this->assertSame('Year 2', $student->year_of_study);
        $this->assertSame('ABC Construction', $student->workplace);
        $this->assertSame('Intern', $student->position);
    }

    /**
     * The faculty is no longer asked on /register - the office adds it from My
     * Profile - but an old client that still sends it must not be refused.
     */
    public function test_a_faculty_sent_by_an_older_client_is_still_accepted(): void
    {
        $this->post('/api/register', $this->application([
            'study_type' => 'study',
            'university' => 'RUPP',
            'faculty' => 'Faculty of Engineering',
            'major' => 'Civil Engineering',
            'year_of_study' => 'Year 1',
        ]))->assertCreated();

        $this->assertSame(
            'Faculty of Engineering',
            Student::where('full_name', 'New Student')->firstOrFail()->faculty,
        );
    }
}
