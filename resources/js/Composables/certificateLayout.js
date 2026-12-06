/**
 * Where everything sits on the certificate template. Every value is a fraction of the sheet
 * (font sizes and the QR size are fractions of the sheet width, positions of width or height).
 * The on-screen sheet and the PDF both read these numbers, so they always match.
 *
 * Course title sits just below the gold divider in attendance-template.jpg (~55.35% down).
 */
export const CERTIFICATE_LAYOUT = {
    color: '#182446',
    fontFamily: "Georgia, 'Times New Roman', 'Traditional Arabic', Amiri, serif",
    name: { fontSize: 0.0278, minScale: 0.35, inset: 0.24, top: 0.366, height: 0.046 },
    course: { fontSize: 0.0208, fullSizeCharacters: 90, inset: 0.12, top: 0.56, height: 0.066, lineHeight: 1.2, color: '#5e1924' },
    // Above the template’s bottom navy border; letter-spacing stays modest so the editor chrome fits.
    serial: { fontSize: 0.016, letterSpacing: 0.08, inset: 0.3, top: 0.875, height: 0.032 },
    qr: { left: 0.62, top: 0.874, size: 0.062 },
};

export const CERTIFICATE_TEMPLATE_URL = '/images/certificates/attendance-template.jpg';

/**
 * The certificate page is A4 landscape. Uploaded designs are stretched to this shape.
 */
export const CERTIFICATE_PAGE_ASPECT = 841.89 / 595.28;

/**
 * The QR code position of a certificate as fractions of the sheet. An admin can place the QR code
 * on an uploaded design ({ x, y, size } in percent); without a saved position (or on the default
 * template) the built-in position is used.
 */
export const resolveQrLayout = (qr) => {
    if (qr && [qr.x, qr.y, qr.size].every((value) => Number.isFinite(Number(value)))) {
        return { left: Number(qr.x) / 100, top: Number(qr.y) / 100, size: Number(qr.size) / 100 };
    }

    return CERTIFICATE_LAYOUT.qr;
};

/**
 * The box of the student name, course title, or serial as fractions of the sheet. An admin can move
 * and resize it on an uploaded design ({ x, y, size } in percent: left and top edge, and the width of
 * the box). The box and the text scale together, so `scale` is how much bigger or smaller than the
 * built-in size the text is. Without a saved position the built-in layout is returned.
 *
 * @param {'name'|'course'|'serial'} element
 * @param {{x: number, y: number, size: number}|null|undefined} position
 */
export const resolveTextLayout = (element, position) => {
    const base = CERTIFICATE_LAYOUT[element];
    const defaultWidth = 1 - 2 * base.inset;

    if (position && [position.x, position.y, position.size].every((value) => value !== null && Number.isFinite(Number(value)))) {
        const width = Number(position.size) / 100;
        const scale = width / defaultWidth;

        return { left: Number(position.x) / 100, top: Number(position.y) / 100, width, height: base.height * scale, scale };
    }

    return { left: base.inset, top: base.top, width: defaultWidth, height: base.height, scale: 1 };
};

/**
 * Which elements an uploaded design shows. Everything is shown without a design or without saved
 * flags.
 *
 * @param {{student_name?: boolean, course_title?: boolean, qr?: boolean, serial?: boolean}|null|undefined} elements
 */
export const resolveVisibleElements = (elements) => ({
    name: elements?.student_name !== false,
    course: elements?.course_title !== false,
    qr: elements?.qr !== false,
    serial: elements?.serial !== false,
});
