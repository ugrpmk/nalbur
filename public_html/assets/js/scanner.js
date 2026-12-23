// Kamera ile barkod okuma. Kullanım: openScanner(kod => { ... })
document.addEventListener('DOMContentLoaded', () => {
    'use strict';
    const modalEl = document.getElementById('scanner-modal');
    if (!modalEl || typeof Html5Qrcode === 'undefined') return;

    const msg = document.getElementById('scanner-msg');
    const torchBtn = document.getElementById('scanner-torch');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    const F = Html5QrcodeSupportedFormats;
    const formats = [F.EAN_13, F.EAN_8, F.UPC_A, F.UPC_E, F.CODE_128, F.CODE_39, F.CODE_93, F.ITF, F.CODABAR, F.QR_CODE];

    let scanner = null;
    let onResult = null;
    let torchOn = false;
    let done = false;

    const beep = () => {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const o = ctx.createOscillator();
            o.frequency.value = 1400;
            o.connect(ctx.destination);
            o.start();
            setTimeout(() => { o.stop(); ctx.close(); }, 90);
        } catch (e) { /* ses yoksa geç */ }
        if (navigator.vibrate) navigator.vibrate(60);
    };

    const stop = async () => {
        if (scanner) {
            try { if (scanner.isScanning) await scanner.stop(); } catch (e) { /* zaten durmuş */ }
            try { scanner.clear(); } catch (e) { /* yok */ }
            scanner = null;
        }
        torchBtn.hidden = true;
        torchOn = false;
    };

    const start = async () => {
        done = false;
        msg.textContent = 'Kamera açılıyor...';
        scanner = new Html5Qrcode('scanner-view', { formatsToSupport: formats, verbose: false, useBarCodeDetectorIfSupported: true });
        const box = (w, h) => {
            const width = Math.min(w * 0.85, 360);
            return { width, height: Math.min(h * 0.45, width * 0.55) };
        };
        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 12, qrbox: box, aspectRatio: 1.333 },
                (text) => {
                    if (done) return;
                    done = true;
                    beep();
                    const cb = onResult;
                    modal.hide();
                    if (cb) cb(text.trim());
                },
                () => {}
            );
            msg.textContent = 'Barkodu çerçevenin içine getirin.';
            try {
                const caps = scanner.getRunningTrackCameraCapabilities();
                if (caps.torchFeature().isSupported()) torchBtn.hidden = false;
            } catch (e) { /* fener desteklenmiyor */ }
        } catch (err) {
            const text = String(err);
            if (/NotAllowed|Permission/i.test(text)) {
                msg.textContent = 'Kamera izni verilmedi. Tarayıcı ayarlarından bu siteye kamera izni verin.';
            } else if (!window.isSecureContext) {
                msg.textContent = 'Kamera yalnızca https bağlantısında çalışır.';
            } else {
                msg.textContent = 'Kamera açılamadı: ' + text;
            }
        }
    };

    torchBtn.addEventListener('click', async () => {
        try {
            torchOn = !torchOn;
            await scanner.getRunningTrackCameraCapabilities().torchFeature().apply(torchOn);
        } catch (e) { torchBtn.hidden = true; }
    });

    modalEl.addEventListener('shown.bs.modal', start);
    modalEl.addEventListener('hidden.bs.modal', stop);

    window.openScanner = (cb) => {
        onResult = cb;
        modal.show();
    };
});
