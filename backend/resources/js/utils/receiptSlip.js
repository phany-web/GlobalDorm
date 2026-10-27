/**
 * The POS receipt as a file the payer can keep.
 *
 * The on-screen slip is HTML, and HTML cannot be handed to someone as a
 * download. The project has no PDF toolkit and no `html2canvas`, so the slip is
 * painted a second time on a canvas (the same information, the same thermal
 * paper look) and that picture becomes either a `.png` or a real `.pdf` (via
 * `pdfFromJpeg.js`). Canvas text is drawn by the browser itself, so Khmer lines
 * render exactly as the system renders them on screen - nothing is transliterated
 * and no font has to be bundled.
 *
 * Nothing here talks to the network; the only import is the PDF writer.
 */
import { SLIP_WIDTH_PT, jpegToPdfBytes } from './pdfFromJpeg.js';

/** Logical slip width in px. 80 mm of paper, at 3x for print-quality output. */
const PAPER_WIDTH = 400;

const SCALE = 3;

const PAD = 26;

const INK = '#0f172a';

const MUTED = '#64748b';

const FAINT = '#94a3b8';

const RULE = 'rgba(15, 23, 42, 0.22)';

const SANS = '"Segoe UI", system-ui, -apple-system, "Khmer OS", "Khmer UI", sans-serif';

/** Khmer is in the stack too, so a mixed line never falls back to boxes. */
const MONO = 'ui-monospace, "Cascadia Mono", Consolas, "Khmer OS", "Khmer UI", monospace';

const INNER = PAPER_WIDTH - PAD * 2;

/** Item table columns: how wide a description may be, and where the money ends. */
const COL_LABEL = 150;

const COL_QTY = 218;

const COL_PRICE = 286;

const COL_TOTAL = PAPER_WIDTH - PAD;

/** The logo is optional: a missing file must not cost the payer the receipt. */
function loadLogo(url) {
    return new Promise((resolve) => {
        if (!url || typeof Image === 'undefined') {
            resolve(null);
            return;
        }

        const image = new Image();

        image.onload = () => resolve(image);
        image.onerror = () => resolve(null);
        image.src = url;
    });
}

function wrapText(context, text, maxWidth) {
    const words = String(text ?? '').split(/\s+/).filter(Boolean);

    if (!words.length) return [''];

    const lines = [];
    let current = '';

    words.forEach((word) => {
        const candidate = current ? `${current} ${word}` : word;

        if (context.measureText(candidate).width <= maxWidth || !current) {
            current = candidate;
            return;
        }

        lines.push(current);
        current = word;
    });

    if (current) lines.push(current);

    return lines;
}

/** One line that has to fit: shrink to an ellipsis rather than run off the paper. */
function fitText(context, text, maxWidth) {
    const value = String(text ?? '');

    if (context.measureText(value).width <= maxWidth) return value;

    let cut = value;

    while (cut.length > 1 && context.measureText(`${cut}…`).width > maxWidth) {
        cut = cut.slice(0, -1);
    }

    return `${cut}…`;
}

function roundRect(context, x, y, width, height, radius) {
    if (typeof context.roundRect === 'function') {
        context.beginPath();
        context.roundRect(x, y, width, height, radius);
        return;
    }

    context.beginPath();
    context.rect(x, y, width, height);
}

function canvasToBlob(canvas, type, quality) {
    if (typeof canvas.convertToBlob === 'function') {
        return canvas.convertToBlob({ type, quality });
    }

    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (blob) => (blob ? resolve(blob) : reject(new Error('The receipt could not be turned into a file.'))),
            type,
            quality,
        );
    });
}

function saveBlob(blob, fileName) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');

    link.href = url;
    link.download = fileName;
    link.rel = 'noopener';
    document.body.appendChild(link);
    link.click();
    link.remove();

    // Safari needs the URL to outlive the click; Chrome ignores a late revoke.
    setTimeout(() => URL.revokeObjectURL(url), 4000);
}

/**
 * `Receipt-PAY-68f3a1.pdf` - what a file manager on a phone can still read out.
 */
