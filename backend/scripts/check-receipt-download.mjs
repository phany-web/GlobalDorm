/**
 * Checks the receipt download before anything ships.
 *
 * A payer who has just handed over money wants the slip - as a PDF for the
 * records, or a PNG to send to a parent. That file is produced in the browser
 * with no library: the slip is painted on a canvas, and the canvas becomes a
 * one-page PDF by hand (`resources/js/utils/pdfFromJpeg.js`). Two things can go
 * wrong there and both are invisible on screen: a PDF whose cross-reference
 * table points at the wrong bytes (opens in Chrome, refuses in a bank's viewer),
 * and a slip that is cut off because the canvas was sized before the layout was
 * measured.
 *
 * So this runs the real modules - not copies - under a stub canvas, and reads
 * the produced PDF byte by byte:
 *
 *   1. the PDF is a valid 1.4 file: header, five objects, xref, trailer, EOF
 *   2. every xref offset really lands on its `N 0 obj`
 *   3. the page is 80 mm wide and keeps the slip's ratio
 *   4. the JPEG is in there once, with `/DCTDecode` and the right `/Length`
 *   5. both downloads hand the browser a file name it can save
 *   6. `PaySheet.vue` offers the buttons, and the KHQR lands on the slip
 *
 * Run with: npm run check:receipt
 */
import fs from 'node:fs';

const results = [];

function check(label, ok, detail = '') {
    results.push({ ok, label, detail });
    console.log(`${ok ? 'PASS' : 'FAIL'}  ${label}${detail ? `  (${detail})` : ''}`);
}

const slipPath = new URL('../resources/js/utils/receiptSlip.js', import.meta.url);
const pdfPath = new URL('../resources/js/utils/pdfFromJpeg.js', import.meta.url);
const sfc = fs.readFileSync(new URL('../resources/js/components/PaySheet.vue', import.meta.url), 'utf8');

/* ------------------------------------------------------- a canvas, faked */

/** Any JPEG will do: the writer must never look inside these bytes. */
const FAKE_JPEG = new Uint8Array([0xff, 0xd8, 0xff, 0xe0, 0x00, 0x10, 0x4a, 0x46, 0x49, 0x46, 0xff, 0xd9]);

class StubContext {
    constructor() {
        this.font = '10px sans-serif';
    }

    /** Widths proportional to the font size, which is all a layout needs. */
    measureText(text) {
        const size = Number((/(\d+(?:\.\d+)?)px/.exec(this.font) || [])[1] || 10);

        return { width: String(text).length * size * 0.56 };
    }
}

[
    'save', 'restore', 'beginPath', 'closePath', 'moveTo', 'lineTo', 'stroke', 'fill',
    'rect', 'fillRect', 'strokeRect', 'arc', 'ellipse', 'roundRect', 'clip', 'translate',
    'scale', 'rotate', 'setLineDash', 'fillText', 'strokeText', 'drawImage',
].forEach((name) => {
    StubContext.prototype[name] = function noop() {};
});

const savedFiles = [];

function createCanvasStub() {
    const context = new StubContext();

    return {
        width: 300,
        height: 150,
        getContext: () => context,
        toBlob: (callback, type) => callback(new Blob([FAKE_JPEG], { type: type || 'image/png' })),
    };
}

function createElementStub(tag) {
    if (tag === 'canvas') return createCanvasStub();

    return {
        tag,
        click() {
            savedFiles.push(this.download);
        },
        remove() {},
    };
}

globalThis.document = {
    createElement: createElementStub,
    body: { appendChild() {}, removeChild() {} },
};

globalThis.URL.createObjectURL = () => 'blob:receipt';
globalThis.URL.revokeObjectURL = () => {};

class StubImage {
    constructor() {
        this.naturalWidth = 120;
        this.naturalHeight = 60;
    }

    set src(value) {
        this._src = value;
        queueMicrotask(() => this.onload?.());
    }

    get src() {
        return this._src;
    }
}

globalThis.Image = StubImage;

// The download schedules a late `revokeObjectURL`; run it now, not in 4s.
globalThis.setTimeout = (fn) => {
    fn();

    return 0;
};

const slip = await import(slipPath.href);
const pdf = await import(pdfPath.href);

/* --------------------------------------------------------- the slip itself */

const data = {
    paymentNumber: 'PAY-68F3A1B2C3',
    invoiceNumber: 'INV-2026-0410',
    dateTime: 'Oct 26, 2026, 09:41 AM',
    studentName: 'Sok Dara',
    roomLabel: 'Room A-203 · Bed 2',
    period: 'October 2026',
    items: [{ label: 'Room rent · October 2026', qty: '1', price: '$120.00', total: '$120.00', note: '' }],
    subtotal: '$120.00',
    discount: '',
    vat: '$0.00',
    total: '$120.00',
    totalKhr: '492,000៛',
    khrRate: '4,100',
    channel: 'Bakong KHQR',
    reference: 'b026283c',
    tendered: '$120.00',
    balance: '$0.00',
    notes: '',
    logoUrl: '/Logo/GlobalLogo.png',
};

const canvas = await slip.buildReceiptCanvas(data);

check('paints the slip at 3x the 80mm paper width', canvas.width === 1200, `width=${canvas.width}`);
check('sizes the canvas after measuring the layout', canvas.height > 320 * 3, `height=${canvas.height}`);

/* ------------------------------------------------------------ the PDF bytes */

const built = await slip.buildReceiptPdf(data);
const text = new TextDecoder('latin1').decode(built.bytes);

