(() => {
    'use strict';

    // Onay isteyen düğmeler: data-confirm="Mesaj"
    document.addEventListener('click', (ev) => {
        const el = ev.target.closest('[data-confirm]');
        if (el && !window.confirm(el.dataset.confirm)) {
            ev.preventDefault();
            ev.stopImmediatePropagation();
        }
    }, true);

    // Uzun süren formlarda düğmeyi kilitle: <form data-loading="Bekleyin...">
    document.addEventListener('submit', (ev) => {
        const form = ev.target;
        const btn = form.querySelector('button:not([type=button])') || document.querySelector(`button[form="${form.id}"]`);
        if (form.dataset.loading && btn) {
            btn.disabled = true;
            btn.textContent = form.dataset.loading;
        }
        form.classList.add('is-loading');
        setTimeout(() => form.classList.remove('is-loading'), 8000);
    });

    // IBAN alanını 4'lü gruplar halinde biçimlendir
    document.querySelectorAll('[data-iban]').forEach((input) => {
        input.addEventListener('input', () => {
            const raw = input.value.replace(/[^a-zA-Z0-9]/g, '').toUpperCase().slice(0, 34);
            input.value = raw.replace(/(.{4})/g, '$1 ').trim();
        });
    });

    // Fetch yardımcısı (CSRF başlığı ile)
    // Hata: err.status (HTTP kodu), err.data (sunucu yanıtı), err.network (sunucuya ulaşılamadı / yanıt yarım kaldı)
    window.api = async (url, options = {}) => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const lost = () => {
            window.Net.check();
            return Object.assign(new Error('İnternet bağlantısı yok ya da sunucuya ulaşılamıyor.'), { network: true });
        };
        let res;
        try {
            res = await fetch(url, {
                ...options,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-Token': token, 'Accept': 'application/json', ...(options.headers || {}) },
            });
        } catch (e) {
            throw lost();
        }
        let data = {};
        try {
            data = await res.json();
        } catch (e) {
            if (res.ok || [502, 503, 504].includes(res.status)) throw lost();
        }
        if (!res.ok) throw Object.assign(new Error(data.error || 'İşlem başarısız'), { status: res.status, data });
        return data;
    };

    // ---------- İnternet bağlantısı ----------
    // Bağlantı kopunca uyarır, form göndermeyi ve sayfadan ayrılmayı durdurur; yazılanlar ekranda kalır.
    window.Net = (() => {
        let online = true;
        let running = null;
        let hideTimer = null;
        let okAt = Date.now();

        const bar = (text, ok) => {
            let el = document.getElementById('net-bar');
            if (!el) {
                el = document.createElement('div');
                el.id = 'net-bar';
                el.setAttribute('role', 'status');
                document.body.appendChild(el);
            }
            clearTimeout(hideTimer);
            el.className = 'net-bar is-open ' + (ok ? 'ok' : 'off');
            el.textContent = text;
            if (ok) hideTimer = setTimeout(() => el.classList.remove('is-open'), 4000);
        };
        const set = (state) => {
            if (state) okAt = Date.now();
            if (state === online) return;
            online = state;
            bar(state ? 'İnternet geldi, devam edebilirsiniz.' : 'İnternet bağlantısı yok. Yazdıklarınız ekranda duruyor, sayfayı kapatmayın.', state);
            window.dispatchEvent(new Event(state ? 'net:online' : 'net:offline'));
        };
        // Küçük bir dosya istenir; hangi yanıt gelirse gelsin sunucuya ulaşılıyor demektir
        const ping = async () => {
            if (navigator.onLine === false) return false;
            const ctl = new AbortController();
            const t = setTimeout(() => ctl.abort(), 8000);
            try {
                await fetch('/robots.txt?ping=' + Date.now(), { method: 'HEAD', cache: 'no-store', signal: ctl.signal });
                return true;
            } catch (e) {
                return false;
            } finally {
                clearTimeout(t);
            }
        };
        // Tek seferlik aksama uyarı çıkarmasın diye ikinci kez denenir
        const check = () => {
            running ??= (async () => {
                let ok = await ping();
                if (!ok && online && navigator.onLine !== false) {
                    await new Promise((r) => setTimeout(r, 1000));
                    ok = await ping();
                }
                set(ok);
                return ok;
            })().finally(() => { running = null; });
            return running;
        };

        window.addEventListener('offline', () => set(false));
        window.addEventListener('online', check);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
        setInterval(() => { if (!document.hidden && (!online || Date.now() - okAt > 25000)) check(); }, 5000);

        // Form gönderilmeden önce bağlantı denetlenir; yoksa tarayıcı hata sayfasına geçip yazılanları siler
        const waiting = new WeakSet();
        const passed = new WeakSet();
        window.addEventListener('submit', async (ev) => {
            const form = ev.target;
            if ((form.getAttribute('method') || '').toLowerCase() !== 'post' || !form.hasAttribute('action') || form.target || !form.requestSubmit) return;
            if (passed.has(form)) return;
            ev.preventDefault();
            ev.stopImmediatePropagation();
            if (waiting.has(form)) return;
            waiting.add(form);
            const submitter = ev.submitter;
            const ok = await check();
            waiting.delete(form);
            if (!ok) {
                bar('İnternet yok, kaydedilmedi. Yazdıklarınız duruyor; bağlantı gelince yeniden kaydedin.', false);
                return;
            }
            passed.add(form);
            try { form.requestSubmit(submitter || undefined); } finally { passed.delete(form); }
        }, true);
        window.addEventListener('click', (ev) => {
            if (online) return;
            const a = ev.target.closest?.('a[href]');
            if (!a || a.target || a.origin !== location.origin || (a.getAttribute('href') || '').startsWith('#')) return;
            ev.preventDefault();
            ev.stopImmediatePropagation();
            bar('İnternet yok, sayfa açılamıyor. Bağlantı gelince haber vereceğiz.', false);
        }, true);

        return { check, isOnline: () => online };
    })();

    // Barkod okuyucu koruması: okuyucu kodun ardından iki Enter (CR+LF) ya da aynı kodu art arda gönderebilir.
    // window.scanOnce(kod, async () => {...}) aynı okumayı bir kez işler.
    let scanBusy = false;
    let lastScan = { code: '', at: 0 };
    window.scanOnce = async (code, fn) => {
        if (scanBusy || (code === lastScan.code && Date.now() - lastScan.at < 150)) return null;
        scanBusy = true;
        try {
            return await fn();
        } finally {
            scanBusy = false;
            lastScan = { code, at: Date.now() };
        }
    };
    // Okuma sürerken ya da biter bitmez gelen artık Enter başka alana (ör. miktar) düşüp formu göndermesin
    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter' && (scanBusy || Date.now() - lastScan.at < 150)) {
            ev.preventDefault();
            ev.stopImmediatePropagation();
        }
    }, true);

    // PWA
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }

    // "Ana ekrana ekle" önerisi: telefonda, giriş yapılmış ve uygulama olarak açılmamışsa
    (() => {
        if (!document.querySelector('.bottom-nav')) return;
        const KEY = 'ana-ekran-ertele';
        const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
        const mobile = window.matchMedia('(pointer: coarse)').matches && Math.min(screen.width, screen.height) < 900;
        let until = 0;
        try { until = Number(localStorage.getItem(KEY) || 0); } catch { /* gizli sekme */ }
        if (standalone || !mobile || Date.now() < until) return;

        const ua = navigator.userAgent;
        const ios = /iphone|ipad|ipod/i.test(ua) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const iosSafari = ios && !/CriOS|FxiOS|EdgiOS|OPiOS|GSA/i.test(ua);
        const defer = (days) => { try { localStorage.setItem(KEY, String(Date.now() + days * 86400000)); } catch { /* yok */ } };
        const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const share = '<svg viewBox="0 0 16 16" width="15" height="15" aria-hidden="true" style="vertical-align:-2px"><path fill="currentColor" d="M8 0 4.5 3.5l.7.7L7.5 1.9V10h1V1.9l2.3 2.3.7-.7L8 0zM3 6v9h10V6h-3V5h4v11H2V5h4v1H3z"/></svg>';
        let deferredPrompt = null;

        const show = (mode) => {
            if (document.querySelector('.a2hs')) return;
            const name = document.querySelector('meta[name="apple-mobile-web-app-title"]')?.content || 'Uygulama';
            const icon = document.querySelector('link[rel="apple-touch-icon"]')?.href || '';
            const texts = {
                prompt: 'Uygulama gibi tam ekran açılır; tek dokunuşla girersiniz.',
                ios: `Alttaki ${share} <b>Paylaş</b> düğmesine (görünmüyorsa <b>•••</b> menüsünden Paylaş'a), ardından <b>Ana Ekrana Ekle</b>'ye dokunun.`,
                iosOther: `Adres çubuğundaki ${share} <b>Paylaş</b> düğmesinden <b>Ana Ekrana Ekle</b>'yi seçin. Safari'de de yapabilirsiniz.`,
                other: 'Tarayıcı menüsünden (<b>⋮</b>) <b>Ana ekrana ekle</b> ya da <b>Uygulamayı yükle</b>\'yi seçin.',
            };
            const el = document.createElement('div');
            el.className = 'a2hs';
            el.setAttribute('role', 'dialog');
            el.setAttribute('aria-label', 'Ana ekrana ekle');
            el.innerHTML = `
                <button type="button" class="btn-close a2hs-close" aria-label="Kapat"></button>
                <div class="a2hs-head">
                    ${icon ? `<img src="${esc(icon)}" alt="" class="a2hs-icon">` : ''}
                    <div><strong>${esc(name)} ana ekranınızda olsun</strong><div class="a2hs-text">${texts[mode]}</div></div>
                </div>
                <div class="a2hs-actions">
                    ${mode === 'prompt' ? '<button type="button" class="btn btn-dark a2hs-add">Ana ekrana ekle</button>' : '<button type="button" class="btn btn-dark a2hs-ok">Anladım</button>'}
                    <button type="button" class="btn btn-light a2hs-later">Daha sonra</button>
                </div>`;
            document.body.appendChild(el);
            requestAnimationFrame(() => el.classList.add('is-open'));
            const close = (days) => { defer(days); el.remove(); };
            el.querySelector('.a2hs-close').addEventListener('click', () => close(3));
            el.querySelector('.a2hs-later').addEventListener('click', () => close(3));
            el.querySelector('.a2hs-ok')?.addEventListener('click', () => close(30));
            el.querySelector('.a2hs-add')?.addEventListener('click', async () => {
                if (!deferredPrompt) return close(3);
                deferredPrompt.prompt();
                const choice = await deferredPrompt.userChoice.catch(() => null);
                deferredPrompt = null;
                close(choice?.outcome === 'accepted' ? 365 : 7);
            });
        };

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            setTimeout(() => show('prompt'), 1200);
        });
        window.addEventListener('appinstalled', () => { defer(365); document.querySelector('.a2hs')?.remove(); });
        setTimeout(() => {
            if (deferredPrompt || document.querySelector('.a2hs')) return;
            show(iosSafari ? 'ios' : ios ? 'iosOther' : 'other');
        }, ios ? 1500 : 4000);
    })();
})();
