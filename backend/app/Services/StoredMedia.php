<?php

namespace App\Services;

/**
 * An uploaded file after it has been stored.
 *
 * The values describe what was actually written, not what the browser sent:
 * photos are re-encoded as WebP on the way in, so a JPEG called "id-card.jpg"
 * is stored as a WebP of the same picture and reports itself as such.
 */
final class StoredMedia
{
    public function __construct(
        /** The value to save on the model: a Cloudinary URL, or "/storage/...". */
        public readonly string $url,
        public readonly string $mime,
        /** The extension the file ended up with, e.g. "webp" or "pdf". */
        public readonly string $extension,
        /** Size in bytes of the stored file. */
        public readonly int $bytes,
    ) {}

    /** Most callers only want the URL, so let this stand in for it. */
    public function __toString(): string
    {
        return $this->url;
    }
}