check('is a PDF 1.4 file', text.startsWith('%PDF-1.4\n'));
check('ends with the close marker', text.endsWith('%%EOF\n'));
check(
    'wraps exactly five objects',
    ['/Type /Catalog', '/Type /Pages', '/Type /Page ', '/Subtype /Image', '/Im0 Do'].every((needle) => text.includes(needle)),
);
check('embeds the picture as a JPEG', text.includes('/Filter /DCTDecode'));
check('declares the JPEG length', text.includes(`/Length ${FAKE_JPEG.length} >>`), `jpeg=${FAKE_JPEG.length} bytes`);

const startxref = Number((/startxref\n(\d+)\n%%EOF\n$/.exec(text) || [])[1]);
check('points startxref at the table', text.slice(startxref, startxref + 4) === 'xref', `startxref=${startxref}`);

const offsets = [...text.matchAll(/^(\d{10}) 00000 n $/gm)].map((match) => Number(match[1]));

check('lists five objects in the table', offsets.length === 5, `entries=${offsets.length}`);

const misplaced = offsets
    .map((offset, index) => (text.startsWith(`${index + 1} 0 obj`, offset) ? null : index + 1))
    .filter(Boolean);

check('every offset lands on its object', misplaced.length === 0, `bad=${misplaced.join(',') || 'none'}`);

/** Viewers read the JPEG straight out of the stream, so it must be untouched. */
function containsSequence(haystack, needle) {
    outer: for (let i = 0; i <= haystack.length - needle.length; i += 1) {
        for (let j = 0; j < needle.length; j += 1) {
            if (haystack[i + j] !== needle[j]) continue outer;
        }

        return true;
    }

    return false;
}

check('stores the JPEG bytes verbatim', containsSequence(built.bytes, FAKE_JPEG));
check('page is 80mm wide', built.pageWidth === 226.77, `width=${built.pageWidth}`);

const expectedHeight = Math.round(226.77 * (canvas.height / canvas.width) * 100) / 100;

check(
    'page keeps the slip ratio',
    Math.abs(built.pageHeight - expectedHeight) < 0.05,
    `${built.pageHeight} vs ${expectedHeight}`,
);

/* -------------------------------------------------------- the two downloads */

const pdfName = await slip.downloadReceiptPdf(data);

check('the PDF download is named after the receipt', pdfName === 'Receipt-PAY-68F3A1B2C3.pdf', pdfName);
check('the browser was handed that file', savedFiles.at(-1) === pdfName, `saved=${savedFiles.at(-1)}`);

const pngName = await slip.downloadReceiptImage(data);

check('the image download is named after the receipt', pngName === 'Receipt-PAY-68F3A1B2C3.png', pngName);
check('the browser was handed that file too', savedFiles.at(-1) === pngName, `saved=${savedFiles.at(-1)}`);

check(
    'a messy number still makes a safe file name',
    slip.receiptFileName({ paymentNumber: 'PAY/2026 #41' }, 'pdf') === 'Receipt-PAY-2026-41.pdf',
    slip.receiptFileName({ paymentNumber: 'PAY/2026 #41' }, 'pdf'),
);
check('no number at all still makes a file name', slip.receiptFileName({}, 'pdf') === 'Receipt-PAYMENT.pdf');

/* ---------------------------------------------------------------- the writer */

const tiny = new Uint8Array([0xff, 0xd8, 0xff, 0xd9]);
const square = pdf.jpegToPdfBytes(tiny, 100, 200, { pageWidth: 200 });

check(
    'a custom page width scales the height',
    square.pageWidth === 200 && square.pageHeight === 400,
    `${square.pageWidth}x${square.pageHeight}`,
);

let refusedEmpty = false;
try {
    pdf.jpegToPdfBytes(new Uint8Array(), 10, 10);
} catch {
    refusedEmpty = true;
}
check('refuses empty bytes instead of writing a broken file', refusedEmpty);

let refusedSize = false;
try {
    pdf.jpegToPdfBytes(tiny, 0, 10);
} catch {
    refusedSize = true;
}
check('refuses a page with no size', refusedSize);

/* ---------------------------------------------------- the sheet that offers it */

check('the sheet imports the download helper', sfc.includes("from '~/utils/receiptSlip'"));
check('a Download PDF button exists', sfc.includes('Download PDF') && sfc.includes("downloadReceipt('pdf')"));
check('a Save Image button exists', sfc.includes('Save Image') && sfc.includes("downloadReceipt('image')"));
check('both buttons stop while one is working', sfc.includes(':disabled="Boolean(downloading)"'));
check('the slip data is formatted once', sfc.includes('const receiptData = computed'));
check(
    'KHQR success lands on the slip',
    /closeTimeout = setTimeout\(\(\) => \{[\s\S]{0,200}?step\.value = 4;[\s\S]{0,120}?scrollReceiptToTop\(\);[\s\S]{0,40}?\}, 900\);/.test(sfc),
);
check(
    'the sheet stays open so the file can be saved',
    !/setTimeout\(\(\) => \{[\s\S]{0,200}?\bclose\(\);/.test(sfc),
);
check('the success flash no longer says the sheet is closing', !sfc.includes('Closing the KHQR'));
// The flag may still be *talked about* in the comment that explains the bug; it
// must never be *used*, because the dev server hands it over as `undefined`.
const flagLines = sfc.split('\n').filter((line) => line.includes('import.meta.client'));

check(
    'the flag is only mentioned in comments, never used',
    flagLines.every((line) => /^\s*(\*|\/\/|\/\*)/.test(line)),
    `${flagLines.length} mention(s)`,
);
check(
    'the renderer needs no library',
    fs.readFileSync(slipPath, 'utf8').split('\n').filter((line) => line.startsWith('import ')).length === 1,
);

const failed = results.filter((entry) => !entry.ok);

console.log(`\n${results.length - failed.length}/${results.length} passed`);

if (failed.length) process.exit(1);
