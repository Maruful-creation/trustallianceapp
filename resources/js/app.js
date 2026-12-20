import './bootstrap';
import QRCode from 'qrcode';
import { upload } from '@vercel/blob/client';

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

document.querySelectorAll('form[data-blob-upload="true"]').forEach((form) => {
    let uploading = false;
    let status = form.querySelector('[data-blob-upload-status]');

    if (!status) {
        status = document.createElement('div');
        status.className = 'alert alert-info mx-3';
        status.setAttribute('role', 'status');
        status.hidden = true;
        const footer = form.querySelector('.modal-footer, .card-footer');
        form.insertBefore(status, footer || form.firstChild);
    }

    form.addEventListener('submit', async (event) => {
        const fileInputs = Array.from(form.querySelectorAll('input[type="file"][name]'))
            .filter((input) => input.files?.length);

        if (fileInputs.length === 0) {
            return;
        }

        event.preventDefault();
        if (uploading) {
            return;
        }

        uploading = true;
        const submitButtons = Array.from(form.querySelectorAll('button[type="submit"], button:not([type])'));
        const previousDisabledStates = submitButtons.map((button) => button.disabled);
        submitButtons.forEach((button) => {
            button.disabled = true;
        });
        status.hidden = false;
        status.textContent = 'Uploading secure documents...';

        try {
            for (const input of fileInputs) {
                const file = input.files[0];
                const safeName = file.name.replace(/[^\w.-]/g, '_');
                const pathname = `member-documents/users/${form.dataset.blobUploadUser}/${crypto.randomUUID()}-${safeName}`;
                const blob = await upload(pathname, file, {
                    access: 'private',
                    handleUploadUrl: '/api/blob-upload',
                    clientPayload: JSON.stringify({ field: input.name }),
                });
                const nestedField = input.name.replace(/^([^\[]+)/, '[$1]');
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = `blob_uploads${nestedField}`;
                hiddenInput.value = blob.pathname;
                form.append(hiddenInput);
                input.removeAttribute('name');
            }

            HTMLFormElement.prototype.submit.call(form);
        } catch {
            status.className = 'alert alert-danger mx-3';
            status.textContent = 'A document could not be uploaded. Check your connection and try again.';
            submitButtons.forEach((button, index) => {
                button.disabled = previousDisabledStates[index];
            });
            uploading = false;
        }
    });
});
