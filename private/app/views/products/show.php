<?php
use App\Core\Upload;

$canCost = can('products.cost');
$cur = $p['cost_currency'] === 'TRY' ? 'TL' : $p['cost_currency'];
$qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, ',', '.'), '0'), ',');
$sources = ['manual' => 'Elle', 'import' => 'Excel', 'rate_update' => 'Kur', 'purchase' => 'Alış'];
?>
<div class="product-head">
    <div class="product-photo">
        <?php if ($p['photo']): ?>
            <a href="<?= e(Upload::url($p['photo'])) ?>" target="_blank"><img src="<?= e(Upload::url($p['photo'])) ?>" alt="<?= e($p['name']) ?>"></a>
        <?php else: ?>
            <?= icon('box-seam') ?>
        <?php endif ?>
        <?php if (can('products.manage')): ?>
            <div class="product-photo-actions">
                <label class="btn btn-sm btn-light mb-0"><?= icon('camera') ?> Çek / yükle
                    <input type="file" accept="image/*" id="photo-upload-input" hidden>
                </label>
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#photo-modal"><?= icon('search') ?> İnternetten bul</button>
            </div>
        <?php endif ?>
    </div>
    <div class="product-summary">
        <div class="d-flex flex-wrap gap-2 mb-1">
            <?php if (!$p['is_active']): ?><span class="badge text-bg-secondary">Pasif</span><?php endif ?>
            <?php if ($p['is_favorite']): ?><span class="badge text-bg-light border"><?= icon('star-fill') ?> Favori</span><?php endif ?>
            <?php if ($p['category_name']): ?><span class="badge text-bg-light border"><?= e($p['category_name']) ?></span><?php endif ?>
        </div>
        <h2 class="product-name"><?= e($p['name']) ?></h2>
        <div class="product-codes">
            <span><?= icon('upc') ?> <?= e($p['barcode'] ?: 'Barkod yok') ?></span>
            <span><?= icon('hash') ?> <?= e($p['stock_code']) ?></span>
            <?php if ($p['brand']): ?><span><?= icon('tag') ?> <?= e($p['brand']) ?></span><?php endif ?>
            <?php if ($p['shelf']): ?><span><?= icon('geo-alt') ?> Raf <?= e($p['shelf']) ?></span><?php endif ?>
        </div>
        <div class="big-price">
            <span class="label">Satış fiyatı</span>
            <span class="value"><?= e(money($p['sale_price'])) ?></span>
            <span class="unit">/ <?= e($p['unit_name']) ?> · KDV %<?= e(rtrim(rtrim($p['vat_rate'], '0'), '.')) ?> dahil</span>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <?php if ($canCost): ?>
        <div class="col-md-6">
            <div class="card h-100">
                <div class="card-header">Maliyet ve kâr</div>
                <div class="card-body">
                    <dl class="calc-table mb-0">
                        <dt>Geliş fiyatı</dt>
                        <dd><?= e(money($p['cost_price'], $cur)) ?><?= $p['cost_includes_vat'] ? ' <small class="text-secondary">(KDV dahil)</small>' : ' <small class="text-secondary">(KDV hariç)</small>' ?></dd>
                        <?php if ($p['cost_currency'] !== 'TRY'): ?>
                            <dt>Güncel kur</dt><dd>1 <?= e($cur) ?> = <?= e(number_format($calc['rate'], 4, ',', '.')) ?> TL</dd>
                        <?php endif ?>
                        <dt>Maliyet (TL, KDV hariç)</dt><dd><?= e(money($calc['net_cost_tl'])) ?></dd>
                        <dt>Maliyet (TL, KDV dahil)</dt><dd><?= e(money($calc['gross_cost_tl'])) ?></dd>
                        <dt>Satış (KDV hariç)</dt><dd><?= e(money($calc['sale_net'])) ?></dd>
                        <dt>Birim kâr</dt>
                        <dd class="<?= $calc['profit_amount'] < 0 ? 'text-danger' : '' ?>">
                            <?= e(money($calc['profit_amount'])) ?>
                            <?php if ($calc['real_profit_rate'] !== null): ?>
                                <small>(%<?= e(number_format($calc['real_profit_rate'], 1, ',', '.')) ?>)</small>
                            <?php endif ?>
                        </dd>
                        <dt>Fiyat belirleme</dt>
                        <dd><?= $p['price_mode'] === 'auto' ? 'Kâr oranından (%' . e(number_format((float) $p['profit_rate'], 2, ',', '.')) . ')' . ($p['cost_currency'] !== 'TRY' ? ', kurla güncellenir' : '') : 'Elle girilmiş' ?></dd>
                    </dl>
                </div>
            </div>
        </div>
    <?php endif ?>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-header">Diğer bilgiler</div>
            <div class="card-body">
                <dl class="calc-table mb-0">
                    <dt>Birim</dt><dd><?= e($p['unit_name']) ?></dd>
                    <dt>Fiyat güncelleme</dt><dd><?= e(date_tr($p['price_updated_at'], true) ?: '—') ?></dd>
                    <?php if (!empty($p['last_supplier_id']) && can('suppliers.view')): $ls = \App\Core\DB::value('SELECT name FROM suppliers WHERE id = ?', [$p['last_supplier_id']]); ?>
                        <dt>Son alış</dt><dd><a href="/toptancilar/<?= (int) $p['last_supplier_id'] ?>"><?= e((string) $ls) ?></a> · <?= e(date_tr($p['last_purchase_at'])) ?></dd>
                    <?php endif ?>
                    <dt>Stok takibi</dt>
                    <dd>
                        <?php if (setting('stock.enabled') === '1' && $p['track_stock']): ?>
                            <?= e($qty($p['stock_qty'])) ?> <?= e($p['unit_short']) ?>
                        <?php else: ?>
                            <span class="text-secondary">Kapalı</span>
                        <?php endif ?>
                    </dd>
                    <?php if ($p['min_stock'] !== null): ?><dt>En az stok</dt><dd><?= e($qty($p['min_stock'])) ?></dd><?php endif ?>
                    <dt>Eklenme</dt><dd><?= e(date_tr($p['created_at'], true)) ?></dd>
                </dl>
                <?php if ($p['notes']): ?><p class="mt-3 mb-0 small"><?= nl2br(e($p['notes'])) ?></p><?php endif ?>
            </div>
        </div>
    </div>

    <?php if ($stockMoves !== null): $sq = (float) $p['stock_qty']; ?>
        <div class="col-12" id="stok">
            <div class="card">
                <div class="card-header d-flex align-items-center gap-2">
                    Stok
                    <?php if ($p['track_stock']): ?>
                        <span class="ms-auto fw-semibold <?= $sq <= 0 ? 'text-danger' : ($p['min_stock'] !== null && $sq <= (float) $p['min_stock'] ? 'text-warning-emphasis' : '') ?>"><?= e(qty_format($sq)) ?> <?= e($p['unit_short']) ?></span>
                    <?php else: ?>
                        <span class="ms-auto small text-secondary fw-normal">Bu ürünün stoğu takip edilmiyor</span>
                    <?php endif ?>
                </div>
                <?php if ($stockMoves): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <tbody>
                            <?php foreach ($stockMoves as $m): $q = (float) $m['quantity']; $url = \App\Services\Stock::refUrl($m); ?>
                                <tr>
                                    <td class="small text-nowrap"><?= e(date_tr($m['created_at'], true)) ?></td>
                                    <td class="small"><?= $url ? '<a href="' . e($url) . '">' : '' ?><?= e(\App\Services\Stock::REFS[$m['reference_type']] ?? (string) $m['reference_type']) ?><?= $url ? '</a>' : '' ?>
                                        <?php if ($m['note']): ?><span class="text-secondary"> · <?= e($m['note']) ?></span><?php endif ?></td>
                                    <td class="text-end text-nowrap fw-semibold <?= $q > 0 ? 'text-success' : ($q < 0 ? 'text-danger' : 'text-secondary') ?>"><?= $q > 0 ? '+' : '' ?><?= e(qty_format($q)) ?></td>
                                </tr>
                            <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif ?>
                <div class="card-body d-flex flex-wrap gap-2 align-items-center">
                    <?php if (can('stock.manage')): ?>
                        <form method="post" action="/urunler/<?= (int) $p['id'] ?>/stok" class="d-flex flex-wrap gap-2 flex-grow-1">
                            <?= csrf_field() ?>
                            <select name="yon" class="form-select form-select-sm w-auto" aria-label="Giriş veya çıkış">
                                <option value="giris">Giriş (+)</option>
                                <option value="cikis">Çıkış (−)</option>
                            </select>
                            <input class="form-control form-control-sm" name="quantity" inputmode="decimal" placeholder="Miktar" style="width: 90px" required aria-label="Miktar">
                            <input class="form-control form-control-sm flex-grow-1" name="note" placeholder="Açıklama (fire, depodan geldi…)" maxlength="200" required style="min-width: 150px" aria-label="Açıklama">
                            <button class="btn btn-sm btn-light">Kaydet</button>
                        </form>
                    <?php endif ?>
                    <a href="/stok/hareketler?urun=<?= (int) $p['id'] ?>&bas=<?= date('Y-m-d', strtotime('-1 year')) ?>" class="btn btn-sm btn-link ms-auto">Tüm hareketler</a>
                </div>
            </div>
        </div>
    <?php endif ?>

    <?php if ($searchLinks || $watchLinks !== null): ?>
        <div class="col-12" id="internet">
            <div class="card">
                <div class="card-header">İnternet fiyatları</div>
                <div class="card-body">
                    <?php if ($searchLinks): ?>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($searchLinks as $s): ?>
                                <a href="<?= e($s['url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light"><?= icon('search') ?> <?= e($s['label']) ?></a>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>

                    <?php if ($watchLinks !== null): $ours = (float) $p['sale_price']; ?>
                        <?php if ($watchLinks): ?>
                            <div class="list-group list-group-flush mt-3 border-top">
                                <?php foreach ($watchLinks as $l):
                                    $diff = $l['last_price'] !== null && $ours > 0 ? ($ours - (float) $l['last_price']) / (float) $l['last_price'] * 100 : null; ?>
                                    <div class="list-group-item px-0">
                                        <div class="d-flex flex-wrap align-items-center gap-2">
                                            <a href="<?= e($l['url']) ?>" target="_blank" rel="noopener noreferrer" class="fw-semibold text-reset"><?= e($l['site']) ?> <?= icon('box-arrow-up-right') ?></a>
                                            <span class="ms-auto fw-semibold"><?= $l['last_price'] !== null ? e(money($l['last_price'])) : '—' ?></span>
                                            <?php if ($diff !== null): ?>
                                                <span class="badge <?= $diff > 0.5 ? 'text-bg-danger' : ($diff < -0.5 ? 'text-bg-success' : 'text-bg-light border') ?>"
                                                      title="Bizim fiyatımız rakibe göre"><?= $diff > 0.5 ? 'Biz %' . e(number_format($diff, 1, ',', '.')) . ' pahalı' : ($diff < -0.5 ? 'Biz %' . e(number_format(-$diff, 1, ',', '.')) . ' ucuz' : 'Aynı') ?></span>
                                            <?php endif ?>
                                        </div>
                                        <small class="text-secondary d-block">
                                            <?= $l['price_source'] === 'manual' ? 'Elle girildi' : 'Otomatik' ?>
                                            <?= $l['last_ok_at'] ? ' · ' . e(date_tr($l['last_ok_at'], true)) : '' ?>
                                            <?php if ($l['last_error']): ?><span class="text-danger d-block"><?= icon('exclamation-triangle') ?> <?= e($l['last_error']) ?></span><?php endif ?>
                                        </small>
                                        <div class="d-flex flex-wrap gap-2 mt-2 align-items-center">
                                            <form method="post" action="/fiyat-linki/<?= (int) $l['id'] ?>/kontrol">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-sm btn-light"><?= icon('arrow-repeat') ?> Şimdi kontrol et</button>
                                            </form>
                                            <form method="post" action="/fiyat-linki/<?= (int) $l['id'] ?>/fiyat" class="d-flex gap-1">
                                                <?= csrf_field() ?>
                                                <input class="form-control form-control-sm" name="price" inputmode="decimal" placeholder="Fiyat" style="width: 100px" aria-label="Elle fiyat" required>
                                                <button class="btn btn-sm btn-light">Elle kaydet</button>
                                            </form>
                                            <form method="post" action="/fiyat-linki/<?= (int) $l['id'] ?>/sil" class="ms-auto">
                                                <?= csrf_field() ?>
                                                <button class="btn btn-sm btn-link text-danger" data-confirm="<?= e($l['site']) ?> takip linki silinsin mi?" aria-label="Sil"><?= icon('trash') ?></button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        <?php endif ?>
                        <?php if (count($watchLinks) < \App\Services\PriceWatch::MAX_LINKS): ?>
                            <form method="post" action="/urunler/<?= (int) $p['id'] ?>/fiyat-linki" class="mt-3">
                                <?= csrf_field() ?>
                                <div class="d-flex flex-wrap gap-2">
                                    <input class="form-control flex-grow-1" type="url" name="url" placeholder="Takip edilecek ürün sayfasının adresi (https://…)" maxlength="1000" required style="min-width: 220px" aria-label="Ürün sayfası adresi">
                                    <input class="form-control" name="price" inputmode="decimal" placeholder="Fiyat (boşsa okunur)" style="max-width: 170px" aria-label="Fiyat (isteğe bağlı)">
                                    <button class="btn btn-dark"><?= icon('plus-lg') ?> Takibe al</button>
                                </div>
                                <div class="form-text">En çok <?= \App\Services\PriceWatch::MAX_LINKS ?> link. Fiyat her gün otomatik okunur; site engellerse fiyatı elle girebilirsiniz.</div>
                            </form>
                        <?php endif ?>
                    <?php endif ?>
                </div>
            </div>
        </div>
    <?php endif ?>

    <?php if ($history): ?>
        <div class="col-12">
            <div class="card">
                <div class="card-header">Fiyat geçmişi</div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Tarih</th><th class="text-end">Maliyet</th><th class="text-end">Kâr %</th><th class="text-end">Satış</th><th>Kaynak</th><th class="d-none d-md-table-cell">Kullanıcı</th></tr></thead>
                        <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td class="small"><?= e(date_tr($h['created_at'], true)) ?></td>
                                <td class="text-end"><?= e(money($h['cost_price'], $h['cost_currency'] === 'TRY' ? 'TL' : $h['cost_currency'])) ?></td>
                                <td class="text-end"><?= e(number_format((float) $h['profit_rate'], 1, ',', '.')) ?></td>
                                <td class="text-end"><?= e(money($h['sale_price'])) ?></td>
                                <td class="small"><?= e($sources[$h['source']] ?? $h['source']) ?></td>
                                <td class="small d-none d-md-table-cell"><?= e($h['user_name'] ?? '') ?></td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif ?>
