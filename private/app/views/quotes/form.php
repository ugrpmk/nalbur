<?php
use App\Core\View;

$isNew = empty($q['id']);
$errors = $_SESSION['_errors'] ?? [];
$incVat = isset($_SESSION['_old']) ? !empty($_SESSION['_old']['prices_include_vat']) : (bool) $q['prices_include_vat'];
$showBanks = isset($_SESSION['_old']) ? !empty($_SESSION['_old']['show_banks']) : (bool) $q['show_banks'];
$selBanks = old('bank_ids', $q['bank_ids'] ? explode(',', (string) $q['bank_ids']) : null);
$initItems = old('items', null);
if (!is_array($initItems)) {
    $initItems = array_map(fn ($i) => [
        'product_id' => $i['product_id'], 'name' => $i['name'], 'quantity' => (float) $i['quantity'], 'unit' => $i['unit'],
        'unit_price' => (float) $i['unit_price'], 'vat_rate' => (float) $i['vat_rate'], 'discount_rate' => (float) $i['discount_rate'],
    ], $items);
}
$defaultVat = 20.0;
foreach ($vatRates as $v) {
    if ($v['is_default']) {
        $defaultVat = (float) $v['rate'];
    }
}
$canQuickProduct = can('products.manage');
$inv = fn (string $k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<form method="post" action="<?= $isNew ? '/teklifler' : '/teklifler/' . (int) $q['id'] ?>" id="sale-form" class="sale-form" data-loading="Kaydediliyor..." autocomplete="off">
    <?= csrf_field() ?>

    <div class="card mb-3">
        <div class="card-header">Kime</div>
        <div class="card-body">
            <?php if (can('customers.view')): ?>
                <input type="hidden" name="customer_id" id="customer_id" value="<?= e(old('customer_id', $customer['id'] ?? '')) ?>">
                <div id="customer-selected" class="customer-pick mb-3<?= $customer ? '' : ' d-none' ?>">
                    <span class="avatar-sm" id="cs-avatar"><?= e(mb_strtoupper(mb_substr($customer['name'] ?? '', 0, 1))) ?></span>
                    <span class="info">
                        <strong id="cs-name"><?= e($customer['name'] ?? '') ?></strong>
                        <small id="cs-meta"><?= $customer ? 'Kayıtlı müşteri · bakiye ' . e(money($customer['balance'])) : '' ?></small>
                    </span>
                    <button type="button" class="btn btn-sm btn-light ms-auto" id="cs-change">Değiştir</button>
                </div>
                <div id="customer-search" class="autocomplete mb-3<?= $customer ? ' d-none' : '' ?>">
                    <div class="search-box">
                        <?= icon('search') ?>
                        <input type="search" class="form-control" id="customer-q" placeholder="Kayıtlı müşteri ara (isteğe bağlı)">
                    </div>
                    <div class="ac-list d-none" id="customer-results" role="listbox"></div>
                </div>
            <?php else: ?>
                <input type="hidden" name="customer_id" id="customer_id" value="">
            <?php endif ?>
            <div class="row g-2">
                <div class="col-md-6">
                    <label class="form-label" for="customer_name">Kişi / firma adı <span class="text-danger">*</span></label>
                    <input class="form-control<?= $inv('customer_name') ?>" id="customer_name" name="customer_name" value="<?= e(old('customer_name', $q['customer_name'])) ?>" maxlength="150">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="customer_phone">Telefon</label>
                    <input class="form-control" id="customer_phone" name="customer_phone" type="tel" inputmode="tel" value="<?= e(old('customer_phone', $q['customer_phone'])) ?>" maxlength="30">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="customer_email">E-posta</label>
                    <input class="form-control" id="customer_email" name="customer_email" type="email" value="<?= e(old('customer_email', $q['customer_email'])) ?>" maxlength="150">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="customer_address">Adres</label>
                    <input class="form-control" id="customer_address" name="customer_address" value="<?= e(old('customer_address', $q['customer_address'])) ?>" maxlength="300">
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-md-6">
                    <label class="form-label" for="subject">Konu <small class="text-secondary">(isteğe bağlı)</small></label>
                    <input class="form-control" id="subject" name="subject" value="<?= e(old('subject', $q['subject'])) ?>" maxlength="200" placeholder="Örn: Banyo tesisatı malzemeleri">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="quote_date">Teklif tarihi</label>
                    <input type="date" class="form-control" id="quote_date" name="quote_date" value="<?= e(old('quote_date', $q['quote_date'])) ?>">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="valid_until">Geçerlilik</label>
                    <input type="date" class="form-control<?= $inv('valid_until') ?>" id="valid_until" name="valid_until" value="<?= e(old('valid_until', $q['valid_until'])) ?>">
                </div>
            </div>
        </div>
    </div>

    <!-- Ortak satır betiği için (teklifte yalnız ürünlerle giriş) -->
    <div class="d-none">
        <input type="radio" name="entry_mode" id="mode-items" value="items" checked>
        <input type="radio" name="entry_mode" id="mode-amount" value="amount">
        <div id="amount-section"><input id="amount" value=""></div>
    </div>

    <div id="items-section">
        <div class="card mb-3">
            <div class="card-header d-flex flex-wrap align-items-center gap-2">
                <span>Kalemler</span>
                <div class="form-check form-switch ms-auto mb-0">
                    <input class="form-check-input" type="checkbox" role="switch" name="prices_include_vat" value="1" id="inc-vat" <?= $incVat ? 'checked' : '' ?>>
                    <label class="form-check-label small" for="inc-vat">Girilen fiyatlar KDV dahil</label>
                </div>
            </div>
            <div class="card-body pb-2">
                <div class="d-flex gap-2 autocomplete">
                    <div class="search-box flex-grow-1">
                        <?= icon('search') ?>
                        <input type="search" class="form-control<?= $inv('items') ?>" id="product-q" placeholder="Ürün adı veya barkod" enterkeyhint="search">
                    </div>
                    <button type="button" class="btn btn-light" id="scan-btn" title="Kamera ile barkod oku"><?= icon('upc-scan') ?></button>
                    <button type="button" class="btn btn-light" id="free-line-btn" title="Listede olmayan bir kalem ekle"><?= icon('plus-lg') ?><span class="d-none d-md-inline">Serbest satır</span></button>
                    <div class="ac-list d-none" id="product-results" role="listbox"></div>
                </div>
                <?php if (isset($errors['items'])): ?><div class="text-danger small mt-1"><?= e($errors['items']) ?></div><?php endif ?>
            </div>
            <div class="table-responsive">
                <table class="table lines-table align-middle">
                    <thead>
                        <tr>
                            <th>Ürün / hizmet</th>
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
            <div class="empty-lines text-secondary small px-3 pb-3" id="no-lines">Ürün arayın, barkod okutun veya serbest satır ekleyin (işçilik, nakliye gibi).</div>
            <div class="card-footer">
                <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                    <div class="input-group input-group-sm w-auto">
                        <span class="input-group-text">Tüm satırlara iskonto %</span>
                        <input class="form-control" id="all-disc" inputmode="decimal" style="max-width:80px" placeholder="0">
                        <button type="button" class="btn btn-light" id="all-disc-btn">Uygula</button>
                    </div>
                </div>
                <dl class="totals">
                    <dt>Ara toplam (KDV hariç)</dt><dd id="t-sub">0,00 TL</dd>
                    <dt class="t-disc-row">İskonto</dt><dd class="t-disc-row" id="t-disc">0,00 TL</dd>
                    <dt>KDV</dt><dd id="t-vat">0,00 TL</dd>
                    <dt class="grand">Toplam</dt><dd class="grand" id="t-total">0,00 TL</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">Belge</div>
        <div class="card-body">
            <?php $sv = isset($_SESSION['_old']) ? !empty($_SESSION['_old']['show_vat']) : !empty($q['show_vat']); ?>
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" name="show_vat" value="1" id="show_vat" <?= $sv ? 'checked' : '' ?>>
                <label class="form-check-label" for="show_vat">KDV teklifte ayrıca gösterilsin <small class="text-secondary">(kapalıyken fiyatlar KDV dahil yazılır, KDV dökümü çıkmaz)</small></label>
            </div>
            <div id="vat-display" class="ps-4<?= $sv ? '' : ' d-none' ?>">
            <label class="form-label">Teklifte birim fiyatlar</label>
            <div class="method-grid two mb-3">
                <?php $dv = old('display_vat', $q['display_vat']); ?>
                <input type="radio" class="btn-check" name="display_vat" id="dv-incl" value="incl" <?= $dv !== 'excl' ? 'checked' : '' ?>>
                <label class="btn btn-outline-dark" for="dv-incl">KDV dahil gösterilsin</label>
                <input type="radio" class="btn-check" name="display_vat" id="dv-excl" value="excl" <?= $dv === 'excl' ? 'checked' : '' ?>>
                <label class="btn btn-outline-dark" for="dv-excl">KDV hariç gösterilsin</label>
            </div>
            </div>
            <?= View::partial('partials/field', ['name' => 'notes', 'label' => 'Şartlar ve notlar', 'type' => 'textarea', 'rows' => 4, 'value' => $q['notes'] ?? '', 'attrs' => 'maxlength="3000"']) ?>
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" role="switch" name="show_banks" value="1" id="show_banks" <?= $showBanks ? 'checked' : '' ?>>
                <label class="form-check-label" for="show_banks">Banka hesap bilgileri (IBAN) teklifte yer alsın</label>
            </div>
            <?php if ($banks): ?>
                <div id="bank-pick" class="ps-4<?= $showBanks ? '' : ' d-none' ?>">
                    <?php foreach ($banks as $b):
                        $checked = $selBanks === null ? (bool) $b['show_on_documents'] : in_array((string) $b['id'], array_map('strval', (array) $selBanks), true); ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="bank_ids[]" value="<?= (int) $b['id'] ?>" id="bk-<?= (int) $b['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                            <label class="form-check-label small" for="bk-<?= (int) $b['id'] ?>"><?= e($b['bank_name']) ?> · <?= e(format_iban($b['iban'])) ?></label>
                        </div>
                    <?php endforeach ?>
                    <div class="form-text">Hiçbiri seçilmezse belgelerde gösterilen varsayılan hesaplar kullanılır.</div>
                </div>
            <?php else: ?>
                <div class="form-text ps-4">Kayıtlı banka hesabı yok. <a href="/ayarlar/liste/banka">Ayarlar → Banka hesapları</a></div>
            <?php endif ?>
        </div>
    </div>

    <div class="form-actions sticky-actions">
        <button class="btn btn-dark btn-lg"><?= $isNew ? 'Teklifi kaydet' : 'Kaydet' ?> <span id="btn-total"></span></button>
        <a href="<?= $isNew ? '/teklifler' : '/teklifler/' . (int) $q['id'] ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<?= View::partial('transactions/_line_template', ['vatRates' => $vatRates, 'units' => $units]) ?>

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
                    <input class="form-control" id="qp-barcode" name="barcode" inputmode="numeric">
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
    canNewCustomer: false,
    partyOptional: true,
    canQuickProduct: <?= $canQuickProduct ? 'true' : 'false' ?>,
    quickProductUrl: '/api/urun/hizli',
    onPick(c) {
        const set = (id, v) => { const el = document.getElementById(id); if (el && v) el.value = v; };
        document.getElementById('customer_name').value = c.name || '';
        set('customer_phone', c.phone);
        document.getElementById('cs-meta').textContent = 'Kayıtlı müşteri';
    },
};
document.addEventListener('DOMContentLoaded', () => {
    const sb = document.getElementById('show_banks');
    sb.addEventListener('change', () => document.getElementById('bank-pick')?.classList.toggle('d-none', !sb.checked));
    const sv = document.getElementById('show_vat');
    sv.addEventListener('change', () => document.getElementById('vat-display').classList.toggle('d-none', !sv.checked));
    document.getElementById('all-disc-btn').addEventListener('click', () => {
        const v = document.getElementById('all-disc').value.trim() || '0';
        document.querySelectorAll('#lines [data-f=discount_rate]').forEach((el) => {
            el.value = v;
            el.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
});
</script>
<script src="<?= asset('js/sale-form.js') ?>"></script>
