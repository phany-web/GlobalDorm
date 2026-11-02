/**
 * Checks that a photo is stored as WebP, before anything ships.
 *
 * The problem this exists for: an upload can be accepted, saved and rendered -
 * so nothing ever complains - while every 10 MB phone photo stays 10 MB.
 * Shrinking happens in exactly one place (`App\Services\WebpImage`, reached only
 * through `MediaStorage`): the longest side is capped at 1600 px and the pixels
 * are re-encoded as WebP, and that place is only as good as the PHP around it -
 * the image has to be built with libwebp, or GD cannot write the format and the
 * app quietly keeps the original file instead.
 *
 *   1. the Docker image installs libwebp, builds GD with WebP support, and has exif
 *   2. every upload still goes through MediaStorage - no controller writes a file itself
 *   3. MediaStorage converts in one place and lets go of the temp copy
 *   4. what is recorded is what was stored, not what the browser reported
 *   5. the API, the page and the containers all accept a 10 MB photo, and none
 *      of them draws a stricter line behind the others' backs
 *   6. on this machine's PHP, a real JPEG really does come out as a smaller WebP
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

// 5. The ceiling: 10 MB in. The API, the page and the containers must all say
// the same number, or the strictest of them silently wins.
const auth = read('app/Http/Controllers/Api/AuthController.php');
const profile = read('app/Http/Controllers/Api/ProfileController.php');
const maintenance = read('app/Http/Controllers/Api/MaintenanceController.php');
const register = read('resources/js/pages/register.vue');
check(
    'every photo field takes a 10 MB file',
    (auth.match(/file\|max:10240\|photo/g) || []).length === 5 &&
        (profile.match(/file\|max:10240\|photo/g) || []).length === 5 &&
        (maintenance.match(/file\|max:10240\|photo/g) || []).length === 1 &&
        !/image\|max:/.test(auth + profile + maintenance),
    'registration, profile and maintenance photos share one ceiling and one rule',
);
const provider = read('app/Providers/AppServiceProvider.php');
check(
    'HEIC is a photo to the API, which the image rule never agreed with',
    /Validator::extend\(\s*'photo'/.test(provider) && /ftyp\(heic\|heix\|heif\|hevc\|hevx\|mif1\|msf1\)/.test(provider),
    'the iPhone container is recognised from its ftyp box, not from GD',
);
check(
    'the register page lets HEIC through too, whatever mime the picker reports',
    register.includes('.heic,.heif') && /\.\(heic\|heif\)\$\/i\.test\(file\.name\)/.test(register),
    'the picker offers it and the page reads the extension when the type is empty',
);
const heic = read('resources/js/utils/heic.js');
check(
    'the browser converts the HEIC, because an <img> cannot draw one',
    heic.includes("await import('heic-to')") &&
        heic.includes("type: 'image/webp'") &&
        register.includes('readablePhoto'),
    'what is previewed and what is uploaded are the same WebP',
);
check(
    'and the 3 MB decoder is only fetched once an iPhone photo arrives',
    /await import\('heic-to'\)/.test(heic) && !/^\s*import[^;]*heic-to/m.test(heic),
    'a student with a JPEG never downloads libheif at all',
);
check(
    'heic-to is pinned in package.json, so a fresh build always has it',
    /"heic-to":/.test(read('package.json')),
);
check(
    'the register page stops the same 10 MB, said the same way',
    /MAX_PHOTO = 10 \* 1024 \* 1024/.test(register) && register.includes('under 10 MB'),
    'one ceiling, said twice: the page before the upload, the API after it',
);
const webpImage = read('app/Services/WebpImage.php');
check(
    'the encoder caps the longest side at 1600 px',
    /MAX_EDGE = 1600/.test(webpImage) && /imagescale/.test(webpImage),
    'a 12 MP photo is shrunk before it is uploaded, whatever the phone sent',
);
check(
    'and Cloudinary turns HEIC into a WebP every browser can draw',
    storage.includes("'heic', 'heif'") && storage.includes("'$1/f_webp,q_auto/'"),
    'the stored URL carries the transcode, so <img> works on every device',
);
const phpIni = read('../docker/php/php.ini');
const nginxConf = read('../docker/nginx/default.conf');
check(
    'PHP and nginx have room for the 10 MB photo',
    phpIni.includes('upload_max_filesize = 12M') &&
        phpIni.includes('post_max_size = 64M') &&
        nginxConf.includes('client_max_body_size 64M'),
    'five photos can travel in one registration request',
);

// 6. The real thing: a JPEG in, a WebP out, on the PHP that is installed here.
function php(expression) {
    return execFileSync('php', ['-r', expression], { cwd: root, encoding: 'utf8' });
}

let live;
try {
    live = JSON.parse(php(`
        require 'vendor/autoload.php';

        $source = tempnam(sys_get_temp_dir(), 'webp-check-').'.jpg';
        $image = imagecreatetruecolor(2400, 1200);
        imagefilledrectangle($image, 0, 0, 2400, 1200, imagecolorallocate($image, 240, 240, 240));
        imagefilledrectangle($image, 60, 60, 1260, 960, imagecolorallocate($image, 20, 80, 200));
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
    'a huge JPEG comes out as a WebP capped at 1600 on the longest side',
    live.converted === true && live.format === 'webp' && live.width === 1600 && live.height === 800,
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
