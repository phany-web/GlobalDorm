/**
 * A one-page PDF wrapped around a JPEG, with no library behind it.
 *
 * A receipt is a picture once the browser has painted it (see `receiptSlip.js`),
 * and a picture is all a PDF needs to carry: a page, a `/XObject` image with a
 * `/DCTDecode` filter - the filter that means "these bytes are already a JPEG,
 * hand them to the viewer untouched" - and one content stream placing it across
 * the whole page. That is the entire 1.4 file format we need, so the project
 * gains a real `.pdf` download without pulling in 30 MB of PDF toolkit.
 *
 * Everything here is pure: bytes in, bytes out, no DOM, so
 * `scripts/check-receipt-download.mjs` can read the result and check every
 * offset in it under Node.
 */

const encoder = new TextEncoder();

/** Points are 1/72 inch: 80 mm of thermal paper is 226.77 of them. */
export const SLIP_WIDTH_PT = 226.77;

function round2(value) {
    return Math.round(value * 100) / 100;
}

/**
 * Wrap JPEG bytes in a single-page PDF.
 *
 * @param {Uint8Array} jpeg   the encoded image (must start with 0xFF 0xD8)
 * @param {number}     width  image width in pixels, so the page can keep its ratio
 * @param {number}     height image height in pixels
 * @param {{ pageWidth?: number }} [options] page width in points (defaults to 80mm)
 * @returns {{ bytes: Uint8Array, pageWidth: number, pageHeight: number }}
 */
export function jpegToPdfBytes(jpeg, width, height, options = {}) {
    if (!(jpeg instanceof Uint8Array) || jpeg.length === 0) {
        throw new Error('jpegToPdfBytes needs the JPEG bytes.');
    }

    if (!(width > 0) || !(height > 0)) {
        throw new Error('jpegToPdfBytes needs the image size.');
    }

    const pageWidth = round2(options.pageWidth || SLIP_WIDTH_PT);
    const pageHeight = round2(pageWidth * (height / width));

    /** Every byte of the file, in order, so offsets are exact. */
    const parts = [];
    let offset = 0;

    const push = (part) => {
        const bytes = typeof part === 'string' ? encoder.encode(part) : part;
        parts.push(bytes);
        offset += bytes.length;
        return bytes.length;
    };

    const offsets = [];
    const object = (number, body) => {
        offsets[number] = offset;
        push(`${number} 0 obj\n${body}\nendobj\n`);
    };

    push('%PDF-1.4\n');

    object(1, '<< /Type /Catalog /Pages 2 0 R >>');
    object(2, '<< /Type /Pages /Kids [3 0 R] /Count 1 >>');
    object(
        3,
        `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${pageWidth} ${pageHeight}] `
            + '/Resources << /XObject << /Im0 4 0 R >> /ProcSet [/PDF /ImageC] >> '
            + '/Contents 5 0 R >>',
    );

    // The image stream: header, the JPEG itself, then the end marker. `/Length`
    // counts the JPEG only - the newline after it is ours, not the stream's.
    offsets[4] = offset;
    push(
        '4 0 obj\n'
            + '<< /Type /XObject /Subtype /Image '
            + `/Width ${Math.round(width)} /Height ${Math.round(height)} `
            + '/ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode '
            + `/Length ${jpeg.length} >>\nstream\n`,
    );
    push(jpeg);
    push('\nendstream\nendobj\n');

    // `W 0 0 H 0 0 cm` scales the unit square to the page, `/Im0 Do` stamps it.
    const content = `q\n${pageWidth} 0 0 ${pageHeight} 0 0 cm\n/Im0 Do\nQ\n`;
    object(5, `<< /Length ${content.length} >>\nstream\n${content}endstream`);

    const xrefStart = offset;
    let xref = 'xref\n0 6\n0000000000 65535 f \n';

    for (let number = 1; number <= 5; number += 1) {
        xref += `${String(offsets[number]).padStart(10, '0')} 00000 n \n`;
    }

    push(xref);
    push(`trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n${xrefStart}\n%%EOF\n`);

    const bytes = new Uint8Array(offset);
    let cursor = 0;
    parts.forEach((part) => {
        bytes.set(part, cursor);
        cursor += part.length;
    });

    return { bytes, pageWidth, pageHeight };
}
