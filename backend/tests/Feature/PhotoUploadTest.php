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

    public function test_a_photo_over_the_old_ceiling_but_under_ten_megabytes_is_accepted_and_stored_small(): void
    {
        $user = $this->student();
        $big = $this->noisePng(2400, 1200);

        $this->assertGreaterThan(4 * 1024 * 1024, $big->getSize(), 'The fixture should be over the old 4 MB ceiling.');

        $this->withToken($user->createToken('test')->plainTextToken)
            ->post('/api/profile', [
                'name' => 'Photo Person',
                'email' => $user->email,
                'photo' => $big,
            ])
            ->assertOk();

        $path = MediaStorage::localPath($user->fresh()->photo);

        $this->assertNotNull($path, 'Expected a file on the local disk.');
        $this->assertStringEndsWith('.webp', $path);

        Storage::disk('public')->assertExists($path);

        $size = getimagesize(Storage::disk('public')->path($path));

        $this->assertSame(IMAGETYPE_WEBP, $size[2]);
        $this->assertSame(
            [1600, 800],
            [$size[0], $size[1]],
            'The longest side should be capped at 1600 px, the shape kept.',
        );

        $stored = filesize(Storage::disk('public')->path($path));

        $this->assertLessThan($big->getSize(), $stored, 'An 8 MB photo should be stored far smaller.');
    }

    public function test_a_photo_over_ten_megabytes_is_refused(): void
    {
        $user = $this->student();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->post('/api/profile', [
                'name' => 'Photo Person',
                'email' => $user->email,
                'photo' => $this->noisePng(2400, 2400),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);
    }

    public function test_an_iphone_heic_photo_is_accepted_and_kept_under_its_own_extension(): void
    {
        $user = $this->student();

        $heic = UploadedFile::fake()->createWithContent(
            'IMG_0001.HEIC',
            "\x00\x00\x00\x18ftypheic\x00\x00\x00\x00heicmif1heic",
        );

        $this->withToken($user->createToken('test')->plainTextToken)
            ->post('/api/profile', [
                'name' => 'Photo Person',
                'email' => $user->email,
                'photo' => $heic,
            ])
            ->assertOk();

        $path = MediaStorage::localPath($user->fresh()->photo);

        $this->assertNotNull($path, 'Expected a file on the local disk.');
        $this->assertStringEndsWith('.heic', $path, 'GD cannot re-encode it, so it keeps its own extension.');

        Storage::disk('public')->assertExists($path);
    }

    public function test_a_file_that_only_renames_itself_heic_is_refused(): void
    {
        $user = $this->student();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->post('/api/profile', [
                'name' => 'Photo Person',
                'email' => $user->email,
                'photo' => UploadedFile::fake()->createWithContent('trick.HEIC', 'plain text, not a picture'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['photo']);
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

    public function test_a_heic_url_with_the_webp_transform_still_parses_back_to_its_public_id(): void
    {
        $url = 'https://res.cloudinary.com/demo/image/upload/f_webp,q_auto/v1700000000/dormpay/avatars/IMG_0001';

        $this->assertSame(
            ['resource_type' => 'image', 'public_id' => 'dormpay/avatars/IMG_0001'],
            MediaStorage::parse($url),
            'Deleting a HEIC photo has to find the file behind the transform.',
        );
    }

    /* ---------------------------------------------------------------------
     | Helpers
     |--------------------------------------------------------------------- */

    /**
     * A real PNG that weighs what a PNG of noise weighs.
     *
     * Laravel's fake()->image() fills one solid colour, which compresses to
     * almost nothing - useless for testing a size ceiling. Random 4x4 blocks
     * cannot compress: the file lands just under the raw pixel count, so
     * 2400x1200 is over the old 4 MB ceiling and 2400x2400 is over the 10 MB
     * one.
     */
    private function noisePng(int $width, int $height): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);

        for ($y = 0; $y < $height; $y += 4) {
            for ($x = 0; $x < $width; $x += 4) {
                imagefilledrectangle(
                    $image,
                    $x,
                    $y,
                    min($x + 3, $width - 1),
                    min($y + 3, $height - 1),
                    imagecolorallocate($image, random_int(0, 255), random_int(0, 255), random_int(0, 255)),
                );
            }
        }

        $path = tempnam(sys_get_temp_dir(), 'dormpay-noise-').'.png';
        imagepng($image, $path, 0);
        imagedestroy($image);

        return new UploadedFile($path, 'noise.png', 'image/png', null, true);
    }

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
