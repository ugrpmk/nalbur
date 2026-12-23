<?php
use App\Core\View;

$isNew = empty($t['id']);
$isReturn = ($t['type'] ?? 'purchase') === 'return';
$errors = $_SESSION['_errors'] ?? [];
$mode = old('entry_mode', $t['entry_mode']);
$incVat = isset($_SESSION['_old']) ? !empty($_SESSION['_old']['prices_include_vat']) : (bool) $t['prices_include_vat'];
$initItems = old('items', null);
if (!is_array($initItems)) {
    $initItems = array_map(fn ($i) => [
        'product_id' => $i['product_id'], 'name' => $i['name'], 'quantity' => (float) $i['quantity'], 'unit' => $i['unit'],
        'unit_price' => (float) $i['unit_price'], 'vat_rate' => (float) $i['vat_rate'], 'discount_rate' => (float) $i['discount_rate'],
    ], $items);
}
$total = (float) ($t['debit'] ?? 0) + (float) ($t['credit'] ?? 0);
$amount = old('amount', $t['entry_mode'] === 'amount' && !$isNew ? number_format($total, 2, ',', '.') : '');
$defaultVat = 20.0;
foreach ($vatRates as $v) {
    if ($v['is_default']) {
        $defaultVat = (float) $v['rate'];
    }
}
$canQuickProduct = can('products.manage') && can('products.cost');
?>
<form method="post" action="<?= $isNew ? '/alis' : '/alis/' . (int) $t['id'] ?>" id="sale-form" class="sale-form" data-loading="Kaydediliyor..." autocomplete="off">
    <?= csrf_field() ?>
    <input type="hidden" name="type" value="<?= $isReturn ? 'return' : 'purchase' ?>">
    <?php if ($orderId = old('order_id', $t['order_id'] ?? null)): ?>
        <input type="hidden" name="order_id" value="<?= (int) $orderId ?>">
        <div class="alert alert-secondary small">Siparişteki kalemler geldi. Gelen miktarları ve faturadaki fiyatları kontrol edin; kaydedince sipariş "teslim alındı" olur ve eksik listesinden düşer.</div>
    <?php endif ?>
    <?php if ($isReturn): ?>
        <div class="alert alert-secondary small">İade edilen mallar toptancıya olan borcumuzdan düşülür.</div>
    <?php endif ?>

    <div class="card mb-3">
        <div class="card-body">
            <label class="form-label">Toptancı <span class="text-danger">*</span></label>
            <input type="hidden" name="customer_id" id="customer_id" value="<?= e(old('customer_id', $supplier['id'] ?? '')) ?>">
            <div id="customer-selected" class="customer-pick<?= $supplier ? '' : ' d-none' ?>">
                <span class="avatar-sm" id="cs-avatar"><?= e(mb_strtoupper(mb_substr($supplier['name'] ?? '', 0, 1))) ?></span>
                <span class="info">
                    <strong id="cs-name"><?= e($supplier['name'] ?? '') ?></strong>
                    <small id="cs-meta"><?= $supplier ? 'Borcumuz: ' . e(money($supplier['balance'])) : '' ?></small>
                </span>
                <?php if ($isNew): ?><button type="button" class="btn btn-sm btn-light ms-auto" id="cs-change">Değiştir</button><?php endif ?>
            </div>
            <div id="customer-search" class="autocomplete<?= $supplier ? ' d-none' : '' ?>">
                <div class="search-box">
                    <?= icon('search') ?>
                    <input type="search" class="form-control<?= isset($errors['customer_id']) ? ' is-invalid' : '' ?>" id="customer-q" placeholder="Toptancı adı" <?= $supplier ? '' : 'autofocus' ?>>
                </div>
                <div class="ac-list d-none" id="customer-results" role="listbox"></div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-6 col-md-3">
                    <label class="form-label" for="trans_date"><?= $isReturn ? 'İade tarihi' : 'Fatura tarihi' ?></label>
                    <input type="date" class="form-control" id="trans_date" name="trans_date" value="<?= e(old('trans_date', $t['trans_date'])) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="invoice_no"><?= $isReturn ? 'Belge no' : 'Fatura / irsaliye no' ?></label>
                    <input class="form-control" id="invoice_no" name="invoice_no" value="<?= e(old('invoice_no', $t['invoice_no'] ?? '')) ?>" maxlength="50">
                </div>
                <?php if (!$isReturn): ?>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="due_date">Ödeme vadesi</label>
                        <input type="date" class="form-control" id="due_date" name="due_date" value="<?= e(old('due_date', $t['due_date'] ?? '')) ?>">
                        <div class="form-text" id="due-hint"><?= $isNew && $supplier && $supplier['payment_days'] !== null ? 'Boş kalırsa ' . (int) $supplier['payment_days'] . ' gün' : '' ?></div>
                    </div>
                <?php endif ?>
                <div class="col-6 col-md-3 d-flex align-items-start">
                    <div class="btn-group mt-md-4" role="group" aria-label="Giriş şekli">
                        <input type="radio" class="btn-check" name="entry_mode" id="mode-items" value="items" <?= $mode !== 'amount' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-dark" for="mode-items">Ürünlerle</label>
                        <input type="radio" class="btn-check" name="entry_mode" id="mode-amount" value="amount" <?= $mode === 'amount' ? 'checked' : '' ?>>
                        <label class="btn btn-outline-dark" for="mode-amount">Sadece tutar</label>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="items-section" class="<?= $mode === 'amount' ? 'd-none' : '' ?>">
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <span>Ürünler</span>
                <div class="form-check form-switch ms-auto mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" name="prices_include_vat" value="1" id="inc-vat" <?= $incVat ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="inc-vat">Fiyatlar KDV dahil</label>
                </div>
            </div>
            <div class="card-body pb-2">
                <div class="d-flex gap-2 autocomplete">
                    <div class="search-box flex-grow-1">
                        <?= icon('search') ?>
                        <input type="search" class="form-control" id="product-q" placeholder="Ürün adı veya barkod" enterkeyhint="search">
                    </div>
                    <button type="button" class="btn btn-light" id="scan-btn" title="Kamera ile barkod oku"><?= icon('upc-scan') ?></button>
                    <button type="button" class="btn btn-light" id="free-line-btn" title="Listede olmayan bir kalem ekle"><?= icon('plus-lg') ?><span class="d-none d-md-inline">Serbest satır</span></button>
                    <div class="ac-list d-none" id="product-results" role="listbox"></div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table lines-table align-middle">
                    <thead>
                        <tr>
                            <th>Ürün</th><th class="w-qty">Miktar</th><th class="w-price">Alış fiyatı</th><th class="w-vat">KDV</th>
                            <th class="w-disc">İsk. %</th><th class="w-total text-end">Tutar</th><th class="w-x"></th>
                        </tr>
                    </thead>
                    <tbody id="lines"></tbody>
                </table>
            </div>
            <div class="empty-lines text-secondary small px-3 pb-3" id="no-lines">Ürün arayın, barkod okutun veya serbest satır ekleyin.</div>
            <div class="card-footer">
                <?php if ($canQuickProduct && !$isReturn): ?>
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="update_costs" value="1" id="update_costs" <?= $isNew ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="update_costs">Kayıtlı ürünlerin maliyetini bu alış fiyatlarıyla güncelle
                            <span class="text-secondary">(otomatik fiyatlı ürünlerin satış fiyatı da güncellenir)</span></label>
                    </div>
                <?php endif ?>
                <dl class="totals">
                    <dt>Ara toplam (KDV hariç)</dt><dd id="t-sub">0,00 TL</dd>
                    <dt class="t-disc-row">İskonto</dt><dd class="t-disc-row" id="t-disc">0,00 TL</dd>
                    <dt>KDV</dt><dd id="t-vat">0,00 TL</dd>
                    <dt class="grand">Toplam</dt><dd class="grand" id="t-total">0,00 TL</dd>
                </dl>
            </div>
        </div>
    </div>

    <div id="amount-section" class="card mb-3<?= $mode === 'amount' ? '' : ' d-none' ?>">
        <div class="card-body">
            <label class="form-label" for="amount">Fatura toplamı (KDV dahil, TL) <span class="text-danger">*</span></label>
            <input class="form-control form-control-lg money-input<?= isset($errors['amount']) ? ' is-invalid' : '' ?>" id="amount" name="amount" value="<?= e($amount) ?>" inputmode="decimal" placeholder="0,00">
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <?= View::partial('partials/field', ['name' => 'description', 'label' => 'Açıklama', 'value' => $t['description'] ?? '', 'type' => 'textarea', 'rows' => 2, 'col' => 'mb-0',
                'attrs' => 'maxlength="500"']) ?>
        </div>
    </div>

    <div class="form-actions sticky-actions">
        <button class="btn btn-dark btn-lg"><?= $isNew ? ($isReturn ? 'İadeyi kaydet' : 'Alışı kaydet') : 'Kaydet' ?> <span id="btn-total"></span></button>
        <a href="<?= $supplier ? '/toptancilar/' . (int) $supplier['id'] : '/toptancilar' ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<?php if (!$isNew): ?>
    <form method="post" action="/toptanci-hareket/<?= (int) $t['id'] ?>/sil" class="mt-4" data-confirm="Bu kayıt silinsin mi? İşlem kayıtlara yazılır.">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-danger"><?= icon('trash') ?> Kaydı sil</button>
    </form>
