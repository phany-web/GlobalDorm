/**
 * Checks that a photo is stored as WebP, before anything ships.
 *
 * The problem this exists for: an upload can be accepted, saved and rendered -
 * so nothing ever complains - while every 4 MB phone photo of an identity card
 * stays 4 MB. Re-encoding happens in exactly one place (`App\Services\WebpImage`,
 * reached only through `MediaStorage`), and that place is only as good as the
 * PHP around it: the image has to be built with libwebp, or GD cannot write the
 * format and the app quietly keeps the original file instead.
 *
 *   1. the Docker image installs libwebp, builds GD with WebP support, and has exif
 *   2. every upload still goes through MediaStorage - no controller writes a file itself
 *   3. MediaStorage converts in one place and lets go of the temp copy
 *   4. what is recorded is what was stored, not what the browser reported
 *   5. on this machine's PHP, a real JPEG really does come out as a smaller WebP
 *
 * Run with: npm run check:webp
 */
import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const read = (relative) => fs.readFileSync(path.join(root, relative), 'utf8');

const results = [];
const check = (name, ok, extra = '') => {
    results.push({ name, ok });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${name}${extra ? '  -> ' + extra : ''}`);
};

// 1. The image the app actually runs in.
const dockerfile = read('../docker/Dockerfile');
check('the Docker image installs libwebp', /^\s*libwebp-dev\b/m.test(dockerfile));
check(
    'and GD is built with WebP support',
    /docker-php-ext-configure gd[^;]*--with-webp/.test(dockerfile),
    'needs: docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp',
);

// A JPEG records "this was taken sideways" in a tag a viewer applies; a WebP
// has no such tag, so the pixels have to be turned before they are encoded.
const EXTENSIONS = (/docker-php-ext-install[^;]*;/.exec(dockerfile) || [''])[0];
check(
    'and exif is there to say which way up a photo was',
    /\bexif\b/.test(EXTENSIONS),
    'without it a portrait photo is stored on its side',
);

// 2. One door for uploads: a controller that stores a file itself would skip
// the conversion and put a JPEG on the disk again.
const controllers = fs
    .readdirSync(path.join(root, 'app/Http/Controllers/Api'))
    .filter((file) => file.endsWith('.php'));

const stashing = controllers.filter((file) =>
    // "MediaStorage::put(" also ends in "Storage::put(", hence the lookbehind:
    // the point of this check is a controller writing a file on its own.
    /->storeAs?\(|(?<![A-Za-z])Storage::(disk\([^)]*\)->)?put\(|(?<![A-Za-z])Uploader::upload\(/.test(
        read(`app/Http/Controllers/Api/${file}`),
    ),
);
check(
    'no controller writes an upload itself',
    stashing.length === 0,
    stashing.join(', ') || `${controllers.length} controllers, all through MediaStorage`,
);

// 3. The conversion, and the temp file it leaves behind.
const storage = read('app/Services/MediaStorage.php');
check('put() stores through store()', storage.includes('return self::store($file, $folder)->url;'));
check(
    'a photo is converted on the way in, in one place',
    (storage.match(/WebpImage::convert\(/g) || []).length === 2,
    'store() and putLocalPath()',
);
check('and the temp copy is deleted afterwards', (storage.match(/unlink\(\$webp\['path'\]\)/g) || []).length === 2);

// 4. A row that says "jpg" while the file is a WebP would name a bad download.
const chat = read('app/Http/Controllers/Api/ChatController.php');
const documents = read('app/Http/Controllers/Api/DocumentController.php');
check(
    'a chat picture records the type and size that were stored',
    chat.includes('$stored->mime') && chat.includes('$stored->bytes'),
);
check('a document records the extension it was stored with', /'file_type' => \$stored->extension/.test(documents));

// 5. The real thing: a JPEG in, a WebP out, on the PHP that is installed here.
function php(expression) {
    return execFileSync('php', ['-r', expression], { cwd: root, encoding: 'utf8' });
}

let live;
try {
    live = JSON.parse(php(`
        require 'vendor/autoload.php';

        $source = tempnam(sys_get_temp_dir(), 'webp-check-').'.jpg';
        $image = imagecreatetruecolor(900, 600);
        imagefilledrectangle($image, 0, 0, 900, 600, imagecolorallocate($image, 240, 240, 240));
        imagefilledrectangle($image, 20, 20, 420, 320, imagecolorallocate($image, 20, 80, 200));
        imagejpeg($image, $source, 92);
        imagedestroy($image);

        $before = filesize($source);
        $result = App\\Services\\WebpImage::convert($source, 'image/jpeg', 'check.jpg');

        if ($result === null) {
            echo json_encode([
                'webp' => function_exists('imagewebp'),
                'exif' => function_exists('exif_read_data'),
                'converted' => false,
            ]);
        } else {
            $size = getimagesize($result['path']);
            echo json_encode([
                'webp' => function_exists('imagewebp'),
                'exif' => function_exists('exif_read_data'),
                'converted' => true,
                'format' => $size[2] === IMAGETYPE_WEBP ? 'webp' : image_type_to_extension($size[2]),
                'width' => $size[0],
                'height' => $size[1],
                'name' => $result['name'],
                'before' => $before,
                'after' => filesize($result['path']),
            ]);
            unlink($result['path']);
        }

        unlink($source);
    `));
} catch (error) {
    live = { error: String(error.stderr || error.message || 'php not found') };
}

check('this PHP can write WebP', live.webp === true, live.error || 'imagewebp() is available');
check(
    'this PHP can read the note that says which way up a photo was',
    live.exif === true,
    live.error || 'exif_read_data() is available (php.ini: extension=exif)',
);
check(
    'a JPEG really comes out as a WebP of the same picture',
    live.converted === true && live.format === 'webp' && live.width === 900 && live.height === 600,
    live.converted ? `${live.format} ${live.width}x${live.height}` : live.error || 'left unconverted',
);
check(
    '...and it is smaller than the JPEG it came from',
    live.converted === true && live.after > 0 && live.after < live.before,
    live.converted ? `${live.before} -> ${live.after} bytes` : '',
);
check('...and it keeps a recognisable name', live.name === 'check.webp', live.name || '');

const failed = results.filter((r) => !r.ok);
console.log(`\n${results.length - failed.length}/${results.length} passed`);
if (failed.length) process.exit(1);
