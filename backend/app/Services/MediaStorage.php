<?php

namespace App\Services;

use Cloudinary\Uploader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * The one place that knows how to store and remove uploaded media.
 *
 * Everything is uploaded to Cloudinary when credentials are configured;
 * otherwise it falls back to the local "public" disk so the app still works
 * out of the box. Values are stored as a full URL for Cloudinary and as a
 * "/storage/..." URL locally, and old rows of both shapes keep working.
 */
class MediaStorage
{
    public static function configured(): bool
    {
        return self::cloudName() !== ''
            && (string) config('cloudinary.api_key') !== ''
            && (string) config('cloudinary.api_secret') !== '';
    }

    public static function cloudName(): string
    {
        return (string) config('cloudinary.cloud_name');
    }

    public static function prefix(): string
    {
        return trim((string) config('cloudinary.folder'), '/');
    }

    /* ---------------------------------------------------------------------
     | Uploading
     |--------------------------------------------------------------------- */

    /** Store an uploaded file and return the value to save on the model. */
    public static function put(UploadedFile $file, string $folder): string
    {
        if (self::configured()) {
            return self::toCloudinary(
                $file->getRealPath(),
                $file->getClientOriginalName(),
                (string) $file->getMimeType(),
                $folder,
            );
        }

        return Storage::disk('public')->url($file->store($folder, 'public'));
    }

    /** Store a file that is already sitting on the local public disk. */
    public static function putLocalPath(string $relativePath, string $folder): string
    {
        if (! self::configured()) {
            return Storage::disk('public')->url($relativePath);
        }

        $absolute = Storage::disk('public')->path($relativePath);

        return self::toCloudinary($absolute, basename($relativePath), (string) @mime_content_type($absolute), $folder);
    }

    private static function toCloudinary(string $absolutePath, ?string $originalName, string $mime, string $folder): string
    {
        self::boot();

        $target = self::prefix() !== '' ? self::prefix().'/'.trim($folder, '/') : trim($folder, '/');

        $result = Uploader::upload($absolutePath, [
            'folder' => $target,
            'resource_type' => self::resourceType($mime, $originalName),
            'use_filename' => true,
            'unique_filename' => true,
        ]);

        if (empty($result['secure_url'])) {
            throw new \RuntimeException('Cloudinary did not return a URL for '.$originalName);
        }

        return $result['secure_url'];
    }

    /* ---------------------------------------------------------------------
     | Reading
     |--------------------------------------------------------------------- */

    /** Cloudinary URLs pass through; local values are turned into a public URL. */
    public static function url(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (str_starts_with($value, 'http')) {
            return $value;                       // Cloudinary, or a Google avatar
        }

        if (str_starts_with($value, '/storage/')) {
            return $value;                       // already a public URL
        }

        return Storage::disk('public')->url($value);
    }

    /** True when the value is a Cloudinary secure URL. */
    public static function isCloudinary(?string $value): bool
    {
        return is_string($value) && str_contains($value, 'res.cloudinary.com/');
    }

    /** The relative path on the local public disk, or null for remote values. */
    public static function localPath(?string $value): ?string
    {
        if (! $value || str_starts_with($value, 'http')) {
            return null;
        }

        return ltrim(str_replace('/storage/', '', $value), '/');
    }

    /* ---------------------------------------------------------------------
     | Deleting
     |--------------------------------------------------------------------- */

    /** Remove the underlying file from wherever it lives. */
    public static function forget(?string $value): void
    {
        if (! $value) {
            return;
        }

        $parsed = self::parse($value);
        if ($parsed) {
            try {
                self::boot();
                Uploader::destroy($parsed['public_id'], [
                    'resource_type' => $parsed['resource_type'],
                    'invalidate' => true,
                ]);
            } catch (\Throwable $e) {
                // Never let a failed cleanup break the request.
                Log::warning('Cloudinary delete failed: '.$e->getMessage(), ['value' => $value]);
            }

            return;
        }

        $path = self::localPath($value);
        if ($path && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    /* ---------------------------------------------------------------------
     | Helpers
     |--------------------------------------------------------------------- */

    /**
     * Cloudinary treats audio as the "video" resource type, and anything that
     * is neither an image nor audio/video (PDFs, Word files) as "raw".
     */
    public static function resourceType(?string $mime, ?string $name = null): string
    {
        $mime = strtolower((string) $mime);

        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }

        if (str_starts_with($mime, 'audio/') || str_starts_with($mime, 'video/')) {
            return 'video';
        }

        $extension = strtolower(pathinfo((string) $name, PATHINFO_EXTENSION));

        if (in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true)) {
            return 'image';
        }

        if (in_array($extension, ['webm', 'ogg', 'mp3', 'm4a', 'wav', 'aac', 'mp4'], true)) {
            return 'video';
        }

        return 'raw';
    }

    /**
     * Pull the public id and resource type back out of a Cloudinary URL, so a
     * stored URL is all we need in order to delete the asset again.
     */
    public static function parse(?string $url): ?array
    {
        if (! self::isCloudinary($url)) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '';
        $segments = array_values(array_filter(explode('/', $path), fn ($s) => $s !== ''));

        $uploadAt = array_search('upload', $segments, true);
        if ($uploadAt === false || ! isset($segments[1])) {
            return null;
        }

        $publicId = implode('/', array_slice($segments, $uploadAt + 1));
        $publicId = preg_replace('#^v\d+/#', '', $publicId);            // drop the version
        $publicId = preg_replace('#\.[a-z0-9]{2,5}$#i', '', $publicId); // drop the extension

        return [
            'resource_type' => $segments[1],
            'public_id' => $publicId,
        ];
    }

    private static function boot(): void
    {
        \Cloudinary::config([
            'cloud_name' => self::cloudName(),
            'api_key' => (string) config('cloudinary.api_key'),
            'api_secret' => (string) config('cloudinary.api_secret'),
            'secure' => true,
        ]);
    }
}
