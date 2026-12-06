import { ref } from 'vue';
import {
    CERTIFICATE_LAYOUT as LAYOUT,
    CERTIFICATE_PAGE_ASPECT,
    CERTIFICATE_TEMPLATE_URL,
    resolveQrLayout,
    resolveTextLayout,
    resolveVisibleElements,
} from '@/Composables/certificateLayout';
import { loadCertificateDesign } from '@/Composables/certificateDesign';
import { certificateQrDataUrl } from '@/Composables/useCertificateQr';

const PAGE_WIDTH_PT = 841.89;
const PAGE_HEIGHT_PT = 595.28;
const WINDOWS_RESERVED_NAMES = /^(con|prn|aux|nul|com[1-9]|lpt[1-9])$/i;

/**
 * A file name that is safe on every filesystem: the course title (Arabic or English, kept as
 * shown) without path separators, reserved characters or control characters.
 */
export const certificateFileName = (title, extension = 'pdf', fallback = 'certificate') => {
    let base = String(title ?? '')
        .normalize('NFC')
        .replace(/[\\/:*?"<>|\u0000-\u001f\u007f]/g, ' ')
        .replace(/\s+/g, ' ')
        .trim()
        .replace(/^[.\s]+|[.\s]+$/g, '')
        .slice(0, 100)
        .trim();

    if (base === '') {
        base = fallback;
    }

    if (WINDOWS_RESERVED_NAMES.test(base)) {
        base = `_${base}`;
    }

    return `${base}.${extension}`;
};

/** @deprecated Use certificateFileName(title, 'pdf') */
export const pdfFileName = (title, fallback = 'certificate') => certificateFileName(title, 'pdf', fallback);

const loadImage = (src) =>
    new Promise((resolve, reject) => {
        const image = new Image();
        image.onload = () => resolve(image);
        image.onerror = () => reject(new Error(`Could not load ${src.slice(0, 40)}`));
        image.src = src;
    });

const wrapLines = (context, text, maxWidth) => {
    const lines = [];
    let line = '';

    text.split(/\s+/).forEach((word) => {
        const candidate = line === '' ? word : `${line} ${word}`;

        if (line !== '' && context.measureText(candidate).width > maxWidth) {
            lines.push(line);
            line = word;
        } else {
            line = candidate;
        }
    });

    if (line !== '') {
        lines.push(line);
    }

    return lines;
};

/**
 * Paint one certificate on the canvas the same way CertificateSheet lays it out.
 */
const paintCertificate = (context, template, qrImage, certificate, width, height) => {
    context.clearRect(0, 0, width, height);
    context.drawImage(template, 0, 0, width, height);
    context.textAlign = 'center';
    context.textBaseline = 'middle';

    const font = (size) => `700 ${size}px ${LAYOUT.fontFamily}`;

    // A design can hide the name, the course title or the QR code, and move and resize the first two.
    const visible = resolveVisibleElements(certificate.elements);

    // Name: shrinks to the width of its box (by default the space between the two ornaments).
    if (visible.name) {
        const box = resolveTextLayout('name', certificate.name_position);
        const name = String(certificate.name ?? '').toUpperCase();
        const fullNameSize = LAYOUT.name.fontSize * width * box.scale;
        context.font = font(fullNameSize);
        context.fillStyle = LAYOUT.color;
        const nameWidth = Math.max(context.measureText(name).width, 1);
        const nameScale = Math.max(LAYOUT.name.minScale, Math.min(1, (width * box.width) / nameWidth));
        context.font = font(fullNameSize * nameScale);
        context.fillText(name, width * (box.left + box.width / 2), height * (box.top + box.height / 2));
    }

    // Course title: wrapped on up to a few lines, smaller when the title is very long.
    if (certificate.course && visible.course) {
        const box = resolveTextLayout('course', certificate.course_position);
        const title = String(certificate.course).toUpperCase();
        const length = Array.from(title).length;
        const courseSize =
            LAYOUT.course.fontSize *
            width *
            box.scale *
            (length > LAYOUT.course.fullSizeCharacters ? LAYOUT.course.fullSizeCharacters / length : 1);

        context.font = font(courseSize);
        context.fillStyle = LAYOUT.course.color;

        const lines = wrapLines(context, title, width * box.width);
        const lineHeight = courseSize * LAYOUT.course.lineHeight;
        const centerX = width * (box.left + box.width / 2);
        const centerY = height * (box.top + box.height / 2);

        lines.forEach((line, index) => {
            context.fillText(line, centerX, centerY + (index - (lines.length - 1) / 2) * lineHeight);
        });
    }

    // Serial number: movable box on designs, built-in bottom center on the default template.
    if (visible.serial) {
        const box = resolveTextLayout('serial', certificate.serial_position);
        const serialSize = LAYOUT.serial.fontSize * width * box.scale;
        context.font = font(serialSize);
        context.fillStyle = LAYOUT.color;
        context.letterSpacing = `${LAYOUT.serial.letterSpacing * serialSize}px`;
        context.fillText(
            String(certificate.serial ?? ''),
            width * (box.left + box.width / 2),
            height * (box.top + box.height / 2),
        );
        context.letterSpacing = '0px';
    }

    // QR code that opens the public page of the student.
    if (qrImage && visible.qr) {
        const qr = resolveQrLayout(certificate.qr);
        const size = qr.size * width;
        context.drawImage(qrImage, qr.left * width, qr.top * height, size, size);
    }
};

const canvasToJpeg = async (canvas) => {
    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));

    return new Uint8Array(await blob.arrayBuffer());
};

