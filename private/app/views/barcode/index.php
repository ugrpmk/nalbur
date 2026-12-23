<div class="barcode-page">
    <button type="button" class="scan-big" id="scan-start">
        <?= icon('upc-scan') ?>
        <span>Kamerayla barkod okut</span>
    </button>

    <form class="manual-code" id="manual-form" autocomplete="off">
        <label for="code" class="form-label">ya da barkod / stok kodu yazın (USB okuyucu da burada çalışır)</label>
        <div class="input-group input-group-lg">
            <input id="code" class="form-control font-monospace" inputmode="numeric" placeholder="8690000000000" autofocus>
            <button class="btn btn-dark">Bul</button>
        </div>
    </form>

    <div id="result" class="mt-3"></div>
</div>

<?= App\Core\View::partial('barcode/_scanner') ?>

<script>
(() => {
    const result = document.getElementById('result');
    const canManage = <?= can('products.manage') ? 'true' : 'false' ?>;
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const money = (n) => Number(n).toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TL';

    const lookup = async (code) => {
        code = code.trim();
        if (!code) return;
        result.innerHTML = '<div class="text-secondary">Aranıyor...</div>';
        try {
            const res = await api('/api/urun/bul?kod=' + encodeURIComponent(code));
            const p = res.product;
            if (!p) {
                result.innerHTML = `
                    <div class="card card-body text-center">
                        <p class="mb-2"><strong class="font-monospace">${esc(code)}</strong> kayıtlı değil.</p>
                        ${canManage ? `<a class="btn btn-dark" href="/urunler/yeni?barkod=${encodeURIComponent(code)}">Bu barkodla yeni ürün ekle</a>` : ''}
                    </div>`;
                return;
            }
            result.innerHTML = `
                <a href="${p.url}" class="card scan-result text-reset text-decoration-none">
                    <div class="scan-thumb">${p.photo ? `<img src="${esc(p.thumb || p.photo)}" alt="">` : ''}</div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-semibold">${esc(p.name)}</div>
                        <div class="small text-secondary">${esc(p.stock_code)} · ${esc(p.barcode || '')}</div>
                        <div class="scan-price">${money(p.sale_price)} <small>/ ${esc(p.unit)}</small></div>
                        ${p.cost_tl !== undefined ? `<div class="small">Maliyet ${money(p.cost_tl)}${p.profit_rate !== null ? ' · Kâr %' + p.profit_rate.toLocaleString('tr-TR') : ''}</div>` : ''}
                    </div>
                </a>`;
        } catch (e) {
            result.innerHTML = `<div class="alert alert-danger">${esc(e.message)}</div>`;
        }
    };

    document.getElementById('manual-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const input = document.getElementById('code');
        window.scanOnce(input.value.trim(), () => lookup(input.value));
        input.select();
    });
    document.getElementById('scan-start').addEventListener('click', () => {
        openScanner((code) => {
            document.getElementById('code').value = code;
            lookup(code);
        });
    });
})();
</script>
