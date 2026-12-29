(() => {
    'use strict';
    const cfg = window.PRODUCT_FORM || {};
    const $ = (id) => document.getElementById(id);
    const form = $('product-form');
    if (!form) return;

    const num = (v) => {
        if (typeof v === 'number') return Number.isFinite(v) ? v : 0;
        v = String(v || '').trim().replace(/\s/g, '');
        if (v.includes(',')) v = v.replace(/\./g, '').replace(',', '.');
        else if (/^-?[1-9]\d{0,2}(\.\d{3})+$/.test(v)) v = v.replace(/\./g, '');
        const n = parseFloat(v);
        return Number.isFinite(n) ? n : 0;
    };
    const fmt = (n, d = 2) => n.toLocaleString('tr-TR', { minimumFractionDigits: d, maximumFractionDigits: d });
    const fmtInput = (n, d = 2) => n.toFixed(d).replace('.', ',');
    const roundStep = (v) => {
        const s = cfg.rounding || 0;
        if (s <= 0) return Math.round(v * 100) / 100;
        return Math.round(Math.ceil(Math.round(v / s * 1e6) / 1e6) * s * 100) / 100;
    };

    // ---- Fiyat hesabı ----
    if (cfg.canCost) {
        const cost = $('cost_price');
        const currency = $('cost_currency');
        const inclVat = $('cost_includes_vat');
        const profit = $('profit_rate');
        const sale = $('sale_price');
        const vatSel = $('vat_rate_id');
        const fxNote = $('fx-note');
        const isAuto = () => $('mode_auto').checked;

        const vat = () => num(vatSel.selectedOptions[0]?.dataset.rate);
        const rate = () => (cfg.rates[currency.value] || 0);
        const netCost = () => {
            let tl = num(cost.value) * rate();
            if (inclVat.checked && vat() > 0) tl /= (1 + vat() / 100);
            return tl;
        };

        const render = () => {
            const net = netCost();
            const v = vat();
            const s = num(sale.value);
            const saleNet = s / (1 + v / 100);
            const set = (k, val) => { form.querySelector(`[data-calc="${k}"]`).textContent = val; };
            set('net_cost', net ? fmt(net) + ' TL' : '—');
            set('gross_cost', net ? fmt(net * (1 + v / 100)) + ' TL' : '—');
            set('sale_net', s ? fmt(saleNet) + ' TL' : '—');
            const pa = saleNet - net;
            set('profit_amount', s && net ? fmt(pa) + ' TL' : '—');
            form.querySelector('[data-calc="profit_amount"]').classList.toggle('text-danger', s > 0 && net > 0 && pa < 0);

            if (currency.value !== 'TRY') {
                fxNote.hidden = false;
                fxNote.textContent = rate()
                    ? `1 ${currency.value} = ${fmt(rate(), 4)} TL (Altınkaynak satış)`
                    : `${currency.value} kuru henüz alınmadı`;
            } else {
                fxNote.hidden = true;
            }
        };

        const fromProfit = () => {
            const net = netCost();
            if (!net) { render(); return; }
            sale.value = fmtInput(roundStep(net * (1 + num(profit.value) / 100) * (1 + vat() / 100)));
            render();
        };
        const fromSale = () => {
            const net = netCost();
            if (net > 0) {
                const saleNet = num(sale.value) / (1 + vat() / 100);
                profit.value = fmtInput((saleNet / net - 1) * 100);
            }
            render();
        };
        // Her iki alan da yazılabilir; hangisine yazılırsa fiyat ondan belirlenir
        const setMode = (auto) => {
            $(auto ? 'mode_auto' : 'mode_manual').checked = true;
            sale.classList.toggle('bg-light', auto);
            profit.classList.toggle('bg-light', !auto);
        };
        const syncMode = () => {
            setMode(isAuto());
            isAuto() ? fromProfit() : fromSale();
        };

        [cost, currency, inclVat, vatSel].forEach((el) => el.addEventListener('input', () => (isAuto() ? fromProfit() : fromSale())));
        [cost, currency, inclVat, vatSel].forEach((el) => el.addEventListener('change', () => (isAuto() ? fromProfit() : fromSale())));
        profit.addEventListener('input', () => { if (!isAuto()) setMode(true); fromProfit(); });
        sale.addEventListener('input', () => { if (isAuto()) setMode(false); fromSale(); });
        form.querySelectorAll('input[name=price_mode]').forEach((r) => r.addEventListener('change', syncMode));

        // Kategori seçilince varsayılan kâr oranı (yeni üründe)
        $('category_id').addEventListener('change', (e) => {
            const p = e.target.selectedOptions[0]?.dataset.profit;
            if (p && isAuto() && form.action.endsWith('/urunler')) {
                profit.value = fmtInput(num(p));
                fromProfit();
            }
        });
        syncMode();
    }

    // ---- Barkod ----
    $('gen-barcode')?.addEventListener('click', async () => {
        const input = $('barcode');
        if (input.value && !confirm('Mevcut barkodun yerine yeni barkod oluşturulsun mu?')) return;
        try {
            const res = await api('/api/urun/yeni-barkod');
            input.value = res.barcode;
        } catch (e) { alert(e.message); }
    });
    $('scan-btn')?.addEventListener('click', () => {
        window.openScanner?.((code) => { $('barcode').value = code; });
    });
    // USB okuyucu Enter gönderir; barkod alanında formu göndermesin
    $('barcode')?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') { e.preventDefault(); $('name').focus(); }
    });

    // ---- Marka ve raf: kayıtlılardan tamamla, yoksa yeni ----
    const suggest = (id, values, noun) => {
        const input = $(id);
        const list = $(id + '-list');
        if (!input || !list) return;
        const key = (s) => s.trim().replace(/\s+/g, ' ').replace(/[İIı]/g, 'i').toLowerCase();
        const loose = (s) => key(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '');
        let active = -1;
        const items = () => [...list.children];
        const hide = () => {
            list.classList.add('d-none');
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            active = -1;
        };
        const mark = (i) => {
            active = i;
            items().forEach((el, k) => {
                el.classList.toggle('active', k === i);
                el.setAttribute('aria-selected', k === i ? 'true' : 'false');
            });
            if (i >= 0) {
                input.setAttribute('aria-activedescendant', items()[i].id);
                items()[i].scrollIntoView({ block: 'nearest' });
            } else input.removeAttribute('aria-activedescendant');
        };
        const pick = (value) => { input.value = value; hide(); };
        const show = (all) => {
            const text = input.value.trim().replace(/\s+/g, ' ');
            const t = all ? '' : loose(text);
            const starts = values.filter((b) => loose(b).startsWith(t));
            const inside = t ? values.filter((b) => !loose(b).startsWith(t) && loose(b).includes(t)) : [];
            const exact = values.find((b) => key(b) === key(text));
            const rows = [...starts, ...inside].map((b) => ({ value: b, label: b }));
            if (exact && !all) rows.sort((a, b) => (b.value === exact) - (a.value === exact));
            if (text && !exact) rows.push({ value: text, label: `“${text}” yeni ${noun} olarak ekle`, isNew: true });
            if (!rows.length) return hide();
            list.replaceChildren(...rows.map((r, i) => {
                const el = document.createElement('button');
                el.type = 'button';
                el.className = 'ac-item';
                el.id = id + '-opt-' + i;
                el.tabIndex = -1;
                el.setAttribute('role', 'option');
                el.dataset.value = r.value;
                const span = document.createElement(r.isNew ? 'strong' : 'span');
                span.textContent = r.label;
                el.append(span);
                return el;
            }));
            list.classList.remove('d-none');
            input.setAttribute('aria-expanded', 'true');
            // Yazılanla başlayan kayıt varsa Enter onu tamamlar, yoksa yeni kayıt satırı seçilidir
            // ("A1" yazarken "A10" kendiliğinden seçilmez)
            const best = exact ? 0 : starts.findIndex((b) => !(/\d$/.test(t) && /^\d/.test(loose(b).slice(t.length))));
            mark(!t ? -1 : (best >= 0 ? best : rows.length - 1));
        };
        input.addEventListener('focus', () => show(true));
        input.addEventListener('click', () => { if (list.classList.contains('d-none')) show(true); });
        input.addEventListener('input', () => show(false));
        input.addEventListener('keydown', (e) => {
            const open = !list.classList.contains('d-none');
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                if (!open) return show(true);
                const n = items().length;
                mark(e.key === 'ArrowDown' ? (active + 1) % n : (active <= 0 ? n - 1 : active - 1));
            } else if (e.key === 'Enter' && open && active >= 0) {
                e.preventDefault();
                pick(items()[active].dataset.value);
            } else if (e.key === 'Escape' && open) {
                e.preventDefault();
                hide();
            }
        });
        // Listeye basınca alan odağı kaybetmesin
        list.addEventListener('mousedown', (e) => e.preventDefault());
        list.addEventListener('click', (e) => {
            const el = e.target.closest('.ac-item');
            if (el) pick(el.dataset.value);
        });
        input.addEventListener('blur', () => {
            const exact = values.find((b) => key(b) === key(input.value));
            if (exact && !productId) input.value = exact;
            hide();
        });
    };
    suggest('brand', cfg.brands || [], 'marka');
    suggest('shelf', cfg.shelves || [], 'raf');

    // ---- Kategori ekle ----
    $('add-category')?.addEventListener('click', async () => {
        const name = prompt('Yeni kategori adı');
        if (!name) return;
        try {
            const body = new FormData();
            body.append('name', name);
            const res = await api('/api/kategori', { method: 'POST', body });
            const sel = $('category_id');
            let opt = [...sel.options].find((o) => o.value == res.category.id);
            if (!opt) {
                opt = new Option(res.category.name, res.category.id);
                sel.add(opt);
            }
            sel.value = res.category.id;
        } catch (e) { alert(e.message); }
    });

    // ---- Fotoğraf: küçültme + yüzdeli yükleme ----
    // Kayıtlı üründe seçilen fotoğraf hemen yüklenir; yeni üründe "Kaydet" ile birlikte gider.
    const photo = $('photo');
    const productId = photo?.dataset.productId || '';
    let pending = null;

    const showPreview = (src) => {
        const preview = $('photo-preview');
        preview.innerHTML = '';
        const img = new Image();
        img.alt = '';
        img.src = src;
        preview.appendChild(img);
    };

    photo?.addEventListener('change', async () => {
        const file = photo.files && photo.files[0];
        if (!file) return;
        const ov = PhotoUpload.overlay();
        ov.step('Fotoğraf hazırlanıyor…', 1);
        const prepared = await PhotoUpload.prepare(file);
        photo.value = ''; // asıl dosya formla bir daha gönderilmesin; aynı fotoğraf yeniden seçilebilsin
        showPreview(URL.createObjectURL(prepared));

        if (!productId) {
            pending = prepared;
            ov.done('Fotoğraf hazır. Ürünü kaydettiğinizde yüklenecek.', [{ label: 'Tamam', primary: true }]);
            return;
        }
        const fd = new FormData();
        fd.append('photo', prepared, 'urun.jpg');
        ov.step('Fotoğraf yükleniyor…', 1);
        try {
            const res = await PhotoUpload.send('/urunler/' + productId + '/foto-yukle', fd, (p) => {
                ov.pct(p);
                if (p >= 99) ov.step('Fotoğraf işleniyor…');
            });
            showPreview(res.photo);
            $('remove_photo')?.closest('.form-check')?.remove();
            ov.done('Fotoğraf kaydedildi.', [
                { label: 'Ürüne dön', href: '/urunler/' + productId, primary: true },
                { label: 'Düzenlemeye devam et' },
            ]);
        } catch (e) {
            ov.fail(e.message, [{ label: 'Kapat', primary: true }]);
        }
    });

    // Yeni üründe fotoğraf seçildiyse form arka planda, yüzdeli gönderilir
    form.addEventListener('submit', async (ev) => {
        if (!pending || ev.defaultPrevented) return;
        ev.preventDefault();
        const fd = new FormData(form);
        fd.delete('photo');
        fd.append('photo', pending, 'urun.jpg');
        if (ev.submitter?.name) fd.append(ev.submitter.name, ev.submitter.value);
        const ov = PhotoUpload.overlay();
        ov.step('Ürün ve fotoğraf kaydediliyor…', 1);
        const unlock = () => form.querySelectorAll('button').forEach((b) => { b.disabled = false; });
        try {
            const res = await PhotoUpload.send(form.action, fd, (p) => ov.pct(p));
            ov.done('Ürün kaydedildi.', []);
            window.location.href = res.redirect || '/urunler';
        } catch (e) {
            unlock();
            form.classList.remove('is-loading');
            ov.fail(e.message, [{ label: 'Kapat', primary: true }]);
        }
    });
})();
