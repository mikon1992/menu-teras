import { Html5Qrcode } from 'html5-qrcode';
import { toCanvas } from 'qrcode';

document.querySelectorAll('[data-qr-value]').forEach((canvas) => {
    toCanvas(canvas, canvas.dataset.qrValue, { width: 192, margin: 1 }, (error) => {
        if (error) {
            canvas.insertAdjacentText('afterend', 'QR tidak dapat ditampilkan. Gunakan kode pesanan.');
        }
    });
});

const reader = document.getElementById('qr-reader');
if (reader) {
    const scanMessage = document.getElementById('qr-scan-message');
    const scanner = new Html5Qrcode('qr-reader');

    scanner.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 240, height: 240 } },
        (decodedText) => {
            let scannedUrl;
            try {
                scannedUrl = new URL(decodedText, window.location.origin);
            } catch {
                scanMessage.textContent = 'QR bukan kode pesanan yang valid.';
                return;
            }

            if (scannedUrl.origin !== window.location.origin || !/^\/pos\/scan\/[A-Za-z0-9]{32}$/.test(scannedUrl.pathname)) {
                scanMessage.textContent = 'QR bukan kode pesanan yang valid.';
                return;
            }

            scanner.stop().then(() => window.location.assign(scannedUrl.href));
        },
        () => {},
    ).catch(() => {
        scanMessage.textContent = 'Kamera tidak dapat dibuka. Masukkan kode pesanan secara manual.';
    });
}