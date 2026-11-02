<?php

namespace App\Services;

/**
 * Re-encodes an uploaded photo as WebP before it is stored.
 *
 * A phone hands over a 10 MB JPEG where a few hundred kilobytes of WebP show
 * the same picture: the longest side is capped at MAX_EDGE pixels and the rest
 * re-encoded at QUALITY. Every browser has decoded WebP for years, so photos
 * are converted once on the way in and never again. Everything lands here, so
 * an avatar, an identity card, a vehicle photo, a maintenance photo, a chat
 * picture and a scanned document all end up the same format.
 *
 * Photographs only. GIF is left alone because a WebP copy would freeze an
 * animation into its first frame, SVG because it is markup rather than pixels,
 * and anything GD cannot read (or a server built without WebP support) is
 * simply stored as it arrived - convert() answers null for all of those rather
 * than failing an upload.
 *
 * HEIC / HEIF is the one that matters: it is what an iPhone's camera writes,
 * GD cannot decode it, and it is already well compressed - so it is stored as
 * it arrived and Cloudinary turns it into WebP at delivery (see MediaStorage).
 */
class WebpImage
{
    /**
     * High enough that the small print on an identity card stays readable,
     * low enough that a photo shrinks by roughly an order of magnitude.
     */
    private const QUALITY = 82;

    /**
     * The longest side a stored photo may have, in pixels.
     *
     * A 12 MP phone photo of a whiteboard or an identity card is ten million
     * pixels nobody will look at twice. 1600 keeps the small print on a card
     * readable, keeps the file small enough for a chat bubble to load on a
     * student's phone, and costs the picture nothing that matters. Anything
     * smaller passes through at its own size.
     */
    private const MAX_EDGE = 1600;

    /**
     * The formats worth re-encoding.
     *
     * WebP itself is missing on purpose: it is already what we want, and a
     * second pass would only throw detail away. The "x-ms-bmp" and "pjpeg"
     * spellings are what older Windows browsers report for the same pixels.
     */
    private const SOURCES = [
        'image/jpeg',
        'image/pjpeg',
        'image/png',
        'image/bmp',
        'image/x-ms-bmp',
    ];

    /** True when this PHP build can actually write WebP. */
    public static function supported(): bool
    {
        return function_exists('imagewebp') && function_exists('imagecreatefromstring');
    }

    /** True when a file of this type is one we would convert. */
    public static function handles(?string $mime): bool
    {
        return self::supported()
            && in_array(strtolower(trim((string) $mime)), self::SOURCES, true);
    }

    /**
     * Turn a photo into a WebP file in the system temp directory.
     *
     * The caller owns the returned path and must unlink() it once the picture
     * has been uploaded somewhere permanent.
     *
     * Null means "store it as it arrived": a GIF, an SVG, a PDF, a file that
     * is already WebP, one GD cannot read, or a PHP build without WebP.
     *
     * @return array{path: string, name: string, mime: string}|null
     */
    public static function convert(string $absolutePath, ?string $mime, ?string $originalName = null): ?array
    {
        if (! self::handles($mime) || ! is_file($absolutePath)) {
            return null;
        }

        $source = self::quietly(static fn () => imagecreatefromstring((string) file_get_contents($absolutePath)));

        if (! $source) {
            return null;                          // truncated upload, or a format GD cannot parse
        }

        // upright() lets go of the image it was handed whenever it has to build
        // a turned one, so $image is the only copy left to free below.
        $image = self::upright($source, $absolutePath, $mime);

        imagepalettetotruecolor($image);          // a no-op when it is already true colour

        // A PNG may carry transparency; without these two the background of a
        // cut-out logo or a sticker would be saved black.
        imagealphablending($image, false);
        imagesavealpha($image, true);

        // A 12 MP phone photo shows the same picture at a sixth of the pixels.
        $image = self::fit($image);

        $target = self::tempPath();
        $written = self::quietly(static fn () => imagewebp($image, $target, self::QUALITY));

        imagedestroy($image);

        if (! $written || ! is_file($target) || filesize($target) === 0) {
            @unlink($target);

            return null;                          // better the original than a broken file
        }

        return [
            'path' => $target,
            'name' => self::name($originalName),
            'mime' => 'image/webp',
        ];
    }

