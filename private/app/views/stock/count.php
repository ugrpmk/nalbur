<?php
use App\Core\View;
?>
<section class="card mb-3">
    <div class="card-body">
        <div class="d-flex gap-2 autocomplete">
            <div class="search-box flex-grow-1">
                <?= icon('upc-scan') ?>
                <input class="form-control" id="ct-q" placeholder="Barkod okutun veya ürün adını yazın" autocomplete="off" enterkeyhint="search" autofocus>
            </div>
            <button type="button" class="btn btn-light" id="ct-scan" title="Kamera ile barkod oku"><?= icon('camera') ?></button>
            <div class="ac-list d-none" id="ct-results" role="listbox"></div>
        </div>
        <div class="small text-secondary mt-1" id="ct-msg"></div>

        <form id="ct-form" class="d-none mt-3 pt-3 border-top" autocomplete="off">
            <div class="fw-semibold" id="ct-name"></div>
            <div class="small text-secondary mb-2" id="ct-info"></div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <label class="visually-hidden" for="ct-qty">Sayılan miktar</label>
                <input class="form-control form-control-lg text-end" id="ct-qty" inputmode="decimal" placeholder="Sayılan" style="max-width: 150px" required>
                <span class="text-secondary" id="ct-unit"></span>
                <input class="form-control flex-grow-1" id="ct-note" placeholder="Not (isteğe bağlı)" maxlength="200" style="min-width: 160px" aria-label="Not">
                <button class="btn btn-dark btn-lg"><?= icon('check-lg') ?> Kaydet</button>
            </div>
        </form>
    </div>
</section>

<div class="card">
    <div class="card-header d-flex align-items-center">Bugünkü sayımlar <span class="ms-auto small text-secondary fw-normal" id="ct-count"><?= count($recent) ?></span></div>
    <div class="list-group list-group-flush" id="ct-list">
        <?php foreach ($recent as $m): $d = (float) $m['quantity']; ?>
            <div class="list-group-item d-flex align-items-center gap-2">
                <a href="/urunler/<?= (int) $m['product_id'] ?>#stok" class="text-reset flex-grow-1 min-w-0 text-truncate"><?= e($m['product_name']) ?></a>
                <span class="small <?= $d > 0 ? 'text-success' : ($d < 0 ? 'text-danger' : 'text-secondary') ?>"><?= $d > 0 ? '+' : '' ?><?= e(qty_format($d)) ?></span>
                <span class="small text-secondary"><?= e(date('H:i', strtotime($m['created_at']))) ?></span>
            </div>
        <?php endforeach ?>
        <?php if (!$recent): ?><div class="list-group-item text-secondary small" id="ct-empty">Bugün sayım yapılmadı. Ürünü okutun, saydığınız miktarı yazıp Enter'a basın.</div><?php endif ?>
    </div>
</div>

<?= View::partial('barcode/_scanner') ?>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const $ = (id) => document.getElementById(id);
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const fmt = (n) => Number(n).toLocaleString('tr-TR', { maximumFractionDigits: 3 });
    const q = $('ct-q'), res = $('ct-results'), msg = $('ct-msg'), form = $('ct-form');
    let current = null, items = [], timer;

    const pick = (p) => {
        current = p;
        res.classList.add('d-none');
        q.value = '';
        msg.textContent = '';
        $('ct-name').textContent = p.name;
        $('ct-info').textContent = (p.barcode || p.stock_code || '') + ' · Kayıtlı stok: ' + (p.track_stock ? fmt(p.stock_qty) + ' ' + (p.unit || '') : 'takip edilmiyor (sayınca açılır)');
        $('ct-unit').textContent = p.unit || '';
        $('ct-qty').value = '';
        $('ct-note').value = '';
        form.classList.remove('d-none');
        $('ct-qty').focus();
    };
    const lookup = async (code) => {
        try {
            const d = await api('/api/urun/bul?kod=' + encodeURIComponent(code));
            if (d.product) { pick(d.product); return; }
        } catch (e) { /* aşağıda */ }
        msg.textContent = code + ' barkodlu ürün bulunamadı.';
    };
    q.addEventListener('input', () => {
        clearTimeout(timer);
        const text = q.value.trim();
        if (text.length < 2 || /^\d{6,}$/.test(text)) { res.classList.add('d-none'); return; }
        timer = setTimeout(async () => {
            try {
                items = (await api('/api/urun/ara?q=' + encodeURIComponent(text))).items;
                res.innerHTML = items.length
                    ? items.map((p, i) => `<button type="button" class="ac-item" data-i="${i}"><span>${esc(p.name)}<small>${esc(p.barcode || p.stock_code || '')}</small></span></button>`).join('')
                    : '<div class="ac-empty">Ürün bulunamadı.</div>';
                res.classList.remove('d-none');
            } catch (e) { /* sessiz */ }
        }, 200);
    });
    q.addEventListener('keydown', (ev) => {
        if (ev.key !== 'Enter') return;
        ev.preventDefault();
        const text = q.value.trim();
        if (/^\d{6,}$/.test(text)) window.scanOnce(text, () => lookup(text));
        else if (items[0] && !res.classList.contains('d-none')) pick(items[0]);
    });
    res.addEventListener('click', (ev) => { const b = ev.target.closest('.ac-item'); if (b) pick(items[+b.dataset.i]); });
    document.addEventListener('click', (ev) => { if (!res.parentElement.contains(ev.target)) res.classList.add('d-none'); });
    $('ct-scan').addEventListener('click', () => {
        if (typeof window.openScanner !== 'function') return alert('Kamera kullanılamıyor.');
        window.openScanner((code) => lookup(code));
    });

    form.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        if (!current) return;
        const fd = new FormData();
        fd.append('product_id', current.id);
        fd.append('quantity', $('ct-qty').value);
        fd.append('note', $('ct-note').value);
        try {
            const d = await api('/stok/sayim', { method: 'POST', body: fd });
            $('ct-empty')?.remove();
            const cls = d.diff > 0 ? 'text-success' : (d.diff < 0 ? 'text-danger' : 'text-secondary');
            const now = new Date().toLocaleTimeString('tr-TR', { hour: '2-digit', minute: '2-digit' });
            $('ct-list').insertAdjacentHTML('afterbegin', `<div class="list-group-item d-flex align-items-center gap-2">
                <a href="/urunler/${current.id}#stok" class="text-reset flex-grow-1 min-w-0 text-truncate">${esc(d.name)}</a>
                <span class="small ${cls}">${d.diff > 0 ? '+' : ''}${fmt(d.diff)}</span><span class="small text-secondary">${now}</span></div>`);
            $('ct-count').textContent = $('ct-list').children.length;
            msg.textContent = `${d.name}: ${fmt(d.before)} → ${fmt(d.after)} kaydedildi.`;
            form.classList.add('d-none');
            current = null;
            q.focus();
        } catch (e) { alert(e.message); }
    });
});
</script>
