<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Student;
use App\Models\User;
use App\Services\MediaStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * What lands on the disk when a photo is uploaded.
 *
 * Every page that takes a picture - registration, My Profile, documents - ends
 * up in MediaStorage, so these tests follow the photo all the way from the
 * request to the file on the disk.
 */
class PhotoUploadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        // These tests look at the local disk, so Cloudinary has to stay out of
        // the way even when .env carries real credentials.
        config([
            'cloudinary.cloud_name' => null,
            'cloudinary.api_key' => null,
            'cloudinary.api_secret' => null,
        ]);
    }

    public function test_the_avatar_saved_from_the_profile_page_is_a_webp(): void
    {
        $user = $this->student();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->post('/api/profile', [
                'name' => 'Photo Person',
                'email' => $user->email,
                'photo' => UploadedFile::fake()->image('Selfie.JPG', 640, 480),
            ])
            ->assertOk();

        $this->assertWebp($user->fresh()->photo, 640, 480);
    }

    public function test_the_identity_card_and_vehicle_photos_are_webp(): void
    {
        $user = $this->student();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->post('/api/profile', [
                'name' => 'Photo Person',
                'email' => $user->email,
                'identity_card_front' => UploadedFile::fake()->image('front.png', 300, 200),
                'identity_card_back' => UploadedFile::fake()->image('back.png', 300, 200),
                'vehicle_type' => 'motorcycle',
                'vehicle_plate' => '1AA-2345',
                'vehicle_model' => 'Honda Dream',
                'vehicle_photo_1' => UploadedFile::fake()->image('bike-1.jpg', 400, 300),
                'vehicle_photo_2' => UploadedFile::fake()->image('bike-2.jpg', 400, 300),
            ])
            ->assertOk();

        $student = $user->fresh()->student;

        $this->assertWebp($student->identity_card_front, 300, 200);
        $this->assertWebp($student->identity_card_back, 300, 200);
        $this->assertWebp($student->vehicle_photo_1, 400, 300);
        $this->assertWebp($student->vehicle_photo_2, 400, 300);
    }

    public function test_a_registration_with_photos_stores_every_one_as_webp(): void
    {
        $this->post('/api/register', [
            'name' => 'New Student',
            'email' => 'new@example.com',
            'password' => 'secret123',
            'phone' => '012 345 678',
            'full_name' => 'New Student',
            'gender' => 'female',
            'date_of_birth' => '2004-02-11',
            'emergency_contact_name' => 'Parent of New Student',
            'emergency_contact_phone' => '098 765 432',
            'facebook' => 'facebook.com/new.student',
            'vehicle_type' => 'bicycle',
            'vehicle_model' => 'City bike',
            'vehicle_photo_1' => UploadedFile::fake()->image('bike-1.jpg', 320, 240),
            'vehicle_photo_2' => UploadedFile::fake()->image('bike-2.jpg', 320, 240),
            'identity_card_number' => 'ID-778899',
            'identity_card_front' => UploadedFile::fake()->image('id-front.jpg', 500, 320),
            'identity_card_back' => UploadedFile::fake()->image('id-back.jpg', 500, 320),
            'photo' => UploadedFile::fake()->image('me.jpg', 200, 200),
        ])->assertCreated();

        $user = User::where('email', 'new@example.com')->firstOrFail();
        $student = Student::where('identity_card_number', 'ID-778899')->firstOrFail();

        $this->assertWebp($user->photo, 200, 200);
        $this->assertWebp($student->identity_card_front, 500, 320);
        $this->assertWebp($student->identity_card_back, 500, 320);
        $this->assertWebp($student->vehicle_photo_1, 320, 240);
        $this->assertWebp($student->vehicle_photo_2, 320, 240);
    }

    public function test_a_document_that_is_not_a_photo_is_stored_exactly_as_it_arrived(): void
    {
        $user = $this->student();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->post('/api/documents', [
                'title' => 'House rules',
                'file' => UploadedFile::fake()->create('house-rules.pdf', 40, 'application/pdf'),
            ])
            ->assertCreated();

        $document = Document::latest('id')->firstOrFail();

        $this->assertSame('pdf', $document->file_type, 'A PDF keeps its own type.');
        $this->assertStringEndsWith('.pdf', $document->file_path);
        Storage::disk('public')->assertExists((string) MediaStorage::localPath($document->file_path));
    }

    /* ---------------------------------------------------------------------
     | Helpers
     |--------------------------------------------------------------------- */

    /** An approved student, ready to call the API. */
    private function student(): User
    {
        $user = User::create([
            'name' => 'Photo Person',
            'email' => 'photo@example.com',
            'password' => 'secret123',
            'role' => 'student',
            'approval_status' => 'approved',
        ]);

        Student::create([
            'user_id' => $user->id,
            'student_id' => 'STU100',
            'full_name' => $user->name,
            'gender' => 'male',
        ]);

        return $user;
    }

    /** The stored value should point at a real WebP of the size that went in. */
    private function assertWebp(?string $value, int $width, int $height): void
    {
        $this->assertNotNull($value, 'The photo should have been stored.');

        $path = MediaStorage::localPath($value);
        $this->assertNotNull($path, "Expected a file on the local disk, got {$value}.");
        $this->assertStringEndsWith('.webp', $path);

        Storage::disk('public')->assertExists($path);

        $size = getimagesize(Storage::disk('public')->path($path));

        $this->assertSame(IMAGETYPE_WEBP, $size[2], "{$path} should be a WebP.");
        $this->assertSame([$width, $height], [$size[0], $size[1]], "{$path} should keep its shape.");
    }
}
