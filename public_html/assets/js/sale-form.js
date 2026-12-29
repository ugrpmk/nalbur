// Veresiye ve alış formu: cari seçimi (müşteri/toptancı), ürün arama/barkod, satır hesapları
document.addEventListener('DOMContentLoaded', () => {
    'use strict';
    const cfg = window.SALE_FORM || {};
    const $ = (id) => document.getElementById(id);
    const form = $('sale-form');
    const lines = $('lines');
    const tpl = $('line-tpl');
    let lineNo = 0;

    const num = (v) => {
        // Sayı olarak gelen değerde nokta ondalıktır; yazılan metinde "1.500" binlik ayraçtır
        if (typeof v === 'number') return Number.isFinite(v) ? v : 0;
        let s = String(v ?? '').trim().replace(/\s/g, '');
        if (s === '') return 0;
        if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
        else if (/^-?[1-9]\d{0,2}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
        const n = parseFloat(s);
        return Number.isFinite(n) ? n : 0;
    };
    const fmt = (n, d = 2) => Number(n).toLocaleString('tr-TR', { minimumFractionDigits: d, maximumFractionDigits: d });
    // Birim fiyat: 12,50 ama 0,085 TL'lik vida 0,09'a yuvarlanmaz
    const fmtPrice = (n) => Number(n).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
    const fmtQty = (n) => Number(n).toLocaleString('tr-TR', { maximumFractionDigits: 3 });
    const money = (n) => fmt(n) + ' TL';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

    // ---------- Müşteri ----------
    const custId = $('customer_id');
    const custQ = $('customer-q');
    const custRes = $('customer-results');
    const pickCustomer = (c) => {
        custId.value = c.id;
        $('cs-name').textContent = c.name;
        $('cs-avatar').textContent = (c.name || '?').charAt(0).toLocaleUpperCase('tr-TR');
        $('cs-meta').textContent = (cfg.balanceLabel || 'Bakiye') + ': ' + money(c.balance || 0) + (c.phone ? ' · ' + c.phone : '');
        $('customer-selected').classList.remove('d-none');
        $('customer-search').classList.add('d-none');
        custRes.classList.add('d-none');
        $('product-q')?.focus();
        if (cfg.onPick) cfg.onPick(c);
    };
    $('cs-change')?.addEventListener('click', () => {
        $('customer-selected').classList.add('d-none');
        $('customer-search').classList.remove('d-none');
        custQ.value = '';
        if (cfg.partyOptional) custId.value = '';
        if (cfg.onClear) cfg.onClear();
        custQ.focus();
    });

    const renderCustomers = (items, q) => {
        let html = items.map((c, i) => `<button type="button" class="ac-item${i === 0 ? ' active' : ''}" data-i="${i}">
            <span>${esc(c.name)}<small>${esc(c.phone || '')}</small></span>
            <span class="ac-side ${c.balance > 0 ? 'text-danger' : ''}">${money(c.balance)}</span></button>`).join('');
        if (cfg.canNewCustomer && q) {
            html += `<button type="button" class="ac-item ac-new" data-new="1">+ "${esc(q)}" yeni ${cfg.partyLabel || 'müşteri'} olarak ekle</button>`;
        }
        if (!html) html = '<div class="ac-empty">Kayıt bulunamadı</div>';
        custRes.innerHTML = html;
        custRes.classList.remove('d-none');
        custRes._items = items;
    };
    const searchCustomers = debounce(async () => {
        const q = custQ.value.trim();
        try {
            const data = await api((cfg.partySearchUrl || '/api/musteri/ara') + '?q=' + encodeURIComponent(q));
            renderCustomers(data.items, q);
        } catch (e) { /* sessiz */ }
    }, 200);
    custQ?.addEventListener('input', searchCustomers);
    custQ?.addEventListener('focus', searchCustomers);
    custRes?.addEventListener('click', (ev) => {
        const b = ev.target.closest('.ac-item');
        if (!b) return;
        if (b.dataset.new) return openCustomerModal(custQ.value.trim());
        pickCustomer(custRes._items[+b.dataset.i]);
    });
    custQ?.addEventListener('keydown', (ev) => acKeys(ev, custRes));

    // Yeni müşteri penceresi
    const custModalEl = $('customer-modal');
    const custModal = custModalEl ? new bootstrap.Modal(custModalEl) : null;
    function openCustomerModal(name) {
        if (!custModal) return;
        $('qc-name').value = name;
        $('qc-phone').value = /^[\d\s+()-]{7,}$/.test(name) ? name : '';
        if ($('qc-phone').value) $('qc-name').value = '';
        $('qc-error').classList.add('d-none');
        custModal.show();
        setTimeout(() => ($('qc-name').value ? $('qc-phone') : $('qc-name')).focus(), 300);
    }
    $('customer-quick-form')?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const err = $('qc-error');
        try {
            const data = await api(cfg.partyQuickUrl || '/api/musteri/hizli', { method: 'POST', body: new FormData(ev.target) });
            custModal.hide();
            pickCustomer(data.customer);
        } catch (e) {
            err.textContent = e.message;
            err.classList.remove('d-none');
        }
    });

    // ---------- Liste klavye gezinmesi ----------
    function acKeys(ev, list) {
        if (list.classList.contains('d-none')) return;
        const items = [...list.querySelectorAll('.ac-item')];
        if (!items.length) return;
        let i = items.findIndex((x) => x.classList.contains('active'));
        if (ev.key === 'ArrowDown' || ev.key === 'ArrowUp') {
            ev.preventDefault();
            items[i]?.classList.remove('active');
            i = ev.key === 'ArrowDown' ? Math.min(items.length - 1, i + 1) : Math.max(0, i - 1);
            items[i].classList.add('active');
            items[i].scrollIntoView({ block: 'nearest' });
        } else if (ev.key === 'Enter' && i >= 0 && list !== prodRes) {
            ev.preventDefault();
            items[i].click();
        } else if (ev.key === 'Escape') {
            list.classList.add('d-none');
        }
    }
    document.addEventListener('click', (ev) => {
        document.querySelectorAll('.ac-list').forEach((l) => {
            if (!l.parentElement.contains(ev.target)) l.classList.add('d-none');
        });
    });

    // ---------- Satırlar ----------
    const incVat = $('inc-vat');

    function addLine(item = {}, focusField = null) {
        // Aynı ürün zaten varsa miktarı artır
        if (item.product_id) {
            const existing = [...lines.querySelectorAll('tr.line')].find((tr) => tr.querySelector('[data-f=product_id]').value === String(item.product_id));
            if (existing) {
                const q = existing.querySelector('[data-f=quantity]');
                q.value = fmtQty(num(q.value) + 1);
                existing.classList.add('flash');
                setTimeout(() => existing.classList.remove('flash'), 600);
                recalc();
                return existing;
            }
        }
        const tr = tpl.content.firstElementChild.cloneNode(true);
        const n = lineNo++;
        tr.querySelectorAll('[data-f]').forEach((el) => { el.name = `items[${n}][${el.dataset.f}]`; });
        const set = (f, v) => { tr.querySelector(`[data-f=${f}]`).value = v; };
        set('product_id', item.product_id || '');
        set('name', item.name || '');
        set('quantity', fmtQty(num(item.quantity ?? 1)));
        set('unit', item.unit || '');
        set('unit_price', item.unit_price !== undefined && item.unit_price !== '' ? fmtPrice(num(item.unit_price)) : '');
        set('discount_rate', num(item.discount_rate) ? fmtQty(num(item.discount_rate)) : '');
        const vat = tr.querySelector('[data-f=vat_rate]');
        const vatVal = String(item.vat_rate ?? cfg.defaultVat);
        if (![...vat.options].some((o) => o.value === String(num(vatVal)))) {
            vat.add(new Option('%' + fmtQty(num(vatVal)), String(num(vatVal))));
        }
        vat.value = String(num(vatVal));
        if (item.product_id) tr.querySelector('[data-f=name]').readOnly = true;
        lines.appendChild(tr);
        recalc();
        if (focusField) tr.querySelector(`[data-f=${focusField}]`).focus();
        return tr;
    }

    lines.addEventListener('input', recalc);
    lines.addEventListener('change', recalc);
    lines.addEventListener('click', (ev) => {
        if (ev.target.closest('.line-del')) {
            ev.target.closest('tr').remove();
            recalc();
        }
    });
    // Sayı alanında odaklanınca tümünü seç (hızlı düzeltme)
    lines.addEventListener('focusin', (ev) => {
        if (ev.target.matches('[data-f=quantity],[data-f=unit_price],[data-f=discount_rate]')) ev.target.select();
    });
    incVat.addEventListener('change', recalc);

    // Ledger::computeLines ile aynı hesap
    function recalc() {
        const inc = incVat.checked;
        let sub = 0, disc = 0, vatT = 0, tot = 0;
        const rows = [...lines.querySelectorAll('tr.line')];
        rows.forEach((tr) => {
            const g = (f) => tr.querySelector(`[data-f=${f}]`).value;
            const qty = num(g('quantity'));
            const price = num(g('unit_price'));
            const v = Math.max(0, num(g('vat_rate')));
            const d = Math.min(100, Math.max(0, num(g('discount_rate'))));
            const entered = qty * price;
            const netBefore = inc ? entered / (1 + v / 100) : entered;
            const discNet = netBefore * d / 100;
            const total = inc ? round2(entered * (1 - d / 100)) : round2((netBefore - discNet) * (1 + v / 100));
            const net = round2(total / (1 + v / 100));
            tr.querySelector('.line-total').textContent = fmt(total);
            sub += netBefore; disc += discNet; vatT += total - net; tot += total;
        });
        $('t-sub').textContent = money(sub);
        $('t-disc').textContent = '−' + money(disc);
        document.querySelectorAll('.t-disc-row').forEach((el) => el.classList.toggle('d-none', disc < 0.005));
        $('t-vat').textContent = money(vatT);
        $('t-total').textContent = money(tot);
        $('no-lines').classList.toggle('d-none', rows.length > 0);
        updateButton(tot);
    }
    const round2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
    const round4 = (n) => Math.round((n + Number.EPSILON) * 10000) / 10000;
    function updateButton(tot) {
        const amountMode = $('mode-amount').checked;
        const v = amountMode ? num($('amount').value) : tot;
        $('btn-total').textContent = v > 0 ? '· ' + money(v) : '';
    }

    // ---------- Ürün arama / barkod ----------
    const prodQ = $('product-q');
    const prodRes = $('product-results');
    // Alış formunda son maliyet (KDV dahil TL), veresiyede satış fiyatı kullanılır
    const productToLine = (p) => {
        const gross = cfg.priceSource === 'cost' ? (p.cost_tl ?? 0) : p.sale_price;
        return {
            product_id: p.id, name: p.name, quantity: 1, unit: p.unit,
            unit_price: gross ? (incVat.checked ? gross : round4(gross / (1 + p.vat_rate / 100))) : '',
            vat_rate: p.vat_rate,
        };
    };
    const pickProduct = (p) => {
        addLine(productToLine(p));
        prodQ.value = '';
        prodRes.classList.add('d-none');
        prodQ.focus();
    };
    const renderProducts = (items, q) => {
        let html = items.map((p, i) => `<button type="button" class="ac-item${i === 0 ? ' active' : ''}" data-i="${i}">
            <span>${esc(p.name)}<small>${esc(p.barcode || p.stock_code || '')}</small></span>
            <span class="ac-side">${cfg.priceSource === "cost" && p.cost_tl != null ? money(p.cost_tl) + "<small>son maliyet</small>" : money(p.sale_price) + "<small>/ " + esc(p.unit) + "</small>"}</span></button>`).join('');
        if (q) {
            html += `<button type="button" class="ac-item ac-new" data-free="1">+ "${esc(q)}" serbest satır olarak ekle</button>`;
            if (cfg.canQuickProduct) html += `<button type="button" class="ac-item ac-new" data-quick="1">+ Ürün kartı açarak ekle</button>`;
        }
        prodRes.innerHTML = html;
        prodRes.classList.toggle('d-none', !html);
        prodRes._items = items;
    };
    let lastQ = '';
    let skipQ = null;
    const searchProducts = debounce(async () => {
        const q = prodQ.value.trim();
        if (q === skipQ) return;
        lastQ = q;
        if (q.length < 2) { prodRes.classList.add('d-none'); return; }
        try {
            const data = await api('/api/urun/ara?q=' + encodeURIComponent(q));
            if (q === lastQ) renderProducts(data.items, q);
        } catch (e) { /* sessiz */ }
    }, 200);
    prodQ.addEventListener('input', () => { skipQ = null; searchProducts(); });
    // Okuyucu kodun ardından iki Enter (CR+LF) gönderebilir; ilk arama sürerken gelen Enter yok sayılır
    let looking = false;
    let lastScan = { code: '', at: 0 };
    prodQ.addEventListener('keydown', async (ev) => {
        acKeys(ev, prodRes);
        if (ev.key !== 'Enter') return;
        ev.preventDefault();
        if (looking || ev.repeat) return;
        const q = prodQ.value.trim();
        if (!q) return;
        skipQ = q;
        lastQ = '';
        // Barkod okuyucu genelde rakamları yazıp Enter gönderir
        if (/^[A-Za-z0-9-]{4,}$/.test(q) && !/\s/.test(q)) {
            if (q === lastScan.code && Date.now() - lastScan.at < 150) { prodQ.value = ''; return; }
            looking = true;
            let found = false;
            try { found = await lookup(q); } finally { looking = false; }
            if (found) { if (!prodQ.value) lastScan = { code: q, at: Date.now() }; return; }
        }
        const active = prodRes.querySelector('.ac-item.active');
        if (active && !prodRes.classList.contains('d-none')) active.click();
    });
    prodRes.addEventListener('click', (ev) => {
        const b = ev.target.closest('.ac-item');
        if (!b) return;
        const q = prodQ.value.trim();
        if (b.dataset.free) {
            addLine({ name: q, quantity: 1 }, 'unit_price');
            prodQ.value = '';
            prodRes.classList.add('d-none');
        } else if (b.dataset.quick) {
            openProductModal(/^\d{6,}$/.test(q) ? { barcode: q } : { name: q });
        } else {
            pickProduct(prodRes._items[+b.dataset.i]);
        }
    });

    async function lookup(code) {
        try {
            const data = await api('/api/urun/bul?kod=' + encodeURIComponent(code));
            if (data.product) {
                pickProduct(data.product);
                return true;
            }
            if (/^\d{6,}$/.test(code)) {
                notFound(code);
                return true;
            }
        } catch (e) { /* sessiz */ }
        return false;
    }
    function notFound(code) {
        prodRes.innerHTML = `<div class="ac-empty">${esc(code)} barkodlu ürün kayıtlı değil.</div>`
            + (cfg.canQuickProduct ? `<button type="button" class="ac-item ac-new active" data-quick="1">+ Bu barkodla ürün ekle</button>` : '')
            + `<button type="button" class="ac-item ac-new" data-free="1">+ Serbest satır olarak ekle</button>`;
        prodRes.classList.remove('d-none');
        prodQ.select();
    }

    $('scan-btn').addEventListener('click', () => {
        if (typeof window.openScanner !== 'function') return alert('Kamera kullanılamıyor.');
        window.openScanner(async (code) => {
            prodQ.value = code;
            await lookup(code);
        });
    });
    $('free-line-btn').addEventListener('click', () => addLine({ quantity: 1 }, 'name'));

    // Hızlı ürün ekleme
    const prodModalEl = $('product-modal');
    const prodModal = prodModalEl ? new bootstrap.Modal(prodModalEl) : null;
    function openProductModal(pre) {
        if (!prodModal) return;
        prodRes.classList.add('d-none');
        $('qp-name').value = pre.name || '';
        $('qp-barcode').value = pre.barcode || '';
        if ($('qp-price')) $('qp-price').value = '';
        if ($('qp-cost')) $('qp-cost').value = '';
        $('qp-error').classList.add('d-none');
        prodModal.show();
        setTimeout(() => $('qp-name').focus(), 300);
    }
    $('product-quick-form')?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const err = $('qp-error');
        try {
            const data = await api(cfg.quickProductUrl, { method: 'POST', body: new FormData(ev.target) });
            prodModal.hide();
            pickProduct(data.product);
        } catch (e) {
            err.textContent = e.message;
            err.classList.remove('d-none');
        }
    });

    // ---------- Giriş şekli ----------
    const applyMode = () => {
        const amount = $('mode-amount').checked;
        $('items-section').classList.toggle('d-none', amount);
        $('amount-section').classList.toggle('d-none', !amount);
        lines.querySelectorAll('input,select').forEach((el) => { el.disabled = amount; });
        recalc();
        if (amount) $('amount').focus();
    };
    document.querySelectorAll('[name=entry_mode]').forEach((r) => r.addEventListener('change', applyMode));
    $('amount').addEventListener('input', () => recalc());

    // Barkod okuyucu Enter'ı formu göndermesin
    form.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter' && ev.target.tagName === 'INPUT' && ev.target.id !== 'amount') ev.preventDefault();
    });
    form.addEventListener('submit', (ev) => {
        if (!custId.value && !cfg.partyOptional) {
            ev.preventDefault();
            ev.stopPropagation();
            alert('Önce ' + (cfg.partyLabel || 'müşteri') + ' seçin.');
            custQ?.focus();
        }
    });

    (cfg.items || []).forEach((it) => addLine(it));
    applyMode();
    if (custId.value && !$('mode-amount').checked && !(cfg.items || []).length) prodQ.focus();
});
