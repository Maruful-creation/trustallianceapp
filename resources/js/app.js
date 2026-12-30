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

const sidebar = document.querySelector('#appSidebar');
const mobileMenuToggle = document.querySelector('[data-mobile-menu-toggle]');
const mobileSidebarClose = document.querySelector('[data-mobile-sidebar-close]');
const mobileSidebarBackdrop = document.querySelector('[data-mobile-sidebar-backdrop]');
if (sidebarShell && sidebar && mobileMenuToggle && mobileSidebarClose && mobileSidebarBackdrop) {
    const mobileViewport = window.matchMedia('(max-width: 767px)');

    const setMobileMenuOpen = (open, restoreFocus = true) => {
        sidebarShell.classList.toggle('sidebar-open', open);
        document.body.classList.toggle('mobile-menu-open', open);
        mobileSidebarBackdrop.hidden = !open;
        mobileMenuToggle.setAttribute('aria-expanded', String(open));
        mobileMenuToggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
        mobileMenuToggle.title = open ? 'Close navigation' : 'Open navigation';
        const mobileMenuIcon = mobileMenuToggle.querySelector('.material-symbols-rounded');
        if (mobileMenuIcon) mobileMenuIcon.textContent = open ? 'close' : 'menu';
        sidebar.setAttribute('aria-hidden', String(!open));
        sidebar.toggleAttribute('inert', !open);

        if (open) {
            mobileSidebarClose.focus();
        } else if (restoreFocus && mobileViewport.matches) {
            mobileMenuToggle.focus();
        }
    };

    const syncMobileMenuViewport = () => {
        if (mobileViewport.matches) {
            setMobileMenuOpen(false, false);
        } else {
            sidebarShell.classList.remove('sidebar-open');
            document.body.classList.remove('mobile-menu-open');
            mobileSidebarBackdrop.hidden = true;
            mobileMenuToggle.setAttribute('aria-expanded', 'false');
            mobileMenuToggle.setAttribute('aria-label', 'Open navigation');
            const mobileMenuIcon = mobileMenuToggle.querySelector('.material-symbols-rounded');
            if (mobileMenuIcon) mobileMenuIcon.textContent = 'menu';
            sidebar.setAttribute('aria-hidden', 'false');
            sidebar.removeAttribute('inert');
        }
    };

    mobileMenuToggle.addEventListener('click', () => {
        setMobileMenuOpen(!sidebarShell.classList.contains('sidebar-open'));
    });
    mobileSidebarClose.addEventListener('click', () => setMobileMenuOpen(false));
    mobileSidebarBackdrop.addEventListener('click', () => setMobileMenuOpen(false));
    sidebar.querySelectorAll('nav .nav-link').forEach((link) => {
        if (!link.hasAttribute('data-bs-toggle')) {
            link.addEventListener('click', () => {
                if (mobileViewport.matches) setMobileMenuOpen(false, false);
            });
        }
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebarShell.classList.contains('sidebar-open')) {
            setMobileMenuOpen(false);
        }
    });

    syncMobileMenuViewport();
    mobileViewport.addEventListener('change', syncMobileMenuViewport);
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
