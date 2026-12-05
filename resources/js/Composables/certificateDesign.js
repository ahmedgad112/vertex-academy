/**
 * Turns an uploaded certificate design (a PDF) into an image the certificate sheet and the PDF
 * writer can draw on. pdf.js is only loaded the first time a design is needed, so pages that
 * use the default template never download it.
 */

/** Width of the rendered design in pixels (A4 at about 205 dpi). */
const RENDER_WIDTH = 2400;

const designs = new Map();

const loadPdfJs = async () => {
    const [pdfjs, worker] = await Promise.all([import('pdfjs-dist'), import('pdfjs-dist/build/pdf.worker.min.mjs?url')]);

    pdfjs.GlobalWorkerOptions.workerSrc = worker.default;

    return pdfjs;
};

const renderFirstPage = async (url) => {
    const [pdfjs, response] = await Promise.all([loadPdfJs(), fetch(url, { credentials: 'same-origin' })]);

    if (!response.ok) {
        throw new Error(`The design could not be loaded (${response.status}).`);
    }

    const data = new Uint8Array(await response.arrayBuffer());
    const loadingTask = pdfjs.getDocument({ data, isEvalSupported: false });

    try {
        const pdf = await loadingTask.promise;
        const page = await pdf.getPage(1);
        const viewport = page.getViewport({ scale: RENDER_WIDTH / page.getViewport({ scale: 1 }).width });
        const canvas = document.createElement('canvas');

        canvas.width = Math.round(viewport.width);
        canvas.height = Math.round(viewport.height);

        await page.render({ canvas, viewport, background: '#ffffff' }).promise;

        return { dataUrl: canvas.toDataURL('image/jpeg', 0.92), width: canvas.width, height: canvas.height };
    } finally {
        await loadingTask.destroy();
    }
};

/**
 * The first page of the design as a JPEG data URL. Every design is rendered once per page load.
 */
export const loadCertificateDesign = (url) => {
    if (!designs.has(url)) {
        const rendering = renderFirstPage(url);

        // A failed render must not be remembered, so a retry can succeed.
        rendering.catch(() => designs.delete(url));
        designs.set(url, rendering);
    }

    return designs.get(url);
};

/**
 * Render every design the certificates use, so printing does not start on a blank page.
 */
export const preloadCertificateDesigns = (certificates) =>
    Promise.all([...new Set((certificates ?? []).map((certificate) => certificate.design_url).filter(Boolean))].map(loadCertificateDesign));