export function receiptFileName(data, extension) {
    const number = String(data?.paymentNumber || 'PAYMENT')
        .replace(/[^A-Za-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    return `Receipt-${number || 'PAYMENT'}.${extension}`;
}

/**
 * A pen for a slip that is drawn twice.
 *
 * The height of a slip depends on how far its text wraps, so it cannot be known
 * before the slip has been laid out - and a canvas cannot be resized after it
 * has been painted. The layout therefore runs once with no target (measuring
 * only: the cursor still moves, because every width comes from a probe canvas)
 * and once more for real, on a canvas tall enough to hold it.
 */
function createPainter(target) {
    const probeCanvas = document.createElement('canvas');

    probeCanvas.width = PAPER_WIDTH;
    probeCanvas.height = 16;

    const probe = probeCanvas.getContext('2d');

    let y = PAD;

    const fontOf = (size, weight, family) => `${weight} ${size}px ${family}`;

    const setFont = (size, weight, family) => {
        const value = fontOf(size, weight, family);

        probe.font = value;

        if (target) target.font = value;
    };

    const widthOf = (text) => probe.measureText(String(text)).width;

    return {
        get y() {
            return y;
        },

        /** A logo, if the file was there. Skipped entirely when it was not. */
        image(image, { height = 34, gapAfter = 8 } = {}) {
            if (!image) return;

            if (target) {
                const ratio = (image.naturalWidth || image.width || 1)
                    / (image.naturalHeight || image.height || 1);
                const drawn = Math.min(height * ratio, INNER);

                target.drawImage(image, PAD + (INNER - drawn) / 2, y, drawn, height);
            }

            y += height + gapAfter;
        },

        gap(pixels) {
            y += pixels;
        },

        /** Free text, wrapped to the paper, centred or flush. */
        text(value, options = {}) {
            const {
                size = 11,
                weight = '400',
                family = MONO,
                color = INK,
                align = 'left',
                leading = 1.45,
                maxWidth = INNER,
                gapAfter = 0,
            } = options;

            setFont(size, weight, family);

            const lines = wrapText(probe, value, maxWidth);
            const step = size * leading;

            if (target) {
                target.fillStyle = color;
                target.textBaseline = 'top';
                target.textAlign = align;

                const anchor = align === 'right' ? PAD + INNER : align === 'center' ? PAD + INNER / 2 : PAD;

                lines.forEach((line, index) => {
                    target.fillText(line, anchor, y + index * step);
                });
            }

            y += step * lines.length + gapAfter;
        },

        /** `label ............ value`: the shape most of a receipt is made of. */
        row(label, value, options = {}) {
            const {
                size = 10.5,
                labelColor = FAINT,
                valueColor = INK,
                valueWeight = '700',
                family = MONO,
                gapAfter = 4,
            } = options;

            const name = String(label ?? '').toUpperCase();

            setFont(size, '600', family);

            const labelWidth = widthOf(name);

            setFont(size, valueWeight, family);

            const shown = fitText(probe, value, Math.max(INNER - labelWidth - 12, 24));

            if (target) {
                target.textBaseline = 'top';
                target.textAlign = 'left';
                target.fillStyle = labelColor;
                target.font = fontOf(size, '600', family);
                target.fillText(name, PAD, y);

                target.textAlign = 'right';
                target.fillStyle = valueColor;
                target.font = fontOf(size, valueWeight, family);
                target.fillText(shown, PAD + INNER, y);
            }

            y += size * 1.4 + gapAfter;
        },

        divider({ gapBefore = 8, gapAfter = 8 } = {}) {
            y += gapBefore;

            if (target) {
                target.save();
                target.strokeStyle = RULE;
                target.lineWidth = 1;
                target.setLineDash([4, 4]);
                target.beginPath();
                target.moveTo(PAD, y + 0.5);
                target.lineTo(PAD + INNER, y + 0.5);
                target.stroke();
                target.restore();
            }

            y += gapAfter;
        },

        /** The header band of the itemised table. */
        itemHeader({ size = 8.5, family = MONO, gapAfter = 4 } = {}) {
            const cells = [
                ['Item Description', PAD, 'left'],
                ['Qty', COL_QTY, 'right'],
                ['Price', COL_PRICE, 'right'],
                ['Total', COL_TOTAL, 'right'],
            ];

            if (target) {
                target.textBaseline = 'top';
                target.textAlign = 'left';
                target.font = fontOf(size, '700', family);
                target.fillStyle = FAINT;

                cells.forEach(([label, x, align]) => {
                    target.textAlign = align;
                    target.fillText(label.toUpperCase(), x, y);
                });

                target.strokeStyle = RULE;
                target.lineWidth = 1;
                target.setLineDash([]);
                target.beginPath();
                target.moveTo(PAD, y + size * 1.7);
                target.lineTo(COL_TOTAL, y + size * 1.7);
                target.stroke();
            }

            y += size * 1.7 + 5 + gapAfter;
        },

        /** One charge: a wrapped description on the left, money on the right. */
        item(entry, { size = 10, family = MONO, gapAfter = 4 } = {}) {
            setFont(size, '600', family);

            const lines = wrapText(probe, entry.label, COL_LABEL);
            const step = size * 1.35;
            const height = step * lines.length + (entry.note ? 11 : 0);

            if (target) {
                target.textBaseline = 'top';
                target.textAlign = 'left';
                target.fillStyle = INK;
                target.font = fontOf(size, '600', family);
                lines.forEach((line, index) => {
                    target.fillText(line, PAD, y + index * step);
                });

                target.textAlign = 'right';
                target.fillStyle = MUTED;
                target.font = fontOf(size, '500', family);
                target.fillText(String(entry.qty ?? '1'), COL_QTY, y);
                target.fillText(String(entry.price ?? ''), COL_PRICE, y);

                target.fillStyle = INK;
                target.font = fontOf(size, '700', family);
                target.fillText(String(entry.total ?? ''), COL_TOTAL, y);

                if (entry.note) {
                    target.textAlign = 'left';
                    target.fillStyle = '#047857';
                    target.font = fontOf(8.5, '600', family);
                    target.fillText(String(entry.note), PAD, y + step * lines.length + 2);
                }
            }

            y += height + gapAfter;
        },

        /** The stamped "PAID IN FULL · បង់រួចរាល់" box. */
        badge(value, options = {}) {
            const {
                size = 10,
                color = '#047857',
                border = '#10b981',
                fill = 'rgba(16, 185, 129, 0.10)',
                family = MONO,
                gapBefore = 4,
                gapAfter = 4,
                padX = 12,
                padY = 6,
            } = options;

            setFont(size, '700', family);

            const boxWidth = Math.min(widthOf(value) + padX * 2, INNER);
            const boxHeight = size + padY * 2;

            y += gapBefore;

            if (target) {
                const x = PAD + (INNER - boxWidth) / 2;

                target.save();
                roundRect(target, x, y, boxWidth, boxHeight, 6);
                target.fillStyle = fill;
                target.fill();
                target.setLineDash([4, 3]);
                target.strokeStyle = border;
                target.lineWidth = 1.2;
                target.stroke();
                target.restore();

                target.textBaseline = 'top';
                target.textAlign = 'center';
                target.fillStyle = color;
                target.font = fontOf(size, '700', family);
                target.fillText(String(value), PAD + INNER / 2, y + padY, boxWidth - padX);
            }

            y += boxHeight + gapAfter;
        },

        /** The black "TOTAL SETTLED" plate, with its riel line underneath. */
        totalPlate({ title, amount, noteLabel, noteValue, gapBefore = 8, gapAfter = 8 }) {
            const height = 56;

            y += gapBefore;

            if (target) {
                roundRect(target, PAD, y, INNER, height, 12);
                target.fillStyle = INK;
                target.fill();

                target.textBaseline = 'top';
                target.textAlign = 'left';
                target.fillStyle = 'rgba(255, 255, 255, 0.82)';
                target.font = fontOf(9.5, '700', MONO);
                target.fillText(String(title).toUpperCase(), PAD + 14, y + 11);

                target.textAlign = 'right';
                target.fillStyle = '#ffffff';
                target.font = fontOf(20, '800', MONO);
                target.fillText(String(amount), PAD + INNER - 14, y + 8);

                target.textAlign = 'left';
                target.fillStyle = 'rgba(255, 255, 255, 0.62)';
                target.font = fontOf(8.5, '500', MONO);
                target.fillText(String(noteLabel), PAD + 14, y + 38);

                target.textAlign = 'right';
                target.fillStyle = '#34d399';
                target.font = fontOf(10.5, '700', MONO);
                target.fillText(String(noteValue), PAD + INNER - 14, y + 36.5);
            }

            y += height + gapAfter;
        },

        /** A decorative barcode, seeded by the receipt number so it never moves. */
        bars(seed, { height = 30, gapBefore = 10, gapAfter = 6 } = {}) {
            const source = String(seed || 'GSCDORM');

            y += gapBefore;

            if (target) {
                const bars = [];

                for (let index = 0; index < 48; index += 1) {
                    const code = source.charCodeAt(index % source.length) + index * 7;
                    const width = code % 5 === 0 ? 3 : code % 3 === 0 ? 2 : 1;

                    bars.push({ width, ink: index % 5 !== 0 });
                }

                const total = bars.reduce((sum, bar) => sum + bar.width, 0);
                let x = PAD + (INNER - total) / 2;

                target.fillStyle = INK;
                bars.forEach((bar) => {
                    if (bar.ink) target.fillRect(x, y, bar.width, height);
                    x += bar.width;
                });
            }

            y += height + gapAfter;
        },
    };
}

/**
 * Lay the whole slip out on `pen`.
 *
 * It runs twice per export (measure, then draw), so it must stay free of
 * randomness and side effects - the second pass has to land line for line on
 * the height the first pass promised.
 */
function layoutSlip(data, pen, logo) {
    pen.image(logo, { height: 34, gapAfter: 10 });

    pen.text('GSCDORM STUDENT HOUSING', { size: 13, weight: '800', align: 'center', gapAfter: 3 });
    pen.text('Global Student Centre · Toul Kork', {
        size: 10.5,
        weight: '500',
        family: SANS,
        color: MUTED,
        align: 'center',
        gapAfter: 1,
    });
    pen.text('Phnom Penh, Cambodia · Tel: +855 (0) 23 888 999', {
        size: 9.5,
        family: SANS,
        color: FAINT,
        align: 'center',
        gapAfter: 6,
    });
    pen.text('POS TERMINAL #01 · CASHIER RECEIPT', {
        size: 8.5,
        weight: '700',
        color: MUTED,
        align: 'center',
        gapAfter: 2,
    });

    pen.divider({ gapBefore: 8, gapAfter: 8 });

    pen.badge(data.stamp || 'PAID IN FULL · បង់រួចរាល់', { gapBefore: 0, gapAfter: 2 });

    pen.divider({ gapBefore: 8, gapAfter: 8 });

    pen.row('Receipt No', data.paymentNumber);
    pen.row('Invoice No', data.invoiceNumber);
    pen.row('Date / Time', data.dateTime);
    pen.row('Resident', data.studentName);
    pen.row('Room & Bed', data.roomLabel);
    pen.row('Billing Period', data.period);

    if (data.notes) pen.row('Note', data.notes);

    pen.divider({ gapBefore: 4, gapAfter: 8 });

    pen.itemHeader();

    const items = data.items?.length
        ? data.items
        : [{ label: 'Dormitory fee', price: data.subtotal, total: data.subtotal }];

    items.forEach((entry) => pen.item(entry));

    pen.divider({ gapBefore: 4, gapAfter: 8 });

    pen.row('Subtotal', data.subtotal);

    if (data.discount) pen.row('Discount', data.discount, { valueColor: '#047857' });

    pen.row('VAT / Tax (0%)', data.vat || '$0.00', { valueColor: MUTED, valueWeight: '600', gapAfter: 2 });

    pen.totalPlate({
        title: 'Total Settled (USD)',
        amount: data.total,
        noteLabel: `KHR Equivalent (@ ${data.khrRate}៛)`,
        noteValue: data.totalKhr,
        gapBefore: 8,
        gapAfter: 6,
    });

    pen.row('Payment Channel', data.channel);

    if (data.reference) pen.row('Txn Reference', data.reference);

    pen.row('Tendered', data.tendered);
    pen.row('Balance Remaining', data.balance || '$0.00', { valueColor: '#047857', gapAfter: 2 });

    pen.divider({ gapBefore: 8, gapAfter: 6 });

    pen.bars(data.paymentNumber);

    pen.text(`*${data.paymentNumber}*`, { size: 8.5, weight: '700', color: MUTED, align: 'center', gapAfter: 10 });

    pen.text('*** សូមអរគុណ / THANK YOU! ***', {
        size: 10,
        weight: '700',
        family: SANS,
        align: 'center',
        gapAfter: 2,
    });
    pen.text('Please keep this official receipt for room records.', {
        size: 9,
        family: SANS,
        color: MUTED,
        align: 'center',
        gapAfter: 1,
    });
    pen.text('GSCDorm Cloud POS · Verified NBC Switch', {
        size: 8.5,
        family: SANS,
        color: FAINT,
        align: 'center',
    });
}

/**
 * Paint the slip and hand back the canvas behind it.
 *
 * @param {object} data  what `receiptData` in `PaySheet.vue` builds
 * @param {{ scale?: number, logoUrl?: string }} [options]
 * @returns {Promise<HTMLCanvasElement>}
 */
export async function buildReceiptCanvas(data, options = {}) {
    const slip = data || {};
    const scale = options.scale || SCALE;
    const logo = await loadLogo(options.logoUrl ?? slip.logoUrl);

    // Pass 1: measure. Nothing is painted, but every cursor step is taken.
    const measuring = createPainter(null);

    layoutSlip(slip, measuring, logo);

    const height = Math.max(Math.round(measuring.y + PAD), 320);

    const canvas = document.createElement('canvas');

    canvas.width = Math.round(PAPER_WIDTH * scale);
    canvas.height = Math.round(height * scale);

    const context = canvas.getContext('2d');

    context.save();
    context.scale(scale, scale);
    context.fillStyle = '#ffffff';
    context.fillRect(0, 0, PAPER_WIDTH, height);

    // Pass 2: draw, now that the paper is known to be tall enough.
    layoutSlip(slip, createPainter(context), logo);

    context.restore();

    return canvas;
}

/**
 * The slip as PDF bytes, plus the page size they were laid out for.
 *
 * @returns {Promise<{ bytes: Uint8Array, fileName: string, pageWidth: number, pageHeight: number }>}
 */
export async function buildReceiptPdf(data, options = {}) {
    const canvas = await buildReceiptCanvas(data, options);
    const blob = await canvasToBlob(canvas, 'image/jpeg', 0.94);
    const jpeg = new Uint8Array(await blob.arrayBuffer());

    const { bytes, pageWidth, pageHeight } = jpegToPdfBytes(jpeg, canvas.width, canvas.height, {
        pageWidth: options.pageWidth || SLIP_WIDTH_PT,
    });

    return { bytes, fileName: receiptFileName(data, 'pdf'), pageWidth, pageHeight };
}

/** Download the receipt as `Receipt-PAY-XXXX.pdf`; resolves with the file name. */
export async function downloadReceiptPdf(data, options = {}) {
    const { bytes, fileName } = await buildReceiptPdf(data, options);

    saveBlob(new Blob([bytes], { type: 'application/pdf' }), fileName);

    return fileName;
}

/** Download the receipt as `Receipt-PAY-XXXX.png`; resolves with the file name. */
export async function downloadReceiptImage(data, options = {}) {
    const canvas = await buildReceiptCanvas(data, options);
    const blob = await canvasToBlob(canvas, 'image/png');
    const fileName = receiptFileName(data, 'png');

    saveBlob(blob, fileName);

    return fileName;
}
