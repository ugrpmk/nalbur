<?php
use App\Core\View;
?>
<form method="post" action="/etiketler/yazdir" target="_blank" id="label-form" autocomplete="off">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <section class="card mb-3">
                <div class="card-body">
                    <div class="d-flex gap-2 autocomplete">
                        <div class="search-box flex-grow-1">
                            <?= icon('search') ?>
                            <input type="search" class="form-control" id="lb-q" placeholder="Ürün adı veya barkod okutun" enterkeyhint="search" aria-label="Ürün ara veya barkod okut" autofocus>
                        </div>
                        <button type="button" class="btn btn-light" id="lb-scan" title="Kamera ile barkod oku" aria-label="Kamera ile barkod oku"><?= icon('camera') ?></button>
                        <div class="ac-list d-none" id="lb-results" role="listbox"></div>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-3 small">
                        <label for="lb-since" class="text-secondary">Fiyatı şu tarihten beri değişenleri ekle:</label>
                        <input type="date" class="form-control form-control-sm" id="lb-since" style="width: auto" max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d', strtotime('-7 days')) ?>">
                        <button type="button" class="btn btn-sm btn-light" id="lb-since-add">Ekle</button>
                    </div>
                </div>
            </section>

            <section class="card mb-3">
                <div class="card-header d-flex align-items-center">
                    <span>Etiket listesi <span class="text-secondary fw-normal" id="lb-count"></span></span>
                    <button type="button" class="btn btn-sm btn-link text-danger ms-auto p-0" id="lb-clear">Listeyi temizle</button>
                </div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Ürün</th><th class="text-end">Fiyat</th><th class="text-end" style="width: 110px">Adet</th><th style="width: 40px"></th></tr></thead>
                        <tbody id="lb-lines"></tbody>
                    </table>
                </div>
                <div class="text-secondary small p-3" id="lb-empty">Ürün arayın, barkod okutun ya da fiyatı değişen ürünleri ekleyin.</div>
            </section>
        </div>

        <div class="col-lg-5">
            <section class="card mb-3">
                <div class="card-header">Etiket</div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2 mb-3" role="radiogroup" aria-label="Etiket türü">
                        <?php foreach ($templates as $k => $l): ?>
                            <input type="radio" class="btn-check lb-opt" name="template" id="tpl-<?= $k ?>" value="<?= $k ?>" <?= $k === 'shelf' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-dark" for="tpl-<?= $k ?>"><?= e($l) ?></label>
                        <?php endforeach ?>
                    </div>
                    <label class="form-label" for="lb-paper">Kâğıt</label>
                    <select class="form-select lb-opt mb-3" name="paper" id="lb-paper">
                        <optgroup label="A4 hazır etiket kâğıdı">
                            <?php foreach ($papers as $k => $p): if (str_starts_with($k, 'a4')): ?><option value="<?= $k ?>"><?= e($p['label']) ?></option><?php endif; endforeach ?>
                        </optgroup>
                        <optgroup label="Etiket yazıcısı (rulo)">
                            <?php foreach ($papers as $k => $p): if (str_starts_with($k, 'roll')): ?><option value="<?= $k ?>"><?= e($p['label']) ?></option><?php endif; endforeach ?>
                        </optgroup>
                    </select>
                    <div id="lb-skip-wrap" class="mb-3">
                        <label class="form-label" for="lb-skip">Yarım kullanılmış kâğıt: baştan atlanacak etiket</label>
                        <input type="number" class="form-control lb-opt" name="skip" id="lb-skip" min="0" max="64" value="0" style="max-width: 120px">
                    </div>
                    <div class="lb-checks">
                        <div class="form-check"><input class="form-check-input lb-opt" type="checkbox" name="show_barcode" value="1" id="o-bc" checked><label class="form-check-label" for="o-bc">Raf etiketinde barkod <small class="text-secondary">(50 mm’den dar etiketlerde okunmayacağı için basılmaz)</small></label></div>
                        <div class="form-check"><input class="form-check-input lb-opt" type="checkbox" name="show_code" value="1" id="o-code" checked><label class="form-check-label" for="o-code">Stok kodu</label></div>
                        <div class="form-check"><input class="form-check-input lb-opt" type="checkbox" name="show_date" value="1" id="o-date" checked><label class="form-check-label" for="o-date">Etiket tarihi</label></div>
                        <div class="form-check"><input class="form-check-input lb-opt" type="checkbox" name="show_price" value="1" id="o-price" checked><label class="form-check-label" for="o-price">Barkod etiketinde fiyat</label></div>
                    </div>
                    <details class="mt-3 small">
                        <summary>Yazıcı kaydırma ayarı</summary>
                        <p class="text-secondary mt-2 mb-2">Baskı etiketlere tam oturmuyorsa milimetre olarak kaydırın (sağa/aşağı +, sola/yukarı −).</p>
                        <div class="row g-2">
                            <div class="col-6"><label class="form-label" for="o-x">Yatay (mm)</label><input class="form-control form-control-sm lb-opt" name="offset_x" id="o-x" inputmode="decimal" value="0"></div>
                            <div class="col-6"><label class="form-label" for="o-y">Dikey (mm)</label><input class="form-control form-control-sm lb-opt" name="offset_y" id="o-y" inputmode="decimal" value="0"></div>
                        </div>
                    </details>
                </div>
            </section>
            <div id="lb-hidden"></div>
            <button class="btn btn-dark btn-lg w-100" id="lb-print"><?= icon('printer') ?> Önizle ve yazdır</button>
            <p class="small text-secondary mt-2">Yazdırırken ölçek <strong>%100 (gerçek boyut)</strong> olmalı. Önce düz kâğıda deneme baskısı alıp etiket kâğıdının üstüne tutarak kontrol edin.</p>
        </div>
    </div>
