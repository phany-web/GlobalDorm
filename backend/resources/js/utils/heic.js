/**
 * An iPhone photo is a HEIC, and almost nothing outside Safari can draw one.
 *
 * The API has always been able to take the file - it recognises the format from
 * its `ftyp` box rather than from GD (see AppServiceProvider::registerPhotoRule)
 * - but the browser that is showing the form cannot open it: an `<img>` pointed
 * at a HEIC paints an empty box with a broken-picture icon in it, which reads to
 * a student as "my photo did not upload" even when it did.
 *
 * So the file is converted here, before it is shown or sent. `heic-to` carries a
 * WebAssembly build of libheif (about 3 MB, inlined as base64 in one file) and
 * hands back a WebP; it is imported only when somebody actually picks a HEIC, so
 * a student with a JPEG never downloads any of it. What leaves the browser is
 * then an ordinary image that Chrome, GD and Cloudinary all read - which also
 * means the stored photo is small and displays everywhere afterwards.
 *
 * Nothing here touches the DOM, so the same shape works on the register page,
 * the profile page and a maintenance report.
 */

/** The extensions and the mime types two phones use for the same format. */
const HEIC_NAME = /\.(heic|heif)$/i;
const HEIC_MIME = /^image\/hei[cf]$/i;

/**
 * Does this file look like an iPhone photo?
 *
 * Browsers disagree about the mime type - some report `image/heic`, some report
 * nothing at all for it - so the extension is trusted too, the same way the API
 * reads the `ftyp` box instead of the name.
 *
 * @param {File|null|undefined} file
 * @returns {boolean}
 */
export function isHeic(file) {
    if (!file) return false;

    return HEIC_MIME.test(String(file.type || '')) || HEIC_NAME.test(String(file.name || ''));
}

/** `IMG_0421.HEIC` -> `IMG_0421.webp` */
function webpName(name) {
    const base = String(name || 'photo').replace(HEIC_NAME, '');

    return `${base || 'photo'}.webp`;
}

/**
 * What to show, and what to upload.
 *
 * Returns the file to send and a blob the browser can actually paint, so a
 * caller keeps one code path for every picture:
 *
 *     const { file, preview } = await readablePhoto(picked);
 *     photo.value = file;
 *     src.value = preview ? URL.createObjectURL(preview) : '';
 *
 * A HEIC comes back as a WebP (`file` is a new File, `preview` the same bytes).
 * Every other image is handed back untouched, with `preview === file`.
 *
 * `preview` is null when the conversion could not be done - a phone that cannot
 * fetch the decoder, or a file that only claims to be a HEIC. The original is
 * still uploaded in that case (the API takes HEIC and Cloudinary transcodes it),
 * the page just has no picture to show for it.
 *
 * @param {File} file
 * @param {{ quality?: number }} [options] WebP quality, 0..1
 * @returns {Promise<{ file: File, preview: Blob|null, converted: boolean, failed?: boolean }>}
 */
export async function readablePhoto(file, { quality = 0.9 } = {}) {
    if (!file || !isHeic(file)) {
        return { file, preview: file || null, converted: false };
    }

    try {
        const { heicTo } = await import('heic-to');
        const webp = await heicTo({ blob: file, type: 'image/webp', quality });

        return {
            file: new File([webp], webpName(file.name), {
                type: 'image/webp',
                lastModified: file.lastModified,
            }),
            preview: webp,
            converted: true,
        };
    } catch (error) {
        return { file, preview: null, converted: false, failed: true };
    }
}
