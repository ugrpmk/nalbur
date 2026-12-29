<?php
use App\Core\Upload;
use App\Services\Rates;

$isNew = !(int) $p['id'];
$canCost = can('products.cost');
$errors = $_SESSION['_errors'] ?? [];
$v = fn (string $k) => old($k, $p[$k] ?? '');
$dec = function ($val, int $max = 4) {
    if ($val === '' || $val === null) {
        return '';
    }
    $s = number_format((float) $val, $max, ',', '');
    return rtrim(rtrim($s, '0'), ',');
};
$err = fn (string $k) => isset($errors[$k]) ? '<div class="invalid-feedback d-block">' . e($errors[$k]) . '</div>' : '';
$inv = fn (string $k) => isset($errors[$k]) ? ' is-invalid' : '';
$stockEnabled = setting('stock.enabled') === '1';
?>
<form method="post" action="<?= $isNew ? '/urunler' : '/urunler/' . (int) $p['id'] ?>" enctype="multipart/form-data" id="product-form" autocomplete="off">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header">Ürün bilgileri</div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="name">Ürün adı <span class="text-danger">*</span></label>
                        <input class="form-control form-control-lg<?= $inv('name') ?>" id="name" name="name" value="<?= e($v('name')) ?>" required maxlength="200">
                        <?= $err('name') ?>
                    </div>
                    <div class="row">
                        <div class="col-md-7 mb-3">
                            <label class="form-label" for="barcode">Barkod</label>
                            <div class="input-group">
                                <input class="form-control font-monospace<?= $inv('barcode') ?>" id="barcode" name="barcode" value="<?= e($v('barcode')) ?>" inputmode="numeric" placeholder="Okutun veya yazın"<?= $isNew && (string) $v('barcode') === '' ? ' autofocus' : '' ?>>
                                <button type="button" class="btn btn-light" id="scan-btn" title="Kamerayla okut"><?= icon('upc-scan') ?></button>
                                <button type="button" class="btn btn-light" id="gen-barcode" title="Otomatik barkod oluştur"><?= icon('magic') ?></button>
                            </div>
                            <?= $err('barcode') ?>
                            <div class="form-text">Barkodu olmayan ürünler için <?= icon('magic') ?> ile mağaza içi barkod oluşturun.</div>
                        </div>
                        <div class="col-md-5 mb-3">
                            <label class="form-label" for="stock_code">Stok kodu</label>
                            <input class="form-control font-monospace<?= $inv('stock_code') ?>" id="stock_code" name="stock_code" value="<?= e($v('stock_code')) ?>" placeholder="<?= e($nextCode) ?>">
                            <?= $err('stock_code') ?>
                            <?php if ($isNew): ?><div class="form-text">Boş bırakılırsa otomatik verilir.</div><?php endif ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="category_id">Kategori</label>
                            <div class="input-group">
                                <select class="form-select" id="category_id" name="category_id">
                                    <option value="">Seçin</option>
                                    <?php foreach ($categories as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>" data-profit="<?= e($c['default_profit_rate']) ?>" <?= (int) $v('category_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                                    <?php endforeach ?>
                                </select>
                                <button type="button" class="btn btn-light" id="add-category" title="Yeni kategori"><?= icon('plus-lg') ?></button>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="brand">Marka</label>
                            <div class="autocomplete">
                                <input class="form-control" id="brand" name="brand" value="<?= e($v('brand')) ?>" maxlength="100" placeholder="Seçin veya yazın" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="brand-list">
                                <div class="ac-list d-none" id="brand-list" role="listbox" aria-label="Markalar"></div>
                            </div>
                        </div>
                        <div class="col-6 col-md-4 mb-3">
                            <label class="form-label" for="unit_id">Birim</label>
                            <select class="form-select<?= $inv('unit_id') ?>" id="unit_id" name="unit_id">
                                <?php foreach ($units as $u): ?>
                                    <option value="<?= (int) $u['id'] ?>" <?= (int) $v('unit_id') === (int) $u['id'] ? 'selected' : '' ?>><?= e($u['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-6 col-md-4 mb-3">
                            <label class="form-label" for="vat_rate_id">KDV</label>
                            <select class="form-select<?= $inv('vat_rate_id') ?>" id="vat_rate_id" name="vat_rate_id">
                                <?php foreach ($vatRates as $vr): ?>
                                    <option value="<?= (int) $vr['id'] ?>" data-rate="<?= e($vr['rate']) ?>" <?= (int) $v('vat_rate_id') === (int) $vr['id'] ? 'selected' : '' ?>><?= e($vr['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label" for="shelf">Raf / yer</label>
                            <div class="autocomplete">
                                <input class="form-control" id="shelf" name="shelf" value="<?= e($v('shelf')) ?>" maxlength="50" placeholder="Ör. A3" autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="shelf-list">
                                <div class="ac-list d-none" id="shelf-list" role="listbox" aria-label="Raflar"></div>
                            </div>
                        </div>
                    </div>
                    <label class="form-label" for="notes">Not</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2"><?= e($v('notes')) ?></textarea>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-header">Fotoğraf</div>
                <div class="card-body">
                    <div class="photo-field">
                        <div class="photo-preview" id="photo-preview">
                            <?php if ($p['photo']): ?><img src="<?= e(Upload::url($p['photo'])) ?>" alt=""><?php else: ?><?= icon('camera') ?><?php endif ?>
                        </div>
                        <div class="flex-grow-1">
                            <label class="btn btn-light mb-2">
                                <?= icon('camera') ?> Fotoğraf çek / seç
                                <input type="file" name="photo" id="photo" accept="image/*" data-product-id="<?= $isNew ? '' : (int) $p['id'] ?>" hidden>
                            </label>
                            <div class="form-text"><?= $isNew ? 'Ürünü kaydederken yüklenir.' : 'Seçince hemen yüklenir.' ?> Fotoğraf otomatik küçültülür.</div>
                            <?php if ($p['photo']): ?>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="remove_photo" value="1" id="remove_photo">
                                    <label class="form-check-label" for="remove_photo">Fotoğrafı kaldır</label>
                                </div>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card mb-3 price-card">
                <div class="card-header">Fiyat</div>
                <div class="card-body">
                    <?php if ($canCost): ?>
                        <label class="form-label" for="cost_price">Maliyet (geliş fiyatı) <small class="text-secondary fw-normal">isteğe bağlı</small></label>
                        <div class="input-group mb-2">
                            <input class="form-control form-control-lg text-end<?= $inv('cost_price') ?>" id="cost_price" name="cost_price" value="<?= e($dec($v('cost_price'))) ?>" inputmode="decimal" placeholder="0,00">
                            <select class="form-select flex-grow-0 w-auto<?= $inv('cost_currency') ?>" name="cost_currency" id="cost_currency">
                                <?php foreach (Rates::CURRENCIES as $k => $l): ?>
                                    <option value="<?= $k ?>" <?= $v('cost_currency') === $k ? 'selected' : '' ?>><?= $l ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                        <?= $err('cost_currency') ?>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="cost_includes_vat" value="1" id="cost_includes_vat" <?= $v('cost_includes_vat') ? 'checked' : '' ?>>
                            <label class="form-check-label" for="cost_includes_vat">Maliyete KDV dahil</label>
                        </div>
                        <div class="fx-note" id="fx-note" hidden></div>

                        <div class="btn-group w-100 mb-3" role="group" aria-label="Fiyat belirleme">
                            <input type="radio" class="btn-check" name="price_mode" id="mode_auto" value="auto" <?= $v('price_mode') !== 'manual' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-dark" for="mode_auto">Kâr oranından hesapla</label>
                            <input type="radio" class="btn-check" name="price_mode" id="mode_manual" value="manual" <?= $v('price_mode') === 'manual' ? 'checked' : '' ?>>
                            <label class="btn btn-outline-dark" for="mode_manual">Satış fiyatını yaz</label>
                        </div>

                        <div class="row">
                            <div class="col-5 mb-3">
                                <label class="form-label" for="profit_rate">Kâr %</label>
                                <input class="form-control text-end" id="profit_rate" name="profit_rate" value="<?= e($dec($v('profit_rate'), 2)) ?>" inputmode="decimal">
                            </div>
                            <div class="col-7 mb-3">
                                <label class="form-label" for="sale_price">Satış fiyatı (KDV dahil)</label>
                                <div class="input-group">
                                    <input class="form-control text-end fw-semibold<?= $inv('sale_price') ?>" id="sale_price" name="sale_price" value="<?= e($dec($v('sale_price'), 2)) ?>" inputmode="decimal">
                                    <span class="input-group-text">TL</span>
                                </div>
                            </div>
                        </div>
                        <p class="form-text mt-n2 mb-3">Maliyet ve kâr girmeden satış fiyatını doğrudan yazabilirsiniz; kâr % alanına yazarsanız fiyat maliyetten hesaplanır.</p>

                        <dl class="calc-table" id="calc-table">
                            <dt>Maliyet (TL, KDV hariç)</dt><dd data-calc="net_cost">—</dd>
                            <dt>Maliyet (TL, KDV dahil)</dt><dd data-calc="gross_cost">—</dd>
                            <dt>Satış (KDV hariç)</dt><dd data-calc="sale_net">—</dd>
                            <dt>Birim kâr</dt><dd data-calc="profit_amount">—</dd>
                        </dl>
                        <?php if ($v('cost_currency') !== 'TRY' || $isNew): ?>
                            <p class="form-text mb-0" id="auto-note">Dövizli ürünlerde "kâr oranından hesapla" seçiliyse satış fiyatı kur değiştikçe otomatik güncellenir (yuvarlama: <?= e(\App\Services\Pricing::ROUNDING_OPTIONS[(string) setting('price.rounding')] ?? '—') ?>).</p>
                        <?php endif ?>
                    <?php else: ?>
                        <label class="form-label" for="sale_price">Satış fiyatı (KDV dahil)</label>
                        <div class="input-group">
                            <input class="form-control form-control-lg text-end<?= $inv('sale_price') ?>" id="sale_price" name="sale_price" value="<?= e($dec($v('sale_price'), 2)) ?>" inputmode="decimal">
                            <span class="input-group-text">TL</span>
                        </div>
                    <?php endif ?>
                </div>
            </div>

            <div class="card mb-3">
                <div class="card-body">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" <?= $v('is_active') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_active">Satışta (aktif)</label>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" name="is_favorite" value="1" id="is_favorite" <?= $v('is_favorite') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="is_favorite">Hızlı satış ekranında favori</label>
                    </div>
                </div>
            </div>

            <details class="card mb-3 stock-card" <?= $stockEnabled ? 'open' : '' ?>>
                <summary class="card-header">Stok ayarları <?= $stockEnabled ? '' : '<span class="badge text-bg-light border fw-normal ms-1">stok takibi kapalı</span>' ?></summary>
                <div class="card-body">
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" name="track_stock" value="1" id="track_stock" <?= $v('track_stock') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="track_stock">Bu ürünün stoğunu takip et</label>
                    </div>
                    <div class="row">
                        <?php if ($stockEnabled && can('stock.manage')): ?>
                            <div class="col-12 mb-2">
                                <label class="form-label" for="stock_qty">Mevcut stok</label>
                                <input class="form-control" id="stock_qty" name="stock_qty" value="<?= e($dec($v('stock_qty'), 3)) ?>" inputmode="decimal" style="max-width: 200px">
                                <div class="form-text">Değiştirirseniz fark stok hareketlerine "Ürün kartı" olarak yazılır.</div>
                            </div>
                        <?php endif ?>
                        <div class="col-6 mb-2">
                            <label class="form-label" for="min_stock">En az stok</label>
                            <input class="form-control" id="min_stock" name="min_stock" value="<?= e($dec($v('min_stock'), 3)) ?>" inputmode="decimal">
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label" for="max_stock">En çok stok</label>
                            <input class="form-control" id="max_stock" name="max_stock" value="<?= e($dec($v('max_stock'), 3)) ?>" inputmode="decimal">
                        </div>
                    </div>
                    <div class="form-text"><?= $stockEnabled ? 'En az stoğun altına inen ürünler stok ekranında ve günlük özette görünür, tek tuşla eksik listesine eklenir.' : 'Stok takibi ayarlardan açıldığında bu değerler kullanılır.' ?></div>
                </div>
            </details>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-dark btn-lg"><?= $isNew ? 'Ürünü kaydet' : 'Kaydet' ?></button>
        <?php if ($isNew): ?>
            <button class="btn btn-light btn-lg" name="after" value="new">Kaydet ve yeni ekle</button>
        <?php endif ?>
        <a href="<?= $isNew ? '/urunler' : '/urunler/' . (int) $p['id'] ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<?= App\Core\View::partial('barcode/_scanner') ?>

<script>
window.PRODUCT_FORM = {
    brands: <?= json_encode($brands, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
    shelves: <?= json_encode($shelves, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>,
    rates: <?= json_encode($rates) ?>,
    rounding: <?= json_encode((float) setting('price.rounding')) ?>,
    canCost: <?= $canCost ? 'true' : 'false' ?>
};
</script>
<script src="<?= asset('js/photo-upload.js') ?>"></script>
<script src="<?= asset('js/product-form.js') ?>"></script>