</form>

<?= View::partial('barcode/_scanner') ?>

<script>
(() => {
    const $ = (id) => document.getElementById(id);
    const KEY = 'labels.v1';
    const initial = <?= json_encode($initial, JSON_UNESCAPED_UNICODE) ?>;
    let state = { items: [], opts: {} };
    try { state = Object.assign(state, JSON.parse(localStorage.getItem(KEY) || '{}')); } catch (e) {}
    const save = () => localStorage.setItem(KEY, JSON.stringify(state));
    const money = (n) => Number(n).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TL';
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    const add = (p, n = 1) => {
        const ex = state.items.find((i) => i.id === p.id);
        if (ex) ex.qty += n;
        else state.items.push({ id: p.id, name: p.name, price: p.sale_price, code: p.barcode || p.stock_code, qty: n });
    };
    const render = () => {
        const tb = $('lb-lines');
        tb.innerHTML = state.items.map((i, k) => `<tr>
            <td>${esc(i.name)}<small class="d-block text-secondary">${esc(i.code || '')}</small></td>
            <td class="text-end text-nowrap">${money(i.price)}</td>
            <td><input class="form-control form-control-sm text-end" type="number" min="1" max="500" value="${i.qty}" data-k="${k}" aria-label="${esc(i.name)} etiket adedi"></td>
            <td><button type="button" class="btn btn-link btn-sm text-danger p-0" data-del="${k}" aria-label="${esc(i.name)} listeden çıkar"><?= str_replace(["\n", "'"], ['', "\\'"], icon('x-lg')) ?></button></td>
        </tr>`).join('');
        const total = state.items.reduce((s, i) => s + i.qty, 0);
        $('lb-empty').classList.toggle('d-none', state.items.length > 0);
        $('lb-count').textContent = state.items.length ? `· ${state.items.length} ürün, ${total} etiket` : '';
        $('lb-print').disabled = !state.items.length;
        save();
    };
    $('lb-lines').addEventListener('input', (e) => {
        const k = e.target.dataset.k;
        if (k !== undefined) { state.items[k].qty = Math.max(1, Math.min(500, parseInt(e.target.value, 10) || 1)); save();
            const total = state.items.reduce((s, i) => s + i.qty, 0); $('lb-count').textContent = `· ${state.items.length} ürün, ${total} etiket`; }
    });
    $('lb-lines').addEventListener('click', (e) => {
        const b = e.target.closest('[data-del]');
        if (b) { state.items.splice(+b.dataset.del, 1); render(); }
    });
    $('lb-clear').addEventListener('click', () => { if (state.items.length && confirm('Etiket listesi temizlensin mi?')) { state.items = []; render(); } });

    // Ürün arama / barkod
    const q = $('lb-q'), res = $('lb-results');
    let timer;
    const hide = () => res.classList.add('d-none');
    const pick = (p) => { add(p); render(); q.value = ''; hide(); q.focus(); };
    const lookup = async (code) => {
        const d = await api('/api/urun/bul?kod=' + encodeURIComponent(code));
        if (d.product) { pick(d.product); return true; }
        return false;
    };
    q.addEventListener('input', () => {
        clearTimeout(timer);
        const t = q.value.trim();
        if (t.length < 2) return hide();
        timer = setTimeout(async () => {
            const d = await api('/api/urun/ara?q=' + encodeURIComponent(t));
            res._items = d.items;
            res.innerHTML = d.items.length
                ? d.items.map((p, i) => `<button type="button" class="ac-item${i === 0 ? ' active' : ''}" data-i="${i}"><span><strong>${esc(p.name)}</strong><small>${esc(p.barcode || p.stock_code)}</small></span><span>${money(p.sale_price)}</span></button>`).join('')
                : '<div class="ac-empty">Ürün bulunamadı</div>';
            res.classList.remove('d-none');
        }, 200);
    });
    q.addEventListener('keydown', async (e) => {
        if (e.key !== 'Enter') return;
        e.preventDefault();
        const t = q.value.trim();
        if (!t) return;
        // Barkod okuyucu: tam eşleşme önce
        if (/^\S{4,}$/.test(t)) {
            const found = await window.scanOnce(t, () => lookup(t));
            if (found !== false) return; // bulundu ya da okuyucu tekrarı
        }
        res.querySelector('.ac-item.active')?.click();
    });
    res.addEventListener('click', (e) => { const b = e.target.closest('.ac-item'); if (b) pick(res._items[+b.dataset.i]); });
    document.addEventListener('click', (e) => { if (!e.target.closest('.autocomplete')) hide(); });
    $('lb-scan').addEventListener('click', () => {
        if (typeof window.openScanner !== 'function') return alert('Kamera kullanılamıyor.');
        window.openScanner(async (code) => { if (!(await lookup(code))) alert(code + ' barkodlu ürün bulunamadı.'); });
    });
    $('lb-since-add').addEventListener('click', async () => {
        const d = await api('/api/etiket/degisenler?tarih=' + encodeURIComponent($('lb-since').value));
        if (!d.items.length) return alert('Bu tarihten beri fiyatı değişen ürün yok.');
        d.items.forEach((p) => { if (!state.items.find((i) => i.id === p.id)) add(p); });
        render();
    });

    // Seçenekler
    const opts = [...document.querySelectorAll('.lb-opt')];
    const applyOpts = () => {
        opts.forEach((o) => {
            const v = state.opts[o.name];
            if (v === undefined) return;
            if (o.type === 'radio') o.checked = o.value === v;
            else if (o.type === 'checkbox') o.checked = !!v;
            else o.value = v;
        });
    };
    const readOpts = () => {
        opts.forEach((o) => {
            if (o.type === 'radio') { if (o.checked) state.opts[o.name] = o.value; }
            else if (o.type === 'checkbox') state.opts[o.name] = o.checked;
            else state.opts[o.name] = o.value;
        });
        $('lb-skip-wrap').classList.toggle('d-none', $('lb-paper').value.startsWith('roll'));
        save();
    };
    applyOpts();
    opts.forEach((o) => o.addEventListener('change', readOpts));
    readOpts();

    $('label-form').addEventListener('submit', (e) => {
        if (!state.items.length) { e.preventDefault(); return; }
        $('lb-hidden').innerHTML = state.items.map((i, k) => `<input type="hidden" name="items[${k}][id]" value="${i.id}"><input type="hidden" name="items[${k}][qty]" value="${i.qty}">`).join('');
    });

    initial.forEach((p) => { if (!state.items.find((i) => i.id === p.id)) add(p); });
    if (initial.length) history.replaceState(null, '', location.pathname);
    render();
})();
</script>
