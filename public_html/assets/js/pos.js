// Hızlı satış ekranı: sepet, barkod, ödeme
document.addEventListener('DOMContentLoaded', () => {
    'use strict';
    const cfg = window.POS || {};
    const $ = (id) => document.getElementById(id);
    const STORE = 'pos.cart.v1';

    const num = (v) => {
        // Sayı olarak gelen değerde nokta ondalıktır; yazılan metinde "1.500" binlik ayraçtır
        if (typeof v === 'number') return Number.isFinite(v) ? v : 0;
        let s = String(v ?? '').trim().replace(/\s/g, '').replace(/TL$/i, '');
        if (s === '') return 0;
        if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.');
        else if (/^-?[1-9]\d{0,2}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, '');
        const n = parseFloat(s);
        return Number.isFinite(n) ? n : 0;
    };
    const round2 = (n) => Math.round((n + Number.EPSILON) * 100) / 100;
    const fmt = (n) => Number(n).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const fmtPrice = (n) => Number(n).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 4 });
    // Sunucuya giden sayı virgülle yazılır: 1.125 → "1,125" (nokta binlik sayılırdı)
    const wire = (v) => (typeof v === 'number' ? String(v).replace('.', ',') : String(v ?? ''));
    const fmtQty = (n) => Number(n).toLocaleString('tr-TR', { maximumFractionDigits: 3 });
    const money = (n) => fmt(n) + ' TL';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const debounce = (fn, ms) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

    // ---------- Sepet durumu ----------
    let state = { lines: [], customer: null, target: '' };
    try { state = Object.assign(state, JSON.parse(localStorage.getItem(STORE) || '{}')); } catch (e) { /* bozuk kayıt */ }
    const save = () => localStorage.setItem(STORE, JSON.stringify(state));

    const lineTotal = (l) => round2(num(l.quantity) * num(l.unit_price) * (1 - num(l.discount_rate) / 100));
    const gross = () => round2(state.lines.reduce((s, l) => s + lineTotal(l), 0));
    const total = () => {
        const g = gross();
        const t = cfg.canDiscount ? num(state.target) : 0;
        return t > 0 && t < g ? round2(t) : g;
    };

    const linesEl = $('pos-lines');
    const tpl = $('pos-line-tpl');

    function render() {
        linesEl.innerHTML = '';
        state.lines.forEach((l, i) => {
            const node = tpl.content.firstElementChild.cloneNode(true);
            node.dataset.i = i;
            const free = !l.product_id;
            const nameIn = node.querySelector('.pos-name');
            const nameTx = node.querySelector('.pos-name-text');
            if (free) { nameIn.value = l.name || ''; nameTx.remove(); } else { nameIn.remove(); nameTx.textContent = l.name; }
            node.querySelector('.pos-meta').textContent = (l.unit ? l.unit + ' · ' : '') + fmtPrice(num(l.unit_price)) + ' TL' + (num(l.discount_rate) ? ' · isk. %' + fmtQty(num(l.discount_rate)) : '');
            node.querySelector('[data-f=quantity]').value = fmtQty(num(l.quantity));
            const price = node.querySelector('[data-f=unit_price]');
            price.value = l.unit_price === '' ? '' : fmtPrice(num(l.unit_price));
            price.readOnly = !free && !cfg.canDiscount;
            price.tabIndex = price.readOnly ? -1 : 0;
            node.querySelector('.pos-line-total').textContent = fmt(lineTotal(l));
            linesEl.appendChild(node);
        });
        updateTotals();
        save();
    }
    function updateTotals() {
        const g = gross();
        const t = total();
        const n = state.lines.reduce((s, l) => s + (l.allow_decimal ? 1 : num(l.quantity)), 0);
        $('pos-total').textContent = money(t);
        $('pos-gross').textContent = money(g);
        $('pos-disc').textContent = '−' + money(g - t);
        document.querySelectorAll('.pos-disc-row').forEach((el) => el.classList.toggle('d-none', g - t < 0.005));
        $('pos-empty').classList.toggle('d-none', state.lines.length > 0);
        $('pos-count').textContent = state.lines.length ? '(' + fmtQty(n) + ')' : '';
        $('pos-m-count').textContent = fmtQty(n);
        $('pos-m-total').textContent = money(t);
        $('pos-mobile-bar').classList.toggle('d-none', !state.lines.length);
        if ($('pos-target') && document.activeElement !== $('pos-target')) $('pos-target').value = state.target ? fmt(num(state.target)) : '';
        save();
    }

    function addProduct(p, qty = 1) {
        const ex = state.lines.findIndex((l) => l.product_id === p.id && !num(l.discount_rate) && num(l.unit_price) === p.sale_price);
        if (ex >= 0) {
            state.lines[ex].quantity = num(state.lines[ex].quantity) + qty;
            // Son eklenen en üstte görünsün
            state.lines.unshift(state.lines.splice(ex, 1)[0]);
        } else {
            state.lines.unshift({
                product_id: p.id, name: p.name, unit: p.unit, unit_price: p.sale_price, vat_rate: p.vat_rate,
                discount_rate: 0, quantity: qty, allow_decimal: p.allow_decimal, list_price: p.sale_price,
            });
        }
        render();
        flashLine(0);
        if (!p.sale_price) {
            const pr = linesEl.querySelector('.pos-line [data-f=unit_price]');
            if (pr && !pr.readOnly) pr.focus();
        }
    }
    function addFree(name = '') {
        state.lines.unshift({ product_id: null, name, unit: '', unit_price: '', vat_rate: 20, discount_rate: 0, quantity: 1 });
        render();
        const first = linesEl.querySelector('.pos-line');
        (name ? first.querySelector('[data-f=unit_price]') : first.querySelector('[data-f=name]'))?.focus();
    }
    function flashLine(i) {
        const el = linesEl.children[i];
        if (!el) return;
        el.classList.add('flash');
        setTimeout(() => el.classList.remove('flash'), 600);
    }

    linesEl.addEventListener('click', (ev) => {
        const b = ev.target.closest('[data-act]');
        if (!b) return;
        const i = +b.closest('.pos-line').dataset.i;
        const l = state.lines[i];
        const step = l.allow_decimal ? 0.5 : 1;
        if (b.dataset.act === 'inc') l.quantity = num(l.quantity) + step;
        if (b.dataset.act === 'dec') {
            l.quantity = num(l.quantity) - step;
            if (l.quantity <= 0) state.lines.splice(i, 1);
        }
        if (b.dataset.act === 'del') state.lines.splice(i, 1);
        render();
    });
    linesEl.addEventListener('input', (ev) => {
        const f = ev.target.dataset.f;
        if (!f) return;
        const row = ev.target.closest('.pos-line');
        const l = state.lines[+row.dataset.i];
        l[f] = f === 'name' ? ev.target.value : ev.target.value;
        if (f !== 'name') {
            row.querySelector('.pos-line-total').textContent = fmt(lineTotal(l));
            updateTotals();
        } else save();
    });
    linesEl.addEventListener('change', (ev) => {
        const f = ev.target.dataset.f;
        if (f === 'quantity' || f === 'unit_price') {
            const l = state.lines[+ev.target.closest('.pos-line').dataset.i];
            if (f === 'quantity' && num(l.quantity) <= 0) l.quantity = 1;
            render();
        }
    });
    linesEl.addEventListener('keydown', (ev) => {
        if (ev.key === 'Enter') { ev.preventDefault(); ev.target.blur(); $('pos-q').focus(); }
    });

    $('pos-clear').addEventListener('click', () => {
        if (state.lines.length && !confirm('Sepet boşaltılsın mı?')) return;
        reset();
    });
    function reset() {
        state = { lines: [], customer: null, target: '' };
        render();
        renderCustomer();
        $('pos-q').focus();
    }

    // ---------- Ürün arama / barkod ----------
    const q = $('pos-q');
    const res = $('pos-results');
    let lastQ = '';
    const showResults = (items, text) => {
        let html = items.map((p, i) => `<button type="button" class="ac-item${i === 0 ? ' active' : ''}" data-i="${i}">
            <span>${esc(p.name)}<small>${esc(p.barcode || p.stock_code || '')}${p.track_stock ? ` · <span class="${p.stock_qty <= 0 ? 'text-danger' : ''}">stok ${esc(Number(p.stock_qty).toLocaleString('tr-TR', { maximumFractionDigits: 3 }))}</span>` : ''}</small></span>
            <span class="ac-side">${money(p.sale_price)}<small>/ ${esc(p.unit)}</small></span></button>`).join('');
        if (text) html += `<button type="button" class="ac-item ac-new" data-free="1">+ "${esc(text)}" serbest kalem olarak ekle</button>`;
        res.innerHTML = html;
        res._items = items;
        res.classList.toggle('d-none', !html);
    };
    const search = debounce(async () => {
        const text = q.value.trim().replace(/^\d+(?:[.,]\d+)?\*/, '');
        lastQ = text;
        if (text.length < 2) { res.classList.add('d-none'); return; }
        try {
            const data = await api('/api/urun/ara?q=' + encodeURIComponent(text));
            // Barkod okutulup sepete eklendiyse geç gelen arama sonucu açılmasın
            if (text === lastQ && q.value.trim() !== '') showResults(data.items, text);
        } catch (e) { /* sessiz */ }
    }, 200);
    q.addEventListener('input', search);

    // "3*8690..." → 3 adet
    const parseQty = (s) => {
        const m = s.match(/^(\d+(?:[.,]\d+)?)\*(.*)$/);
        return m ? [num(m[1]) || 1, m[2].trim()] : [1, s];
    };
    let pendingQty = 1;
    // Okuyucu kodun ardından iki Enter (CR+LF) gönderebilir; ilk arama sürerken gelen Enter yok sayılır
    let looking = false;
    let lastScan = { code: '', at: 0 };
    q.addEventListener('keydown', async (ev) => {
        if (['ArrowDown', 'ArrowUp', 'Escape'].includes(ev.key)) return acKeys(ev);
        if (ev.key !== 'Enter') return;
        ev.preventDefault();
        if (looking || ev.repeat) return;
        const [qty, text] = parseQty(q.value.trim());
        if (!text) return;
        lastQ = '';
        if (/^[A-Za-z0-9-]{4,}$/.test(text)) {
            // Aynı kod 150 ms içinde ikinci kez gelirse okuyucu tekrarıdır
            if (text === lastScan.code && Date.now() - lastScan.at < 150) { q.value = ''; return; }
            looking = true;
            let found = false;
            try { found = await lookup(text, qty); } finally { looking = false; }
            if (found) { if (!q.value) lastScan = { code: text, at: Date.now() }; return; }
        }
        const active = res.querySelector('.ac-item.active');
        if (active && !res.classList.contains('d-none')) { pendingQty = qty; active.click(); }
    });
    res.addEventListener('click', (ev) => {
        const b = ev.target.closest('.ac-item');
        if (!b) return;
        const [qty, text] = parseQty(q.value.trim());
        if (b.dataset.free) addFree(text);
        else addProduct(res._items[+b.dataset.i], pendingQty > 1 ? pendingQty : qty);
        pendingQty = 1;
        q.value = '';
        res.classList.add('d-none');
        if (!b.dataset.free) q.focus();
    });
    async function lookup(code, qty = 1) {
        try {
            const data = await api('/api/urun/bul?kod=' + encodeURIComponent(code));
            if (data.product) {
                addProduct(data.product, qty);
                q.value = '';
                res.classList.add('d-none');
                beep(true);
                return true;
            }
            if (/^\d{6,}$/.test(code)) {
                res.innerHTML = `<div class="ac-empty">${esc(code)} barkodlu ürün kayıtlı değil.</div>
                    <button type="button" class="ac-item ac-new active" data-free="1">+ Serbest kalem olarak ekle</button>`;
                res.classList.remove('d-none');
                q.select();
                beep(false);
                return true;
            }
        } catch (e) { /* sessiz */ }
        return false;
    }
    function acKeys(ev) {
        if (res.classList.contains('d-none')) return;
        const items = [...res.querySelectorAll('.ac-item')];
        if (ev.key === 'Escape') { res.classList.add('d-none'); return; }
        if (!items.length) return;
        ev.preventDefault();
        let i = items.findIndex((x) => x.classList.contains('active'));
        items[i]?.classList.remove('active');
        i = ev.key === 'ArrowDown' ? Math.min(items.length - 1, i + 1) : Math.max(0, i - 1);
        items[i].classList.add('active');
        items[i].scrollIntoView({ block: 'nearest' });
    }
    function beep(ok) {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const o = ctx.createOscillator();
            o.frequency.value = ok ? 1400 : 300;
            o.connect(ctx.destination);
            o.start();
            setTimeout(() => { o.stop(); ctx.close(); }, ok ? 70 : 250);
        } catch (e) { /* ses yok */ }
    }
    document.addEventListener('click', (ev) => {
        document.querySelectorAll('.ac-list').forEach((l) => {
            if (!l.parentElement.contains(ev.target)) l.classList.add('d-none');
        });
    });

    $('pos-favs')?.addEventListener('click', (ev) => {
        const b = ev.target.closest('.pos-fav');
        if (b) { addProduct(cfg.favorites[+b.dataset.i]); q.focus(); }
    });
    $('pos-free').addEventListener('click', () => addFree(q.value.trim()));
    $('pos-scan').addEventListener('click', () => {
        if (typeof window.openScanner !== 'function') return alert('Kamera kullanılamıyor.');
        window.openScanner(async (code) => { q.value = code; await lookup(code); });
    });

    // ---------- İndirim ----------
    $('pos-target')?.addEventListener('input', (ev) => { state.target = ev.target.value; updateTotals(); });
    $('pos-target')?.addEventListener('change', (ev) => {
        const t = num(ev.target.value);
        if (t >= gross()) state.target = '';
        updateTotals();
        ev.target.value = state.target ? fmt(num(state.target)) : '';
    });
    $('pos-target-clear')?.addEventListener('click', () => { state.target = ''; $('pos-target').value = ''; updateTotals(); });

    // ---------- Müşteri ----------
    const cq = $('pos-cust-q');
    const cres = $('pos-cust-results');
    function renderCustomer() {
        if (!cq) return;
        const c = state.customer;
        $('pos-cust-selected').classList.toggle('d-none', !c);
        $('pos-cust-search').classList.toggle('d-none', !!c);
        if (c) {
            $('pos-cust-avatar').textContent = (c.name || '?').charAt(0).toLocaleUpperCase('tr-TR');
            $('pos-cust-name').textContent = c.name;
            $('pos-cust-meta').textContent = 'Bakiye ' + money(c.balance || 0);
        } else cq.value = '';
    }
    const pickCustomer = (c) => {
        state.customer = { id: c.id, name: c.name, balance: c.balance };
        cres.classList.add('d-none');
        renderCustomer();
        save();
    };
    // Hızlı müşteri ekleme (listede yoksa)
    const custModalEl = $('customer-modal');
    const custModal = custModalEl ? new bootstrap.Modal(custModalEl) : null;
    function openNewCustomer(text) {
        if (!custModal) return;
        const t = (text || '').trim();
        const isPhone = /^[\d\s+()-]{7,}$/.test(t);
        $('qc-name').value = isPhone ? '' : t;
        $('qc-phone').value = isPhone ? t : '';
        $('qc-error').classList.add('d-none');
        cres.classList.add('d-none');
        custModal.show();
        setTimeout(() => ($('qc-name').value ? $('qc-phone') : $('qc-name')).focus(), 300);
    }
    $('customer-quick-form')?.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        try {
            const data = await api('/api/musteri/hizli', { method: 'POST', body: new FormData(ev.target) });
            custModal.hide();
            pickCustomer(data.customer);
        } catch (e) {
            $('qc-error').textContent = e.message;
            $('qc-error').classList.remove('d-none');
        }
    });

    if (cq) {
        const csearch = debounce(async () => {
            const text = cq.value.trim();
            try {
                const data = await api('/api/musteri/ara?q=' + encodeURIComponent(text));
                let html = data.items.map((c, i) => `<button type="button" class="ac-item${i === 0 ? ' active' : ''}" data-i="${i}">
                    <span>${esc(c.name)}<small>${esc(c.phone || '')}</small></span><span class="ac-side">${money(c.balance || 0)}</span></button>`).join('');
                if (!data.items.length) html = '<div class="ac-empty">Müşteri bulunamadı</div>';
                if (cfg.canQuickCustomer) {
                    html += `<button type="button" class="ac-item ac-new${data.items.length ? '' : ' active'}" data-new="1">+ ${text ? '"' + esc(text) + '" yeni müşteri olarak ekle' : 'Yeni müşteri ekle'}</button>`;
                }
                cres.innerHTML = html;
                cres._items = data.items;
                cres.classList.remove('d-none');
            } catch (e) { /* sessiz */ }
        }, 200);
        cq.addEventListener('input', csearch);
        cq.addEventListener('focus', csearch);
        cq.addEventListener('keydown', (ev) => {
            if (ev.key !== 'Enter') return;
            ev.preventDefault();
            cres.querySelector('.ac-item.active')?.click();
        });
        cres.addEventListener('click', (ev) => {
            const b = ev.target.closest('.ac-item');
            if (!b) return;
            if (b.dataset.new) return openNewCustomer(cq.value);
            pickCustomer(cres._items[+b.dataset.i]);
        });
        $('pos-cust-clear').addEventListener('click', () => { state.customer = null; renderCustomer(); save(); });
    }

    // ---------- Ödeme ----------
    const cashModal = new bootstrap.Modal($('pay-cash-modal'));
    const splitModal = new bootstrap.Modal($('pay-split-modal'));
    const doneModal = new bootstrap.Modal($('pay-done-modal'));
    let busy = false;

    function validCart() {
        if (!state.lines.length) { q.focus(); return false; }
        const bad = state.lines.find((l) => !String(l.name || '').trim() || num(l.unit_price) <= 0);
        if (bad) {
            alert(!String(bad.name || '').trim() ? 'Serbest kalemin adını yazın.' : '"' + bad.name + '" için fiyat girin.');
            return false;
        }
        return true;
    }

    function pay(kind) {
        if (busy || state.pending || !validCart()) return;
        const t = total();
        if (kind === 'cash') {
            $('pc-total').textContent = money(t);
            $('pc-received').value = '';
            const notes = [t, ...[50, 100, 200, 500, 1000].filter((n) => n > t)].slice(0, 5);
            const rounded = Math.ceil(t / 10) * 10;
            if (rounded > t && !notes.includes(rounded)) notes.splice(1, 0, rounded);
            $('pc-quick').innerHTML = notes.slice(0, 5).map((n) => `<button type="button" class="btn btn-sm btn-light" data-v="${n}">${n === t ? 'Tam' : fmtQty(n)}</button>`).join('');
            $('pc-change').textContent = money(0);
            cashModal.show();
            setTimeout(() => $('pc-received').focus(), 250);
        } else if (kind === 'card' || kind === 'transfer') {
            submit({ [kind]: t });
        } else if (kind === 'credit') {
            if (!state.customer) { alert('Veresiye için önce müşteri seçin.'); cq?.focus(); return; }
            submit({});
        } else if (kind === 'split') {
            $('ps-total').textContent = money(t);
            document.querySelectorAll('.ps-amt').forEach((el) => (el.value = ''));
            splitInfo();
            splitModal.show();
            setTimeout(() => $('ps-cash').focus(), 250);
        }
    }
    document.querySelectorAll('[data-pay]').forEach((b) => b.addEventListener('click', () => pay(b.dataset.pay)));

    $('pc-received').addEventListener('input', () => {
        const r = num($('pc-received').value);
        $('pc-change').textContent = money(Math.max(0, r - total()));
    });
    $('pc-quick').addEventListener('click', (ev) => {
        const b = ev.target.closest('[data-v]');
        if (!b) return;
        $('pc-received').value = fmt(+b.dataset.v);
        $('pc-received').dispatchEvent(new Event('input'));
    });
    $('pay-cash-form').addEventListener('submit', (ev) => {
        ev.preventDefault();
        const t = total();
        const r = num($('pc-received').value) || t;
        if (r < t - 0.004) {
            if (!state.customer) return alert('Alınan para toplamdan az. Kalanı veresiye yazmak için müşteri seçin veya parçalı ödeme kullanın.');
            if (!confirm('Kalan ' + money(t - r) + ' ' + state.customer.name + ' hesabına veresiye yazılsın mı?')) return;
        }
        cashModal.hide();
        submit({ cash: r });
    });

    const splitVals = () => Object.fromEntries([...document.querySelectorAll('.ps-amt')].map((el) => [el.dataset.k, num(el.value)]));
    function splitInfo() {
        const v = splitVals();
        const rest = round2(total() - v.cash - v.card - v.transfer);
        $('ps-info').innerHTML = rest > 0.004
            ? (state.customer ? `Kalan <strong>${money(rest)}</strong> ${esc(state.customer.name)} hesabına veresiye yazılır.` : `<span class="text-danger">Kalan ${money(rest)}. Veresiye için müşteri seçin.</span>`)
            : (rest < -0.004 ? `Para üstü <strong>${money(-rest)}</strong>` : 'Tutar tamam.');
    }
    document.querySelectorAll('.ps-amt').forEach((el) => el.addEventListener('input', splitInfo));
    document.querySelectorAll('.ps-rest').forEach((b) => b.addEventListener('click', () => {
        const v = splitVals();
        v[b.dataset.k] = 0;
        const rest = round2(total() - v.cash - v.card - v.transfer);
        $('ps-' + b.dataset.k).value = rest > 0 ? fmt(rest) : '';
        splitInfo();
    }));
    $('pay-split-form').addEventListener('submit', (ev) => {
        ev.preventDefault();
        const v = splitVals();
        const rest = round2(total() - v.cash - v.card - v.transfer);
        if (rest > 0.004 && !state.customer) return alert('Kalan ' + money(rest) + ' için müşteri seçin.');
        splitModal.hide();
        submit(v);
    });

    // Sepetin anahtarı: sunucu aynı anahtarla gelen ikinci gönderimi yeni satış saymaz
    const newKey = () => Date.now().toString(36) + '-' + Array.from(crypto.getRandomValues(new Uint32Array(3)), (n) => n.toString(36)).join('');

    async function submit(payment) {
        if (busy) return;
        busy = true;
        document.body.classList.add('is-busy');
        state.key = state.key || newKey();
        save();
        const fd = new FormData();
        fd.append('client_key', state.key);
        state.lines.slice().reverse().forEach((l, i) => {
            ['product_id', 'name', 'quantity', 'unit', 'unit_price', 'vat_rate', 'discount_rate', 'list_price'].forEach((k) => fd.append(`items[${i}][${k}]`, wire(l[k])));
        });
        if (state.customer) fd.append('customer_id', state.customer.id);
        if (cfg.canDiscount && state.target && num(state.target) < gross()) fd.append('target', wire(num(state.target)));
        ['cash', 'card', 'transfer'].forEach((k) => fd.append(k, wire(payment[k] || 0)));
        const ctl = new AbortController();
        const timer = setTimeout(() => ctl.abort(), 25000);
        try {
            const r = await api('/satis', { method: 'POST', body: fd, signal: ctl.signal });
            hidePending();
            if (r.duplicate && !r.same) {
                // İlk gönderim kaydedilmiş, sonra sepet ya da ödeme değiştirilmiş
                state.pending = null;
                state.key = null;
                save();
                alert(`Bu sepet daha önce ${r.sale_no} numarasıyla kaydedilmiş (${money(r.total)}). Sonradan yaptığınız değişiklik kaydedilmedi.\n\nYanlışsa Satışlar sayfasından o fişi iptal edin. Doğruysa sepeti boşaltın.`);
                return;
            }
            showDone(r);
            state = { lines: [], customer: null, target: '' };
            render();
            renderCustomer();
        } catch (e) {
            if (e.network || [401, 419].includes(e.status)) {
                state.pending = { payment, total: total() };
                save();
                showPending(!e.network);
                return;
            }
            state.pending = null;
            save();
            hidePending();
            if (e.data?.prices) applyPrices(e.data.prices);
            else alert(e.message);
        } finally {
            clearTimeout(timer);
            busy = false;
            document.body.classList.remove('is-busy');
        }
    }

    // Sepet beklerken fiyatı değişen ürünler güncellenir; elle verilmiş fiyat aynı kalır
    function applyPrices(prices) {
        const changed = [];
        state.lines.forEach((l) => {
            const p = prices[l.product_id];
            if (!p || Math.abs(num(l.unit_price) - p.old) > 0.004) return;
            l.unit_price = p.price;
            l.list_price = p.price;
            changed.push(`${p.name}: ${money(p.old)} → ${money(p.price)}`);
        });
        render();
        alert('Sepet beklerken fiyatı değişen ürün var, yeni fiyat sepete yazıldı:\n\n' + changed.join('\n') + '\n\nToplam şimdi ' + money(total()) + '. Kontrol edip ödemeyi yeniden alın.');
    }

    // ---------- Bağlantı koptuğunda bekleyen son satış ----------
    function hidePending() { $('pos-pending')?.remove(); }
    function showPending(needLogin = false) {
        hidePending();
        const names = { cash: 'Nakit', card: 'Kart', transfer: 'Havale' };
        const p = state.pending;
        const kinds = Object.keys(names).filter((k) => num(p.payment[k]) > 0).map((k) => names[k]).join(' + ') || 'Veresiye';
        const el = document.createElement('div');
        el.id = 'pos-pending';
        el.className = 'pos-pending';
        el.setAttribute('role', 'alertdialog');
        el.setAttribute('aria-label', 'Bekleyen satış');
        el.innerHTML = `<div class="pos-pending-box">
            <strong>${needLogin ? 'Oturum süresi doldu' : 'İnternet bağlantısı koptu'}</strong>
            <div class="amt">${money(p.total)}</div>
            <div class="small text-secondary mb-2">${kinds}${state.customer ? ' · ' + esc(state.customer.name) : ''}</div>
            <p>${needLogin ? 'Son satış bu cihazda saklandı. Sayfayı yenileyip giriş yapın, sonra Hızlı Satış sayfasını açın; satış kaydedilir.'
                : cfg.safeRetry ? 'Son satış bu cihazda saklandı. Bağlantı gelince kendiliğinden kaydedilir; iki kez kaydedilmez.'
                    : 'Son satış bu cihazda saklandı. Bağlantı gelince önce Satışlar sayfasında kayıtlı mı bakın, değilse yeniden gönderin.'}</p>
            <button type="button" class="btn btn-dark w-100 mb-2" data-p="retry">${needLogin ? 'Sayfayı yenile' : 'Şimdi dene'}</button>
            <button type="button" class="btn btn-light w-100" data-p="back">Sepete dön</button></div>`;
        document.body.appendChild(el);
        el.querySelector('[data-p=retry]').addEventListener('click', () => (needLogin ? location.reload() : sendPending()));
        el.querySelector('[data-p=back]').addEventListener('click', () => { state.pending = null; save(); hidePending(); });
        el.querySelector('[data-p=retry]').focus();
    }
    const sendPending = () => { if (state.pending && state.lines.length) submit(state.pending.payment); };
    const autoSend = async () => {
        if (state.pending && cfg.safeRetry && !busy && await window.Net.check()) sendPending();
    };
    window.addEventListener('net:online', autoSend);
    setInterval(() => { if (!document.hidden && !$('pos-pending')?.querySelector('[data-p=retry]')?.textContent.includes('yenile')) autoSend(); }, 10000);
    function showDone(r) {
        $('pd-no').textContent = r.sale_no;
        $('pd-total').textContent = money(r.total);
        $('pd-change-row').classList.toggle('d-none', !(r.change > 0));
        $('pd-change').textContent = money(r.change);
        $('pd-credit').classList.toggle('d-none', !(r.credit > 0));
        $('pd-credit').textContent = r.credit > 0 ? money(r.credit) + ' veresiyeye yazıldı.' : '';
        $('pd-print').href = r.receipt_url + '?yazdir=1';
        doneModal.show();
        if (r.auto_print) printReceipt(r.receipt_url + '?yazdir=1');
    }
    // Fişi sayfadan ayrılmadan gizli çerçevede yazdır
    function printReceipt(url) {
        let f = $('receipt-frame');
        if (!f) {
            f = document.createElement('iframe');
            f.id = 'receipt-frame';
            f.title = 'Fiş';
            f.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;';
            document.body.appendChild(f);
        }
        f.src = url;
    }
    $('pd-print').addEventListener('click', (ev) => { ev.preventDefault(); printReceipt($('pd-print').href); });
    $('pay-done-modal').addEventListener('hidden.bs.modal', () => q.focus());
    $('pay-done-modal').addEventListener('keydown', (ev) => { if (ev.key === 'Enter') { ev.preventDefault(); doneModal.hide(); } });

    // ---------- Kısayollar ----------
    document.addEventListener('keydown', (ev) => {
        if (document.querySelector('.modal.show')) return;
        if (ev.key === 'F2') { ev.preventDefault(); q.focus(); q.select(); }
        if (ev.key === 'F8') { ev.preventDefault(); pay('cash'); }
        if (ev.key === 'F9') { ev.preventDefault(); pay('card'); }
    });

    // Mobilde ödeme düğmeleri görünürken alt çubuk gizlenir
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([e]) => document.body.classList.toggle('pos-pay-visible', e.isIntersecting))
            .observe(document.querySelector('.pos-pay'));
    }

    render();
    renderCustomer();
    if (state.pending && state.lines.length) { showPending(); autoSend(); }
});
