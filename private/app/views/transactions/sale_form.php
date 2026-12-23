<?php
use App\Core\View;

$isNew = empty($t['id']);
$isReturn = ($t['type'] ?? 'sale') === 'return';
$base = $isReturn ? '/iade' : '/veresiye';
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
$amount = old('amount', $t['entry_mode'] === 'amount' && !$isNew ? number_format((float) ($isReturn ? $t['credit'] : $t['debit']), 2, ',', '.') : '');
$defaultVat = 20.0;
foreach ($vatRates as $v) {
    if ($v['is_default']) {
        $defaultVat = (float) $v['rate'];
    }
}
$canQuickProduct = can('products.manage') || can('credit.add');
?>
<?php if ($isReturn): ?>
    <div class="alert alert-info small">Müşterinin geri getirdiği ürünleri girin. Tutar müşterinin veresiye borcundan düşülür, stok takibi olan ürünler stoğa eklenir. Satış fişiyle yapılmış alışverişlerde iadeyi <strong>Satışlar</strong> sayfasından fiş üzerinden alın.</div>
<?php endif ?>
<form method="post" action="<?= $isNew ? $base : $base . '/' . (int) $t['id'] ?>" id="sale-form" class="sale-form" data-loading="Kaydediliyor..." autocomplete="off">
    <?= csrf_field() ?>

    <div class="card mb-3">
        <div class="card-body">
            <label class="form-label">Müşteri <span class="text-danger">*</span></label>
            <input type="hidden" name="customer_id" id="customer_id" value="<?= e(old('customer_id', $customer['id'] ?? '')) ?>">
            <div id="customer-selected" class="customer-pick<?= $customer ? '' : ' d-none' ?>">
                <span class="avatar-sm" id="cs-avatar"><?= e(mb_strtoupper(mb_substr($customer['name'] ?? '', 0, 1))) ?></span>
                <span class="info">
                    <strong id="cs-name"><?= e($customer['name'] ?? '') ?></strong>
                    <small id="cs-meta"><?= $customer ? 'Bakiye: ' . e(money($customer['balance'])) : '' ?></small>
                </span>
                <?php if ($isNew && !$isReturn): ?>
                    <button type="button" class="btn btn-sm btn-light ms-auto" id="cs-change">Değiştir</button>
                <?php endif ?>
            </div>
            <div id="customer-search" class="autocomplete<?= $customer ? ' d-none' : '' ?>">
                <div class="search-box">
                    <?= icon('search') ?>
                    <input type="search" class="form-control<?= isset($errors['customer_id']) ? ' is-invalid' : '' ?>" id="customer-q" placeholder="Müşteri adı veya telefon" <?= $customer ? '' : 'autofocus' ?>>
                </div>
                <div class="ac-list d-none" id="customer-results" role="listbox"></div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-6 col-md-3">
                    <label class="form-label" for="trans_date">Tarih</label>
                    <input type="date" class="form-control" id="trans_date" name="trans_date" value="<?= e(old('trans_date', $t['trans_date'])) ?>" max="<?= date('Y-m-d') ?>">
                </div>
                <?php if (!$isReturn): ?>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="due_date">Vade <small class="text-secondary">(isteğe bağlı)</small></label>
                    <input type="date" class="form-control" id="due_date" name="due_date" value="<?= e(old('due_date', $t['due_date'] ?? '')) ?>">
                </div>
                <?php endif ?>
                <div class="col-md-6 d-flex align-items-end gap-2 flex-wrap">
                    <div class="btn-group" role="group" aria-label="Giriş şekli">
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
                        <input type="search" class="form-control" id="product-q" placeholder="Ürün adı veya barkod (okuyucu ile okutabilirsiniz)" enterkeyhint="search">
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
                            <th>Ürün</th>
                            <th class="w-qty">Miktar</th>
                            <th class="w-price">Birim fiyat</th>
                            <th class="w-vat">KDV</th>
                            <th class="w-disc">İsk. %</th>
                            <th class="w-total text-end">Tutar</th>
                            <th class="w-x"></th>
                        </tr>
                    </thead>
                    <tbody id="lines"></tbody>
                </table>
            </div>
            <div class="empty-lines text-secondary small px-3 pb-3" id="no-lines">Ürün arayın, barkod okutun veya serbest satır ekleyin.</div>
            <div class="card-footer">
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
            <label class="form-label" for="amount">Tutar (TL) <span class="text-danger">*</span></label>
            <input class="form-control form-control-lg money-input<?= isset($errors['amount']) ? ' is-invalid' : '' ?>" id="amount" name="amount" value="<?= e($amount) ?>" inputmode="decimal" placeholder="0,00">
            <div class="form-text"><?= $isReturn ? 'Ürün ayrıntısı girmeden sadece toplam tutar hesaptan düşülür.' : 'Ürün ayrıntısı girmeden sadece toplam borç yazılır.' ?></div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <?= View::partial('partials/field', ['name' => 'description', 'label' => 'Açıklama', 'value' => $t['description'] ?? '', 'type' => 'textarea', 'rows' => 2,
                'attrs' => 'maxlength="500" placeholder="' . ($isReturn ? 'Örn: Fazla alınan 2 torba çimento geri getirildi' : 'Örn: Banyo tadilatı malzemesi, oğlu aldı') . '"']) ?>
        </div>
    </div>

    <div class="form-actions sticky-actions">
        <button class="btn btn-dark btn-lg"><?= $isReturn ? 'İadeyi kaydet' : ($isNew ? 'Veresiyeyi kaydet' : 'Kaydet') ?> <span id="btn-total"></span></button>
        <a href="<?= $customer ? '/musteriler/' . (int) $customer['id'] : '/musteriler' ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<?php if (!$isNew && can('credit.edit') && (!$isReturn || can('sales.return'))): ?>
    <form method="post" action="/hareket/<?= (int) $t['id'] ?>/sil" class="mt-4" data-confirm="Bu <?= $isReturn ? 'iade' : 'veresiye' ?> kaydı silinsin mi? Bu işlem kayıtlara yazılır.">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-danger"><?= icon('trash') ?> Kaydı sil</button>
    </form>
