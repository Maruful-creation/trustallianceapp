import './bootstrap';
import QRCode from 'qrcode';

const receiptCanvas = document.querySelector('[data-receipt-qr]');
if (receiptCanvas) {
    const printButton = document.querySelector('[data-print-receipt]');
    const errorMessage = document.querySelector('[data-receipt-qr-error]');

    QRCode.toCanvas(receiptCanvas, receiptCanvas.dataset.url, {
        width: 192,
        margin: 1,
        errorCorrectionLevel: 'H',
        color: {
            dark: '#063d32',
            light: '#ffffff',
        },
    }).then(() => {
        if (printButton) printButton.disabled = false;
        if (receiptCanvas.dataset.autoPrint === 'true') {
            window.setTimeout(() => window.print(), 400);
        }
    }).catch(() => {
        if (errorMessage) {
            errorMessage.hidden = false;
            errorMessage.textContent = 'The receipt QR code could not be generated. Refresh the page before printing.';
        }
    });
}