/**
 * Assemble a PDF (one A4 landscape page per certificate) around the rendered JPEG pages.
 */
const buildPdf = (pages) => {
    const encoder = new TextEncoder();
    const chunks = [];
    const offsets = [];
    let length = 0;

    const push = (data) => {
        const bytes = typeof data === 'string' ? encoder.encode(data) : data;
        chunks.push(bytes);
        length += bytes.length;
    };

    const begin = (id) => {
        offsets[id] = length;
        push(`${id} 0 obj\n`);
    };

    push('%PDF-1.4\n');
    push(new Uint8Array([0x25, 0xe2, 0xe3, 0xcf, 0xd3, 0x0a]));

    const pageObjectId = (index) => 3 + index * 3;

    begin(1);
    push('<< /Type /Catalog /Pages 2 0 R >>\nendobj\n');

    begin(2);
    push(
        `<< /Type /Pages /Kids [${pages.map((_, index) => `${pageObjectId(index)} 0 R`).join(' ')}] /Count ${pages.length} >>\nendobj\n`,
    );

    pages.forEach((page, index) => {
        const pageId = pageObjectId(index);
        const contentId = pageId + 1;
        const imageId = pageId + 2;
        const content = `q ${PAGE_WIDTH_PT} 0 0 ${PAGE_HEIGHT_PT} 0 0 cm /Im0 Do Q`;

        begin(pageId);
        push(
            `<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${PAGE_WIDTH_PT} ${PAGE_HEIGHT_PT}] /Resources << /XObject << /Im0 ${imageId} 0 R >> >> /Contents ${contentId} 0 R >>\nendobj\n`,
        );

        begin(contentId);
        push(`<< /Length ${content.length} >>\nstream\n${content}\nendstream\nendobj\n`);

        begin(imageId);
        push(
            `<< /Type /XObject /Subtype /Image /Width ${page.width} /Height ${page.height} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ${page.jpeg.length} >>\nstream\n`,
        );
        push(page.jpeg);
        push('\nendstream\nendobj\n');
    });

    const objectCount = 3 + pages.length * 3;
    const xrefOffset = length;

    push(`xref\n0 ${objectCount}\n0000000000 65535 f \n`);

    for (let id = 1; id < objectCount; id += 1) {
        push(`${String(offsets[id]).padStart(10, '0')} 00000 n \n`);
    }

    push(`trailer\n<< /Size ${objectCount} /Root 1 0 R >>\nstartxref\n${xrefOffset}\n%%EOF\n`);

    return new Blob(chunks, { type: 'application/pdf' });
};

