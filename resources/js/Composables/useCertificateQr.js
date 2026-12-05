import QRCode from 'qrcode';

/**
 * The QR code of a certificate as an image data URL, drawn in the certificate's navy on a
 * transparent background so it sits on the template without a white box.
 */
export const certificateQrDataUrl = (url) =>
    QRCode.toDataURL(url, {
        margin: 0,
        width: 360,
        errorCorrectionLevel: 'M',
        color: { dark: '#182446', light: '#00000000' },
    });
