/**
 * Shrinks a photo in the browser before upload (phone photos are often 5–12 MB).
 * PDFs and files that are already small are returned untouched.
 */
const MAX_SIDE = 2000;
const QUALITY = 0.82;
const SKIP_BELOW_BYTES = 900 * 1024;

const loadImage = (file) =>
    new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.onload = () => {
            URL.revokeObjectURL(url);
            resolve(image);
        };
        image.onerror = (error) => {
            URL.revokeObjectURL(url);
            reject(error);
        };
        image.src = url;
    });

/**
 * @param {File} file
 * @param {{ maxSide?: number, quality?: number, skipBelowBytes?: number }} [options]
 */
export async function compressImage(file, { maxSide = MAX_SIDE, quality = QUALITY, skipBelowBytes = SKIP_BELOW_BYTES } = {}) {
    if (!file || !file.type.startsWith('image/') || file.size < skipBelowBytes) {
        return file;
    }

    try {
        const image = await loadImage(file);
        const scale = Math.min(1, maxSide / Math.max(image.width, image.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(image.width * scale);
        canvas.height = Math.round(image.height * scale);
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (!blob || blob.size >= file.size) {
            return file;
        }

        const name = file.name.replace(/\.[^.]+$/, '') + '.jpg';
        return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
    } catch (error) {
        return file;
    }
}

export const formatBytes = (bytes) => (bytes >= 1024 * 1024 ? `${(bytes / 1024 / 1024).toFixed(1)} MB` : `${Math.max(1, Math.round(bytes / 1024))} KB`);
