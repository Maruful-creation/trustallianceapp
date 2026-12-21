import './bootstrap';
import QRCode from 'qrcode';

const sidebarShell = document.querySelector('[data-sidebar-shell]');
const sidebarToggles = Array.from(document.querySelectorAll('[data-sidebar-toggle]'));
if (sidebarShell && sidebarToggles.length) {
    const sidebarLinks = sidebarShell.querySelectorAll('.sidebar nav .nav-link');

    const setSidebarCollapsed = (collapsed) => {
        sidebarShell.classList.toggle('sidebar-collapsed', collapsed);
        sidebarToggles.forEach((sidebarToggle) => {
            sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
            sidebarToggle.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
            sidebarToggle.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
            const sidebarIcon = sidebarToggle.querySelector('.material-symbols-rounded');
            if (sidebarIcon) sidebarIcon.textContent = collapsed ? 'chevron_right' : 'chevron_left';
        });
        sidebarLinks.forEach((link) => {
            const label = link.dataset.sidebarLabel;
            if (collapsed) {
                link.setAttribute('aria-label', label);
                link.title = label;
            } else {
                link.removeAttribute('aria-label');
                link.removeAttribute('title');
            }
        });
    };

    sidebarLinks.forEach((link) => {
        link.dataset.sidebarLabel = Array.from(link.querySelectorAll('span:not(.material-symbols-rounded)'))
            .map((label) => label.textContent.trim())
            .join(' ');
    });

    setSidebarCollapsed(window.localStorage.getItem('sidebar-collapsed') === 'true');
    sidebarToggles.forEach((sidebarToggle) => {
        sidebarToggle.addEventListener('click', () => {
            const collapsed = !sidebarShell.classList.contains('sidebar-collapsed');
            setSidebarCollapsed(collapsed);
            window.localStorage.setItem('sidebar-collapsed', String(collapsed));
        });
    });
}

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
