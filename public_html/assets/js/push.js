// Bu cihazda tarayıcı / telefon bildirimlerini açıp kapatma
(() => {
    'use strict';
    const box = document.getElementById('push-box');
    if (!box) return;
    const status = box.querySelector('[data-status]');
    const btnOn = box.querySelector('[data-on]');
    const btnOff = box.querySelector('[data-off]');
    const help = box.querySelector('[data-help]');

    const isIOS = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;

    const show = (text, on, off, hint = '') => {
        status.textContent = text;
        btnOn.classList.toggle('d-none', !on);
        btnOff.classList.toggle('d-none', !off);
        help.textContent = hint;
        help.classList.toggle('d-none', !hint);
    };

    const toKey = (b64) => {
        const pad = '='.repeat((4 - (b64.length % 4)) % 4);
        const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(raw, (c) => c.charCodeAt(0));
    };

    const supported = window.isSecureContext && 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    const ready = () => Promise.race([
        navigator.serviceWorker.ready,
        new Promise((_, rej) => setTimeout(() => rej(new Error('Uygulama arka plan bileşeni yüklenemedi. Sayfayı yenileyip tekrar deneyin.')), 8000)),
    ]);

    const refresh = async () => {
        if (!supported) {
            if (isIOS && !standalone) {
                show('Bu cihazda kapalı', false, false, 'iPhone\'da bildirim için: Safari\'de Paylaş → "Ana Ekrana Ekle" ile uygulamayı ekleyin, ana ekrandaki simgeden açıp bu sayfaya tekrar gelin. (iOS 16.4 ve sonrası)');
            } else {
                show('Bu tarayıcı bildirimleri desteklemiyor', false, false);
            }
            return;
        }
        if (Notification.permission === 'denied') {
            show('Engellendi', false, false, 'Bildirim izni tarayıcı ayarlarından engellenmiş. Site ayarlarından "Bildirimler"e izin verip sayfayı yenileyin.');
            return;
        }
        const reg = await ready();
        const sub = await reg.pushManager.getSubscription();
        if (sub && Notification.permission === 'granted') {
            show('Bu cihazda açık', false, true);
        } else {
            show('Bu cihazda kapalı', true, false);
        }
    };

    btnOn.addEventListener('click', async () => {
        btnOn.disabled = true;
        try {
            const perm = await Notification.requestPermission();
            if (perm !== 'granted') {
                await refresh();
                return;
            }
            const { key } = await window.api('/api/bildirim/anahtar');
            const reg = await ready();
            let sub = await reg.pushManager.getSubscription();
            if (!sub) {
                sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toKey(key) });
            }
            await window.api('/api/bildirim/abone', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(sub.toJSON()),
            });
            location.reload();
        } catch (err) {
            show('Açılamadı', true, false, err.message || String(err));
        } finally {
            btnOn.disabled = false;
        }
    });

    btnOff.addEventListener('click', async () => {
        btnOff.disabled = true;
        try {
            const reg = await ready();
            const sub = await reg.pushManager.getSubscription();
            if (sub) {
                await window.api('/api/bildirim/iptal', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ endpoint: sub.endpoint }),
                });
                await sub.unsubscribe();
            }
            location.reload();
        } catch (err) {
            show('Kapatılamadı', false, true, err.message || String(err));
        } finally {
            btnOff.disabled = false;
        }
    });

    refresh().catch((err) => show('Durum okunamadı', false, false, err.message || String(err)));
})();