</div>

<div class="form-actions">
    <?php if (can('products.manage')): ?>
        <a href="/urunler/<?= (int) $p['id'] ?>/duzenle" class="btn btn-dark btn-lg"><?= icon('pencil') ?> Düzenle</a>
    <?php endif ?>
    <a href="/etiketler?urun=<?= (int) $p['id'] ?>" class="btn btn-light btn-lg"><?= icon('tags') ?> Etiket yazdır</a>
    <a href="/barkod" class="btn btn-light btn-lg"><?= icon('upc-scan') ?> Başka ürün okut</a>
    <?php if (can('shortage.add')): ?>
        <form method="post" action="/eksikler">
            <?= csrf_field() ?>
            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>">
            <input type="hidden" name="geri" value="/urunler/<?= (int) $p['id'] ?>">
            <button class="btn btn-light btn-lg"><?= icon('cart-x') ?> Eksiklere ekle</button>
        </form>
    <?php endif ?>
    <?php if (can('products.delete')): ?>
        <form method="post" action="/urunler/<?= (int) $p['id'] ?>/sil" class="ms-auto">
            <?= csrf_field() ?>
            <button class="btn btn-link text-danger" data-confirm="<?= e($p['name']) ?> silinsin mi? Bu işlem geri alınamaz.">Ürünü sil</button>
        </form>
    <?php endif ?>