/**
 * The background of a certificate: its uploaded design (the first page of the PDF, stretched to
 * the A4 landscape page like on screen) or, without one, the default template at its own size.
 * Backgrounds are loaded once and shared by every certificate that uses them.
 */
const loadBackground = async (certificate, cache) => {
    const key = certificate.design_url || '';

    if (!cache.has(key)) {
        cache.set(
            key,
            (async () => {
                if (!key) {
                    const image = await loadImage(CERTIFICATE_TEMPLATE_URL);

                    return { image, width: image.naturalWidth, height: image.naturalHeight };
                }

                const design = await loadCertificateDesign(key);
                const image = await loadImage(design.dataUrl);

                return { image, width: design.width, height: Math.round(design.width / CERTIFICATE_PAGE_ASPECT) };
            })(),
        );
    }

    return cache.get(key);
};

/**
 * Render the certificates (name, serial, course title and QR code on the template or on the
 * uploaded design) into a PDF.
 */
const renderCertificateCanvases = async (certificates) => {
    await document.fonts?.ready;

    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d');
    const backgrounds = new Map();
    const pages = [];

    for (const certificate of certificates) {
        const { image: template, width, height } = await loadBackground(certificate, backgrounds);
        const qrImage = certificate.verify_url ? await loadImage(await certificateQrDataUrl(certificate.verify_url)) : null;

        canvas.width = width;
        canvas.height = height;

        paintCertificate(context, template, qrImage, certificate, width, height);
        pages.push({
            jpeg: await canvasToJpeg(canvas),
            png: await new Promise((resolve) => canvas.toBlob(resolve, 'image/png')),
            width,
            height,
        });
    }

    return pages;
};

export const renderCertificatesPdf = async (certificates) => {
    const pages = await renderCertificateCanvases(certificates);

    return buildPdf(pages);
};

const triggerDownload = (blob, filename) => {
    const link = document.createElement('a');

    link.href = URL.createObjectURL(blob);
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    setTimeout(() => URL.revokeObjectURL(link.href), 10000);
};

/**
 * Save the certificates straight to a PDF file named after the course, without opening the
 * print preview. Also exposes saveImage for a PNG download of the first certificate.
 */
export function useCertificatePdf() {
    const saving = ref(false);
    const failed = ref(false);

    const savePdf = async (certificates) => {
        if (!certificates?.length || saving.value) {
            return;
        }

        saving.value = true;
        failed.value = false;

        try {
            const blob = await renderCertificatesPdf(certificates);
            triggerDownload(blob, certificateFileName(certificates[0].course, 'pdf'));
        } catch (error) {
            console.error(error);
            failed.value = true;
        } finally {
            saving.value = false;
        }
    };

    const saveImage = async (certificates, format = 'png') => {
        if (!certificates?.length || saving.value) {
            return;
        }

        saving.value = true;
        failed.value = false;

        try {
            const pages = await renderCertificateCanvases(certificates);
            const page = pages[0];
            const blob =
                format === 'jpg' || format === 'jpeg'
                    ? new Blob([page.jpeg], { type: 'image/jpeg' })
                    : page.png;

            if (!blob) {
                throw new Error('Could not encode certificate image.');
            }

            triggerDownload(
                blob,
                certificateFileName(certificates[0].course, format === 'jpg' || format === 'jpeg' ? 'jpg' : 'png'),
            );
        } catch (error) {
            console.error(error);
            failed.value = true;
        } finally {
            saving.value = false;
        }
    };

    return { saving, failed, savePdf, saveImage };
}