<?php endif ?>

<?= View::partial('transactions/_line_template', ['vatRates' => $vatRates, 'units' => $units]) ?>

<?php if (can('customers.manage')): ?>
<?= View::partial('customers/_quick_modal') ?>
<?php endif ?>

<?php if ($canQuickProduct): ?>
<div class="modal fade" id="product-modal" tabindex="-1" aria-labelledby="product-modal-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="product-quick-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="product-modal-title">Hızlı ürün ekle</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="qp-name">Ürün adı <span class="text-danger">*</span></label>
                    <input class="form-control" id="qp-name" name="name" required maxlength="200">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="qp-barcode">Barkod</label>
                    <input class="form-control" id="qp-barcode" name="barcode" inputmode="numeric" placeholder="Boş bırakılırsa barkodsuz kaydedilir">
                </div>
                <div class="row g-2">
                    <div class="col-6 mb-3">
                        <label class="form-label" for="qp-price">Satış fiyatı (KDV dahil)</label>
                        <input class="form-control" id="qp-price" name="sale_price" inputmode="decimal" required>
                    </div>
                    <div class="col-3 mb-3">
                        <label class="form-label" for="qp-unit">Birim</label>
                        <select class="form-select" id="qp-unit" name="unit_id">
                            <?php foreach ($units as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e($u['short_name']) ?></option><?php endforeach ?>
                        </select>
                    </div>
                    <div class="col-3 mb-3">
                        <label class="form-label" for="qp-vat">KDV</label>
                        <select class="form-select" id="qp-vat" name="vat_rate_id">
                            <?php foreach ($vatRates as $v): ?><option value="<?= (int) $v['id'] ?>" <?= $v['is_default'] ? 'selected' : '' ?>>%<?= e(rtrim(rtrim($v['rate'], '0'), '.')) ?></option><?php endforeach ?>
                        </select>
                    </div>
                </div>
                <input type="hidden" name="price_mode" value="manual">
                <div class="form-text">Maliyet ve diğer bilgileri sonra ürün kartından tamamlayabilirsiniz.</div>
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
    canNewCustomer: <?= can('customers.manage') ? 'true' : 'false' ?>,
    canQuickProduct: <?= $canQuickProduct ? 'true' : 'false' ?>,
    quickProductUrl: <?= json_encode(can('products.manage') ? '/api/urun/hizli' : '/api/veresiye/urun') ?>
};
</script>
<script src="<?= asset('js/sale-form.js') ?>"></script>
