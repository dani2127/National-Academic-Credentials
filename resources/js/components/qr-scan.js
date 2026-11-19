/*
 * "Scan QR" buttons (resources/views/partials/qr-scan.blade.php).
 *
 * Shown only on phones and tablets with a camera: a touch screen without a mouse.
 * Desktop visitors never see the button and download nothing extra. The scanner
 * itself (camera + jsQR, ./qr-scanner.js) is a separate file, fetched only when
 * someone taps the button.
 */
export function initQrScan() {
    const buttons = document.querySelectorAll('[data-qr-scan]');
    if (!buttons.length || !isPhoneWithCamera()) {
        return;
    }

    buttons.forEach((button) => {
        button.hidden = false;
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

function isPhoneWithCamera() {
    return window.isSecureContext
        && typeof navigator.mediaDevices?.getUserMedia === 'function'
        && window.matchMedia('(hover: none) and (pointer: coarse)').matches;
}
