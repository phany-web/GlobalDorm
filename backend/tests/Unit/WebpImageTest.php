<?php

namespace Tests\Unit;

use App\Services\WebpImage;
use PHPUnit\Framework\TestCase;

/**
 * The one step that decides what a stored photo looks like.
 *
 * The pictures here are built with GD rather than checked in, so the test says
 * what it needs (a 640x480 photo, a transparent sticker, a JPEG with a "turn
 * the phone" note) without anyone having to guess at a binary file.
 */
class WebpImageTest extends TestCase
{
    /** @var string[] Temporary files to remove after each test. */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            @unlink($file);
        }

        $this->files = [];

        parent::tearDown();
    }

    public function test_a_jpeg_is_rewritten_as_a_webp_of_the_same_picture(): void
    {
        $jpeg = $this->photo('selfie.jpg', 640, 480);

        $result = WebpImage::convert($jpeg, 'image/jpeg', 'selfie.jpg');

        $this->assertNotNull($result);
        $this->assertSame('image/webp', $result['mime']);
        $this->assertSame('selfie.webp', $result['name']);
        $this->assertFileExists($result['path']);

        $size = getimagesize($result['path']);
        $this->assertSame(IMAGETYPE_WEBP, $size[2], 'The stored file should be a real WebP.');
        $this->assertSame([640, 480], [$size[0], $size[1]], 'The picture should keep its shape.');

        $this->files[] = $result['path'];
    }

    public function test_a_png_with_transparency_keeps_its_transparency(): void
    {
        $png = $this->transparentPng('sticker.png');

        $result = WebpImage::convert($png, 'image/png', 'sticker.png');

        $this->assertNotNull($result);
        $this->files[] = $result['path'];

        $webp = imagecreatefromwebp($result['path']);
        $alpha = (imagecolorat($webp, 20, 20) >> 24) & 0x7F;   // 0 opaque, 127 transparent
        imagedestroy($webp);

        $this->assertGreaterThan(100, $alpha, 'A transparent pixel should stay transparent.');
    }

    public function test_an_animation_is_left_alone_so_it_does_not_freeze(): void
    {
        $gif = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dormpay-test-'.uniqid().'-sticker.gif';
        $image = imagecreatetruecolor(20, 20);
        imagegif($image, $gif);
        imagedestroy($image);
        $this->files[] = $gif;

        $this->assertNull(WebpImage::convert($gif, 'image/gif', 'sticker.gif'));
    }

    public function test_something_that_cannot_be_read_is_stored_as_it_arrived(): void
    {
        $broken = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dormpay-test-'.uniqid().'-broken.jpg';
        file_put_contents($broken, 'this is not a picture');
        $this->files[] = $broken;

        $this->assertNull(WebpImage::convert($broken, 'image/jpeg', 'broken.jpg'));
        $this->assertNull(WebpImage::convert($broken.'.missing', 'image/jpeg', 'missing.jpg'));
    }

    public function test_photos_that_turn_the_picture_are_turned_upright(): void
    {
        // Orientation 6 is "the camera was held 90° clockwise", which a phone
        // records instead of rotating the pixels.
        $jpeg = $this->photoWithOrientation('card.jpg', 60, 40, 6);

        $result = WebpImage::convert($jpeg, 'image/jpeg', 'card.jpg');

        $this->assertNotNull($result);
        $this->files[] = $result['path'];

        $size = getimagesize($result['path']);
        $this->assertSame([40, 60], [$size[0], $size[1]], 'A turned photo should come out standing up.');
    }

    public function test_only_photographs_are_converted(): void
    {
        $this->assertTrue(WebpImage::handles('image/jpeg'));
        $this->assertTrue(WebpImage::handles('image/png'));
        $this->assertTrue(WebpImage::handles('image/JPEG'), 'The type may arrive in any case.');

        $this->assertFalse(WebpImage::handles('image/webp'), 'It is already the format we store.');
        $this->assertFalse(WebpImage::handles('image/gif'), 'An animation would be frozen.');
        $this->assertFalse(WebpImage::handles('image/svg+xml'), 'A drawing is not a photograph.');
        $this->assertFalse(WebpImage::handles('application/pdf'));
        $this->assertFalse(WebpImage::handles('audio/webm'), 'A voice note is not a picture.');
        $this->assertFalse(WebpImage::handles(null));
    }

    public function test_the_stored_name_stays_recognisable(): void
    {
        $jpeg = $this->photo('whatever.jpg', 20, 20);

        $result = WebpImage::convert($jpeg, 'image/jpeg', 'My ID Card (front).JPEG');
        $this->files[] = $result['path'];

        $this->assertSame('My-ID-Card-front.webp', $result['name']);
    }

    /* ---------------------------------------------------------------------
     | Pictures to work on
     |--------------------------------------------------------------------- */

    /** A JPEG photo that is not one flat colour, so nothing can pass by luck. */
    private function photo(string $name, int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width, $height, imagecolorallocate($image, 235, 235, 235));
        imagefilledrectangle(
            $image,
            4,
            4,
            (int) ($width / 2),
            (int) ($height / 2),
            imagecolorallocate($image, 30, 90, 200),
        );

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dormpay-test-'.uniqid().'-'.$name;
        imagejpeg($image, $path, 92);
        imagedestroy($image);
        $this->files[] = $path;

        return $path;
    }

    private function transparentPng(string $name): string
    {
        $image = imagecreatetruecolor(40, 40);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, 39, 39, imagecolorallocatealpha($image, 0, 0, 0, 127));

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dormpay-test-'.uniqid().'-'.$name;
        imagepng($image, $path);
        imagedestroy($image);
        $this->files[] = $path;

        return $path;
    }

    /** A JPEG carrying the EXIF note a camera writes instead of turning pixels. */
    private function photoWithOrientation(string $name, int $width, int $height, int $orientation): string
    {
        $plain = $this->photo($name, $width, $height);

        // A TIFF header with a single entry: Orientation (0x0112), one SHORT.
        $exif = 'II'.pack('v', 42).pack('V', 8)
            .pack('v', 1)
            .pack('v', 0x0112).pack('v', 3).pack('V', 1).pack('v', $orientation).pack('v', 0)
            .pack('V', 0);

        $payload = "Exif\0\0".$exif;
        $app1 = "\xFF\xE1".pack('n', strlen($payload) + 2).$payload;

        $bytes = (string) file_get_contents($plain);
        $withExif = substr($bytes, 0, 2).$app1.substr($bytes, 2);   // straight after the SOI marker

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'dormpay-test-'.uniqid().'-'.$name;
        file_put_contents($path, $withExif);
        $this->files[] = $path;

        return $path;
    }
}
