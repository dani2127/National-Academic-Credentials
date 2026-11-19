/*
 * "Scan QR" buttons (resources/views/partials/qr-scan.blade.php).
 *
 * Shown only on phone-sized touch screens with a camera (see PHONE below).
 * Desktop visitors never see the button and download nothing extra. The scanner
 * itself (camera + jsQR, ./qr-scanner.js) is a separate file, fetched only when
 * someone taps the button.
 */
// A phone: touch screen without a mouse, phone-sized in either direction (portrait or
// landscape). Tablets and desktops don't match, even with a touch screen.
const PHONE = '(hover: none) and (pointer: coarse) and (max-width: 767.98px), '
    + '(hover: none) and (pointer: coarse) and (max-height: 500px)';

export function initQrScan() {
    const buttons = document.querySelectorAll('[data-qr-scan]');
    if (!buttons.length || !hasCamera()) {
        return;
    }

    // Follow the screen: rotating a phone or resizing a window shows or hides the button
    const phone = window.matchMedia(PHONE);
    const show = () => buttons.forEach((button) => { button.hidden = !phone.matches; });
    show();
    phone.addEventListener('change', show);

    buttons.forEach((button) => {
        button.addEventListener('click', async () => {
            const dialog = document.getElementById(button.dataset.qrScan);
            if (!dialog) return;
            button.disabled = true;
            try {
                const { openScanner } = await import('./qr-scanner');
                openScanner(dialog);
            } finally {
                button.disabled = false;
            }
        });
    });
}

function hasCamera() {
    return window.isSecureContext && typeof navigator.mediaDevices?.getUserMedia === 'function';
}