</div>

<?php if (can('products.manage')): ?>
<div class="modal fade" id="photo-modal" tabindex="-1" aria-labelledby="photo-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="photo-modal-title">Ürün fotoğrafı bul</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body">
                <p class="small text-secondary mb-2">Uygun görsele dokunun; indirilip WebP olarak ürüne eklenir<?= $p['photo'] ? ' ve şimdiki fotoğrafın yerine geçer' : '' ?>.</p>
                <div id="photo-finder"></div>
            </div>
        </div>
    </div>
</div>
<script src="<?= asset('js/photo-finder.js') ?>"></script>
<script src="<?= asset('js/photo-upload.js') ?>"></script>
<script>
// Fotoğraf kutusunu yeni fotoğrafla günceller (çekilen/yüklenen ya da internetten bulunan)
window.setProductPhoto = (url) => {
    const box = document.querySelector('.product-photo');
    let img = box.querySelector('img');
    if (!img) {
        box.querySelector(':scope > .bi')?.remove();
        const a = document.createElement('a');
        a.target = '_blank';
        img = document.createElement('img');
        a.appendChild(img);
        box.prepend(a);
    }
    img.src = url;
    img.closest('a').href = url;
};
(() => {
    const input = document.getElementById('photo-upload-input');
    input.addEventListener('change', async () => {
        const file = input.files && input.files[0];
        if (!file) return;
        const ov = PhotoUpload.overlay();
        ov.step('Fotoğraf hazırlanıyor…', 1);
        const prepared = await PhotoUpload.prepare(file);
        input.value = '';
        const fd = new FormData();
        fd.append('photo', prepared, 'urun.jpg');
        ov.step('Fotoğraf yükleniyor…', 1);
        try {
            const res = await PhotoUpload.send('/urunler/<?= (int) $p['id'] ?>/foto-yukle', fd, (p) => {
                ov.pct(p);
                if (p >= 99) ov.step('Fotoğraf işleniyor…');
            });
            setProductPhoto(res.photo);
            ov.done('Fotoğraf kaydedildi.', [
                { label: 'Tamam', primary: true },
                { label: 'Ürünü düzenle', href: '/urunler/<?= (int) $p['id'] ?>/duzenle' },
            ]);
        } catch (e) {
            ov.fail(e.message, [{ label: 'Kapat', primary: true }]);
        }
    });
})();
</script>
<script>
(() => {
    const modal = document.getElementById('photo-modal');
    let finder = null;
    modal.addEventListener('shown.bs.modal', () => {
        if (finder) return;
        finder = PhotoFinder(document.getElementById('photo-finder'), {
            productId: <?= (int) $p['id'] ?>,
            query: <?= json_encode(App\Services\ProductImages::defaultQuery($p), JSON_UNESCAPED_UNICODE) ?>,
            onAttach: (res) => {
                setProductPhoto(res.photo);
                setTimeout(() => bootstrap.Modal.getInstance(modal)?.hide(), 500);
            },
        });
        finder.search();
    });
})();
</script>
<?php endif ?>