<?php endif ?>

<?= View::partial('transactions/_line_template', ['vatRates' => $vatRates, 'units' => $units]) ?>

<div class="modal fade" id="customer-modal" tabindex="-1" aria-labelledby="customer-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="customer-quick-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="customer-modal-title">Yeni toptancı</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="qc-name">Firma adı <span class="text-danger">*</span></label>
                    <input class="form-control" id="qc-name" name="name" required maxlength="150">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="qc-phone">Telefon</label>
                    <input class="form-control" id="qc-phone" name="phone" type="tel" inputmode="tel">
                </div>
                <div class="alert alert-danger small d-none" id="qc-error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link text-secondary" data-bs-dismiss="modal">Vazgeç</button>
                <button class="btn btn-dark">Toptancıyı ekle</button>
            </div>
        </form>
    </div>
</div>

<?php if ($canQuickProduct): ?>
<div class="modal fade" id="product-modal" tabindex="-1" aria-labelledby="product-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="product-quick-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="product-modal-title">Yeni ürün</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="qp-name">Ürün adı <span class="text-danger">*</span></label>
                    <input class="form-control" id="qp-name" name="name" required maxlength="200">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="qp-barcode">Barkod</label>
                    <input class="form-control" id="qp-barcode" name="barcode" inputmode="numeric">
                </div>
                <div class="row g-2">
                    <div class="col-6 mb-3">
                        <label class="form-label" for="qp-cost">Alış fiyatı (KDV hariç)</label>
                        <input class="form-control" id="qp-cost" name="cost_price" inputmode="decimal" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label" for="qp-profit">Kâr %</label>
                        <input class="form-control" id="qp-profit" name="profit_rate" inputmode="decimal" value="<?= e(qty_format((float) setting('price.default_profit'))) ?>">
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label" for="qp-unit">Birim</label>
                        <select class="form-select" id="qp-unit" name="unit_id">
                            <?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e($u['name']) ?></option><?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label" for="qp-vat">KDV</label>
                        <select class="form-select" id="qp-vat" name="vat_rate_id">
                            <?php foreach ($vatRates as $v): ?><option value="<?= (int) $v['id'] ?>" <?= $v['is_default'] ? 'selected' : '' ?>>%<?= e(qty_format($v['rate'])) ?></option><?php endforeach ?>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="cost_currency" value="TRY">
                <input type="hidden" name="cost_includes_vat" value="0">
                <input type="hidden" name="price_mode" value="auto">
                <div class="form-text">Satış fiyatı kâr oranından hesaplanır. Ayrıntıları sonra ürün kartından düzenleyebilirsiniz.</div>
                <div class="alert alert-danger small d-none mt-2" id="qp-error"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-link text-secondary" data-bs-dismiss="modal">Vazgeç</button>
                <button class="btn btn-dark">Ekle ve satıra koy</button>
            </div>
        </form>
    </div>
</div>
<?php endif ?>

<?= View::partial('barcode/_scanner') ?>

<script>
window.SALE_FORM = {
    items: <?= json_encode(array_values($initItems), JSON_UNESCAPED_UNICODE) ?>,
    defaultVat: <?= json_encode($defaultVat) ?>,
    canNewCustomer: true,
    canQuickProduct: <?= $canQuickProduct ? 'true' : 'false' ?>,
    quickProductUrl: '/api/urun/hizli',
    partyLabel: 'toptancı',
    partySearchUrl: '/api/toptanci/ara',
    partyQuickUrl: '/api/toptanci/hizli',
    priceSource: 'cost',
    balanceLabel: 'Borcumuz'
};
</script>
<script src="<?= asset('js/sale-form.js') ?>"></script>