    /**
     * Shrink a picture whose longest side is bigger than MAX_EDGE.
     *
     * The aspect ratio is kept, the small picture is returned untouched, and a
     * GD that cannot scale simply keeps the original - the encode is still
     * what the upload promised, just at the size it arrived in.
     *
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private static function fit($image)
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $edge = max($width, $height);

        if ($edge <= self::MAX_EDGE) {
            return $image;
        }

        $scaled = self::quietly(static fn () => imagescale(
            $image,
            (int) round($width * self::MAX_EDGE / $edge),
            (int) round($height * self::MAX_EDGE / $edge),
            IMG_BICUBIC_FIXED,
        ));

        if (! $scaled) {
            return $image;
        }

        imagedestroy($image);

        return $scaled;
    }

    /**
     * Turn the pixels the way the camera meant them to be seen.
     *
     * Phones record how the phone was held instead of rotating the picture, and
     * browsers honour that note while drawing a JPEG. WebP viewers do not, so
     * without this a photo of an identity card would be saved on its side.
     *
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private static function upright($image, string $absolutePath, ?string $mime)
    {
        // Only a JPEG (or a TIFF) records its orientation this way; asking a PNG
        // would just produce a warning that it has nothing to say.
        if (! function_exists('exif_read_data')
            || ! in_array(strtolower((string) $mime), ['image/jpeg', 'image/pjpeg', 'image/tiff'], true)) {
            return $image;
        }

        $exif = self::quietly(static fn () => exif_read_data($absolutePath));
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        // 5 and 7 are the mirrored diagonals: turn first, then flip.
        switch ($orientation) {
            case 2:
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 3:
                $image = self::turn($image, 180);
                break;
            case 4:
                imageflip($image, IMG_FLIP_VERTICAL);
                break;
            case 5:
                $image = self::turn($image, -90);
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 6:
                $image = self::turn($image, -90);
                break;
            case 7:
                $image = self::turn($image, 90);
                imageflip($image, IMG_FLIP_HORIZONTAL);
                break;
            case 8:
                $image = self::turn($image, 90);
                break;
        }

        return $image;
    }

    /**
     * Rotate by a quarter turn, keeping the alpha channel, and let go of the
     * image we were handed.
     *
     * @param  \GdImage  $image
     * @return \GdImage
     */
    private static function turn($image, int $degrees)
    {
        $rotated = self::quietly(static fn () => imagerotate($image, $degrees, 0));

        if (! $rotated) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    /**
     * Run something that complains loudly about input it cannot use.
     *
     * GD and exif both warn about a file they cannot parse, and here that is an
     * ordinary answer rather than a problem: the upload is simply stored in the
     * format it arrived in. The warning is swallowed so the caller can act on
     * the "no" instead of the log filling up with warnings.
     *
     * @return mixed
     */
    private static function quietly(callable $work)
    {
        set_error_handler(static fn (): bool => true);

        try {
            return $work();
        } finally {
            restore_error_handler();
        }
    }

    /** The original name with a .webp ending, so the stored file stays recognisable. */
    private static function name(?string $originalName): string
    {
        $base = pathinfo((string) $originalName, PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', $base), '-_.');

        return $base === '' ? 'photo.webp' : $base.'.webp';
    }

    /**
     * A .webp name in the temp directory.
     *
     * The ending matters: Cloudinary reads the format from it when deciding how
     * to store the upload.
     */
    private static function tempPath(): string
    {
        $temp = tempnam(sys_get_temp_dir(), 'dormpay-webp-');

        return ($temp === false ? sys_get_temp_dir().DIRECTORY_SEPARATOR.uniqid('dormpay-webp-', true) : $temp).'.webp';
    }
}
