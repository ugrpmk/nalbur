<?php
use App\Core\View;

$manage = can('orders.manage');
$canSearch = can('products.view');
?>
<section class="card mb-3">
    <div class="card-body">
        <form method="post" action="/eksikler" id="sh-form" autocomplete="off">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" id="sh-pid">
            <div class="d-flex gap-2 autocomplete">
                <div class="search-box flex-grow-1">
                    <?= icon('cart-x') ?>
                    <input class="form-control" name="name" id="sh-q" placeholder="<?= $canSearch ? 'Eksik ürün: barkod okutun veya adını yazın' : 'Eksik ürünün adı' ?>" maxlength="200" required enterkeyhint="done">
                </div>
                <?php if ($canSearch): ?><button type="button" class="btn btn-light" id="sh-scan" title="Kamera ile barkod oku"><?= icon('upc-scan') ?></button><?php endif ?>
                <div class="ac-list d-none" id="sh-results" role="listbox"></div>
            </div>
            <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
                <input class="form-control" name="quantity" id="sh-qty" inputmode="decimal" placeholder="Miktar" style="max-width: 110px" aria-label="Miktar">
                <input class="form-control flex-grow-1" name="note" id="sh-note" placeholder="Not (renk, ölçü, müşteri adı…)" maxlength="300" style="min-width: 160px" aria-label="Not">
                <div class="form-check mb-0">
                    <input class="form-check-input" type="checkbox" name="urgent" value="1" id="sh-urgent">
                    <label class="form-check-label" for="sh-urgent">Acil</label>
                </div>
                <button class="btn btn-dark"><?= icon('plus-lg') ?> Listeye ekle</button>
            </div>
            <div class="small text-secondary mt-1" id="sh-picked"></div>
        </form>
    </div>
</section>

<?php if ($manage): ?>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php if ($lowStock): ?>
            <form method="post" action="/eksikler/stok">
                <?= csrf_field() ?>
                <button class="btn btn-light"><?= icon('box-seam') ?> Stoğu azalanları ekle (<?= $lowStock ?>)</button>
            </form>
        <?php endif ?>
        <a href="/siparisler" class="btn btn-light ms-auto"><?= icon('truck') ?> Siparişler<?= $openOrders ? ' (' . $openOrders . ' açık)' : '' ?></a>
    </div>
<?php endif ?>

<?php if (!$groups): ?>
    <div class="card"><div class="empty-state">
        <?= icon('check2-circle', 'empty-icon') ?>
        <h2>Eksik yok</h2>
        <p>Biten veya azalan ürünleri buraya yazın; toptancıya göre gruplanır ve tek tuşla sipariş listesi olur.</p>
    </div></div>
<?php endif ?>

<?php foreach ($groups as $sid => $rows): ?>
    <form method="post" action="/siparisler" class="card mb-3 sh-group">
        <?= csrf_field() ?>
        <div class="card-header d-flex align-items-center gap-2">
            <?php if ($manage): ?>
                <input class="form-check-input mt-0 sh-all" type="checkbox" aria-label="Tümünü seç" checked>
            <?php endif ?>
            <span><?= $sid ? e($rows[0]['supplier_name']) : 'Toptancısı belli değil' ?></span>
            <span class="text-secondary fw-normal small ms-auto"><?= count($rows) ?> kalem</span>
        </div>
        <div class="list-group list-group-flush">
            <?php foreach ($rows as $r): ?>
                <div class="list-group-item sh-row" data-id="<?= (int) $r['id'] ?>">
                    <div class="d-flex align-items-start gap-2">
                        <?php if ($manage): ?>
                            <input class="form-check-input mt-1 sh-check" type="checkbox" name="ids[]" value="<?= (int) $r['id'] ?>" checked aria-label="Siparişe ekle">
                        <?php endif ?>
                        <div class="flex-grow-1 min-w-0">
                            <div>
                                <?php if ($r['is_urgent']): ?><span class="badge text-bg-danger">Acil</span><?php endif ?>
                                <?php if ($r['product_id'] && can('products.view')): ?><a href="/urunler/<?= (int) $r['product_id'] ?>" class="text-reset fw-semibold"><?= e($r['name']) ?></a><?php else: ?><span class="fw-semibold"><?= e($r['name']) ?></span><?php endif ?>
                            </div>
                            <small class="text-secondary d-block">
                                <?= $r['note'] ? e($r['note']) . ' · ' : '' ?>
                                <?= $r['track_stock'] ? 'Stok ' . e(qty_format($r['stock_qty'])) . ($r['min_stock'] !== null ? ' / en az ' . e(qty_format($r['min_stock'])) : '') . ' · ' : '' ?>
                                <?= e((string) $r['user_name']) ?>, <?= e(date_tr($r['created_at'], true)) ?><?= $r['source'] === 'stock' ? ' · stoktan' : '' ?>
                            </small>
                        </div>
                        <div class="d-flex align-items-center gap-1 flex-shrink-0">
                            <input class="form-control form-control-sm text-end sh-qty" <?= $manage || (int) $r['created_by'] === \App\Core\Auth::id() ? '' : 'disabled' ?> value="<?= $r['quantity'] !== null ? e(qty_format($r['quantity'])) : '' ?>" placeholder="?" inputmode="decimal" style="width: 64px" aria-label="Miktar">
                            <span class="small text-secondary" style="min-width: 22px"><?= e($r['unit'] ?? '') ?></span>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-2 align-items-center mt-2 sh-actions">
                        <?php if ($manage): ?>
                            <select class="form-select form-select-sm w-auto sh-supplier" aria-label="Toptancı">
                                <option value="">Toptancı seçin</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>" <?= (int) $r['supplier_id'] === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        <?php endif ?>
                        <?php if ($manage || (int) $r['created_by'] === \App\Core\Auth::id()): ?>
                            <button type="button" class="btn btn-sm btn-light ms-auto sh-done" title="Sipariş vermeden giderildi (depoda bulundu, peşin alındı)"><?= icon('check-lg') ?> Giderildi</button>
                            <button type="button" class="btn btn-sm btn-link text-danger sh-del" aria-label="Sil"><?= icon('trash') ?></button>
                        <?php endif ?>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
        <?php if ($manage): ?>
            <div class="card-footer d-flex flex-wrap gap-2 align-items-center">
                <?php if ($sid): ?>
                    <input type="hidden" name="supplier_id" value="<?= (int) $sid ?>">
                <?php else: ?>
                    <select name="supplier_id" class="form-select form-select-sm w-auto" required aria-label="Siparişin toptancısı">
                        <option value="">Siparişin toptancısı</option>
                        <?php foreach ($suppliers as $s): ?><option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach ?>
                    </select>
                <?php endif ?>
                <button class="btn btn-dark btn-sm ms-auto"><?= icon('truck') ?> Seçilenlerle sipariş oluştur</button>
            </div>
        <?php endif ?>
    </form>
