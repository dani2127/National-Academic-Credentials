/*
 * The camera scanner behind the "Scan QR" button. Loaded on demand (see qr-scan.js).
 *
 * Reads frames from the back camera a few times a second, small, so older phones keep
 * up; the camera turns off as soon as a code is read or the dialog closes.
 *
 * "Take a photo instead" opens the phone's own camera app (no browser permission needed)
 * and reads the code from the picture: the way out when the camera is blocked.
 *
 * Only NACVS certificate numbers are followed, always on this site: a QR code that
 * points anywhere else (for example a phishing page on a fake certificate) is refused.
 */
import jsQR from 'jsqr';

const SCAN_EVERY_MS = 200;
const FRAME_WIDTH = 480;
const PHOTO_SIZES = [1200, 800];   // a phone photo is large: read it smaller, then smaller again
const CERTIFICATE = /^[A-Z]{2,5}-\d{4}-[A-Z0-9]+-\d+$/i;

let stream = null;
let timer = null;

export async function openScanner(dialog) {
    const video = dialog.querySelector('video');
    const status = dialog.querySelector('[data-qr-status]');
    const say = (key) => { status.textContent = dialog.dataset[key] || ''; status.dataset.tone = key === 'msgReading' ? '' : key; };

    // A code was read: open its result here, or refuse a code that isn't ours
    const follow = (text) => {
        const certificate = certificateFrom(text);
        if (!certificate) {
            say('msgForeign');
            return false;
        }
        say('msgOpening');
        stop();
        window.location.assign(`${dialog.dataset.verifyBase}/${encodeURIComponent(certificate)}`);
        return true;
    };

    if (!dialog.dataset.wired) {
        dialog.dataset.wired = '1';
        dialog.addEventListener('close', stop);
        dialog.querySelector('[data-qr-close]').addEventListener('click', () => dialog.close());
        dialog.querySelector('[data-qr-photo]').addEventListener('change', async (event) => {
            const file = event.target.files?.[0];
            event.target.value = '';            // the same photo can be chosen again
            if (!file) return;
            say('msgReadingPhoto');
            const text = await readPhoto(file);
            if (text) {
                follow(text);
            } else {
                say('msgPhotoUnreadable');
            }
        });
    }

    say('msgReading');
    dialog.showModal();

    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
    } catch (error) {
        say(error?.name === 'NotAllowedError' ? 'msgBlocked' : 'msgNoCamera');
        return;
    }
    if (!dialog.open) { stop(); return; }   // closed while the phone asked for permission

    video.srcObject = stream;
    await video.play().catch(() => {});

    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });

    const scan = () => {
        if (!stream) return;
        if (video.readyState >= 2 && video.videoWidth) {
            canvas.width = Math.min(FRAME_WIDTH, video.videoWidth);
            canvas.height = Math.round(video.videoHeight * (canvas.width / video.videoWidth));
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            const frame = context.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(frame.data, frame.width, frame.height, { inversionAttempts: 'dontInvert' });

            if (code?.data && follow(code.data)) {
                return;
            }
        }
        timer = setTimeout(scan, SCAN_EVERY_MS);
    };
    scan();
}

/** The certificate number in a NACVS QR code (a ".../verify/ETH-2024-AAU-000001" link, or the number itself). */
export function certificateFrom(text) {
    const value = text.trim();
    if (CERTIFICATE.test(value)) return value.toUpperCase();

    try {
        const match = new URL(value).pathname.match(/^\/verify\/([^/]+)\/?$/);
        const number = match && decodeURIComponent(match[1]);
        return number && CERTIFICATE.test(number) ? number.toUpperCase() : null;
    } catch {
        return null;
    }
}

/** The text of the QR code in a photo, or null when none can be read. */
async function readPhoto(file) {
    const url = URL.createObjectURL(file);
    try {
        const image = new Image();
        image.src = url;
        await image.decode();

        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', { willReadFrequently: true });
        for (const size of PHOTO_SIZES) {
            const scale = Math.min(1, size / Math.max(image.naturalWidth, image.naturalHeight));
            canvas.width = Math.round(image.naturalWidth * scale);
            canvas.height = Math.round(image.naturalHeight * scale);
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            const frame = context.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(frame.data, frame.width, frame.height, { inversionAttempts: 'attemptBoth' });
            if (code?.data) return code.data;
        }
        return null;
    } catch {
        return null;
    } finally {
        URL.revokeObjectURL(url);
    }
}

function stop() {
    clearTimeout(timer);
    timer = null;
    stream?.getTracks().forEach((track) => track.stop());
    stream = null;
}
