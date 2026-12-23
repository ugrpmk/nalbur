// Fotoğraf yükleme: tarayıcıda küçültme + yüzdeli ilerleme penceresi
//   PhotoUpload.prepare(file)              -> küçültülmüş File (iOS'ta bellek dostu)
//   PhotoUpload.send(url, formData, onPct) -> Promise<json>
//   PhotoUpload.overlay()                  -> { step(text, pct), done(text, buttons), fail(text), close() }
(() => {
    'use strict';
    const MAX_SIDE = 1600;

    const loadImage = (file) => new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        const timer = setTimeout(() => { URL.revokeObjectURL(url); reject(new Error('timeout')); }, 20000);
        img.onload = () => { clearTimeout(timer); resolve({ img, url }); };
        img.onerror = () => { clearTimeout(timer); URL.revokeObjectURL(url); reject(new Error('decode')); };
        img.src = url;
    });

    // createImageBitmap yerine <img> + küçük tuval: iOS Safari'de büyük kamera fotoğraflarında takılmaz,
    // yön bilgisi (EXIF) tarayıcı tarafından uygulanır.
    async function prepare(file) {
        if (!file) return file;
        try {
            const { img, url } = await loadImage(file);
            const w = img.naturalWidth, h = img.naturalHeight;
            const scale = Math.min(1, MAX_SIDE / Math.max(w, h));
            if (scale === 1 && file.size < 1500000 && /^image\/(jpeg|png|webp)$/.test(file.type)) {
                URL.revokeObjectURL(url);
                return file;
            }
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(w * scale));
            canvas.height = Math.max(1, Math.round(h * scale));
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            URL.revokeObjectURL(url);
            const blob = await new Promise((r) => canvas.toBlob(r, 'image/jpeg', 0.85));
            canvas.width = canvas.height = 0; // iOS: tuval belleğini hemen bırak
            if (!blob) return file;
            try { return new File([blob], 'urun.jpg', { type: 'image/jpeg' }); } catch { blob.name = 'urun.jpg'; return blob; }
        } catch {
            return file; // okunamazsa olduğu gibi gönderilir; sunucu küçültür
        }
    }

    function send(url, formData, onPct) {
        return new Promise((resolve, reject) => {
            const xhr = new XMLHttpRequest();
            xhr.open('POST', url);
            xhr.timeout = 180000;
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'application/json');
            const token = document.querySelector('meta[name="csrf-token"]')?.content;
            if (token) xhr.setRequestHeader('X-CSRF-Token', token);
            xhr.upload.onprogress = (e) => {
                if (e.lengthComputable && onPct) onPct(Math.max(1, Math.min(99, Math.round((e.loaded / e.total) * 99))));
            };
            xhr.onload = () => {
                let data = null;
                try { data = JSON.parse(xhr.responseText); } catch { /* yanıt JSON değil */ }
                if (xhr.status >= 200 && xhr.status < 300 && data) {
                    onPct?.(100);
                    resolve(data);
                } else if (xhr.status === 401) {
                    reject(new Error('Oturum süresi doldu. Sayfayı yenileyip tekrar giriş yapın.'));
                } else if (xhr.status === 413) {
                    reject(new Error('Fotoğraf sunucu için çok büyük.'));
                } else {
                    reject(new Error(data?.error || 'Yükleme başarısız oldu (' + xhr.status + ').'));
                }
            };
            xhr.onerror = () => reject(new Error('Bağlantı kesildi. İnternetinizi kontrol edip tekrar deneyin.'));
            xhr.ontimeout = () => reject(new Error('Yükleme çok uzun sürdü. Tekrar deneyin.'));
            xhr.send(formData);
        });
    }

    function overlay() {
        const el = document.createElement('div');
        el.className = 'up-overlay';
        el.setAttribute('role', 'dialog');
        el.setAttribute('aria-modal', 'true');
        el.innerHTML = `
            <div class="up-box">
                <div class="up-title">Fotoğraf hazırlanıyor…</div>
                <div class="up-pct">1%</div>
                <div class="progress" role="progressbar" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:1%"></div></div>
                <div class="up-actions"></div>
            </div>`;
        document.body.appendChild(el);
        const title = el.querySelector('.up-title');
        const pct = el.querySelector('.up-pct');
        const bar = el.querySelector('.progress-bar');
        const prog = el.querySelector('.progress');
        const actions = el.querySelector('.up-actions');
        const set = (p) => {
            pct.textContent = p + '%';
            bar.style.width = p + '%';
            prog.setAttribute('aria-valuenow', p);
        };
        const buttons = (list) => {
            actions.innerHTML = '';
            list.forEach((b) => {
                const btn = document.createElement(b.href ? 'a' : 'button');
                btn.className = 'btn btn-lg ' + (b.primary ? 'btn-dark' : 'btn-light');
                btn.textContent = b.label;
                if (b.href) btn.href = b.href; else btn.type = 'button';
                btn.addEventListener('click', () => { if (!b.href) close(); b.onClick?.(); });
                actions.appendChild(btn);
            });
            actions.querySelector('.btn-dark, .btn')?.focus();
        };
        const close = () => el.remove();
        return {
            step(text, p) { title.textContent = text; if (p !== undefined) set(p); },
            pct: set,
            done(text, list) {
                el.classList.add('is-done');
                set(100);
                title.textContent = text;
                buttons(list);
            },
            fail(text, list) {
                el.classList.add('is-failed');
                title.textContent = text;
                pct.textContent = '';
                buttons(list || [{ label: 'Kapat', primary: true }]);
            },
            close,
        };
    }

    window.PhotoUpload = { prepare, send, overlay };
})();