<?php endforeach ?>

<?php if ($canSearch): ?><?= View::partial('barcode/_scanner') ?><?php endif ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const q = $('sh-q'), res = $('sh-results'), pid = $('sh-pid'), picked = $('sh-picked');
    const canSearch = <?= $canSearch ? 'true' : 'false' ?>;
    const pick = (p) => {
        pid.value = p.id;
        q.value = p.name;
        picked.textContent = 'Kayıtlı ürün seçildi' + (p.barcode ? ' · ' + p.barcode : '');
        res.classList.add('d-none');
        $('sh-qty').focus();
    };
    let timer, items = [];
    q.addEventListener('input', () => {
        pid.value = ''; picked.textContent = '';
        if (!canSearch) return;
        clearTimeout(timer);
        const text = q.value.trim();
        if (text.length < 2) { res.classList.add('d-none'); return; }
        timer = setTimeout(async () => {
            try {
                items = (await api('/api/urun/ara?q=' + encodeURIComponent(text))).items;
                res.innerHTML = items.map((p, i) => `<button type="button" class="ac-item" data-i="${i}"><span>${esc(p.name)}<small>${esc(p.barcode || p.stock_code || '')}</small></span></button>`).join('')
                    + `<div class="ac-empty">Listede yoksa yazdığınız ad olduğu gibi eklenir.</div>`;
                res.classList.remove('d-none');
            } catch (e) { /* sessiz */ }
        }, 200);
    });
    res.addEventListener('click', (ev) => { const b = ev.target.closest('.ac-item'); if (b) pick(items[+b.dataset.i]); });
    const lookup = async (code) => {
        try {
            const d = await api('/api/urun/bul?kod=' + encodeURIComponent(code));
            if (d.product) { pick(d.product); return true; }
        } catch (e) { /* sessiz */ }
        return false;
    };
    q.addEventListener('keydown', async (ev) => {
        if (ev.key !== 'Enter' || !canSearch) return;
        const text = q.value.trim();
        if (!pid.value && /^\d{6,}$/.test(text)) {
            ev.preventDefault();
            const found = await window.scanOnce(text, () => lookup(text));
            if (found === false) picked.textContent = text + ' barkodlu ürün kayıtlı değil; adını yazın.';
        }
    });
    $('sh-scan')?.addEventListener('click', () => {
        if (typeof window.openScanner !== 'function') return alert('Kamera kullanılamıyor.');
        window.openScanner(async (code) => { q.value = code; if (!(await lookup(code))) picked.textContent = code + ' barkodlu ürün kayıtlı değil; adını yazın.'; });
    });
    document.addEventListener('click', (ev) => { if (!res.parentElement.contains(ev.target)) res.classList.add('d-none'); });

    // Satır işlemleri
    const post = (id, path, data = {}) => {
        const fd = new FormData();
        Object.entries(data).forEach(([k, v]) => fd.append(k, v));
        return api('/eksikler/' + id + path, { method: 'POST', body: fd });
    };
    document.querySelectorAll('.sh-row').forEach((row) => {
        const id = row.dataset.id;
        row.querySelector('.sh-qty').addEventListener('change', (ev) => post(id, '', { quantity: ev.target.value }).catch((e) => alert(e.message)));
        row.querySelector('.sh-supplier')?.addEventListener('change', async (ev) => {
            await post(id, '', { supplier_id: ev.target.value }).catch((e) => alert(e.message));
            location.reload();
        });
        row.querySelector('.sh-done')?.addEventListener('click', async () => {
            await post(id, '/tamam').catch((e) => alert(e.message));
            row.remove();
        });
        row.querySelector('.sh-del')?.addEventListener('click', async () => {
            if (!confirm('Listeden silinsin mi?')) return;
            await post(id, '/sil').catch((e) => alert(e.message));
            row.remove();
        });
    });
    document.querySelectorAll('.sh-group').forEach((g) => {
        g.querySelector('.sh-all')?.addEventListener('change', (ev) => g.querySelectorAll('.sh-check').forEach((c) => (c.checked = ev.target.checked)));
        g.addEventListener('submit', (ev) => {
            if (!g.querySelector('.sh-check:checked')) { ev.preventDefault(); alert('Siparişe eklenecek eksikleri seçin.'); }
        });
    });
});
</script>
