<?php
use App\Core\View;

$canDiscount = can('sales.discount');
$canCredit = can('credit.add') && can('customers.view');
?>
<div class="pos">
    <div class="pos-main">
        <div class="d-flex gap-2 autocomplete mb-3">
            <div class="search-box flex-grow-1">
                <?= icon('upc-scan') ?>
                <input type="search" class="form-control form-control-lg" id="pos-q" placeholder="Barkod okutun veya ürün adı yazın" enterkeyhint="search" autocomplete="off" autofocus>
            </div>
            <button type="button" class="btn btn-light" id="pos-scan" title="Kamera ile barkod oku"><?= icon('camera') ?></button>
            <button type="button" class="btn btn-light" id="pos-free" title="Listede olmayan kalem"><?= icon('plus-lg') ?><span class="d-none d-md-inline">Serbest</span></button>
            <div class="ac-list d-none" id="pos-results" role="listbox"></div>
        </div>

        <?php if ($favorites): ?>
            <div class="pos-favs" id="pos-favs">
                <?php foreach ($favorites as $i => $f): ?>
                    <button type="button" class="pos-fav" data-i="<?= $i ?>">
                        <span class="ph"><?php if ($f['thumb']): ?><img src="<?= e($f['thumb']) ?>" alt="" loading="lazy"><?php else: ?><?= icon('box-seam') ?><?php endif ?></span>
                        <span class="n"><?= e($f['name']) ?></span>
                        <span class="p"><?= e(money($f['sale_price'])) ?></span>
                    </button>
                <?php endforeach ?>
            </div>
        <?php else: ?>
            <p class="small text-secondary">Sık satılan ürünleri ürün kartında "Sık kullanılan" işaretlerseniz burada tek dokunuşla eklenir.</p>
        <?php endif ?>

        <div class="pos-today small text-secondary mt-3">
            Bugün <?= (int) $today['n'] ?> satış · <?= e(money($today['total'])) ?>
            <a href="/satislar" class="ms-2">Satışlar</a>
            <span class="d-none d-lg-inline ms-3">Kısayollar: F2 arama · F8 nakit · F9 kart · <kbd>3*</kbd> barkod = 3 adet</span>
        </div>
    </div>

    <aside class="pos-cart card" id="pos-cart-anchor">
        <div class="card-header d-flex align-items-center">
            <span>Sepet <span class="text-secondary fw-normal" id="pos-count"></span></span>
            <button type="button" class="btn btn-sm btn-link text-danger ms-auto p-0" id="pos-clear">Sepeti boşalt</button>
        </div>
        <div class="pos-lines" id="pos-lines"></div>
        <div class="pos-empty text-secondary small" id="pos-empty">Sepet boş. Barkod okutun veya ürün seçin.</div>

        <div class="pos-bottom">
            <?php if ($canCredit): ?>
                <div class="pos-cust">
                    <div id="pos-cust-selected" class="customer-pick d-none">
                        <span class="avatar-sm" id="pos-cust-avatar"></span>
                        <span class="info"><strong id="pos-cust-name"></strong><small id="pos-cust-meta"></small></span>
                        <button type="button" class="btn btn-sm btn-light ms-auto" id="pos-cust-clear" aria-label="Müşteriyi kaldır"><?= icon('x-lg') ?></button>
                    </div>
                    <div id="pos-cust-search" class="autocomplete">
                        <div class="search-box">
                            <?= icon('person') ?>
                            <input type="search" class="form-control form-control-sm" id="pos-cust-q" placeholder="Müşteri (veresiye için)" autocomplete="off">
                        </div>
                        <div class="ac-list d-none" id="pos-cust-results" role="listbox"></div>
                    </div>
                </div>
            <?php endif ?>

            <dl class="totals pos-totals mb-0">
                <dt class="pos-disc-row d-none">Ara toplam</dt><dd class="pos-disc-row d-none" id="pos-gross">0,00 TL</dd>
                <dt class="pos-disc-row d-none">İndirim</dt><dd class="pos-disc-row d-none" id="pos-disc">0,00 TL</dd>
                <dt class="grand">Toplam</dt><dd class="grand" id="pos-total">0,00 TL</dd>
            </dl>
            <?php if ($canDiscount): ?>
                <div class="input-group input-group-sm mt-2">
                    <span class="input-group-text">İndirimli toplam</span>
                    <input class="form-control" id="pos-target" inputmode="decimal" placeholder="Örn: yuvarlamak için">
                    <button type="button" class="btn btn-light" id="pos-target-clear" title="İndirimi kaldır"><?= icon('x-lg') ?></button>
                </div>
            <?php endif ?>

            <div class="pos-pay mt-3">
                <button type="button" class="btn btn-dark btn-lg" data-pay="cash"><?= icon('cash') ?> Nakit</button>
                <button type="button" class="btn btn-dark btn-lg" data-pay="card"><?= icon('credit-card') ?> Kart</button>
                <button type="button" class="btn btn-light" data-pay="transfer">Havale</button>
                <?php if ($canCredit): ?><button type="button" class="btn btn-light" data-pay="credit">Veresiye</button><?php endif ?>
                <button type="button" class="btn btn-light" data-pay="split">Parçalı</button>
            </div>
        </div>
    </aside>
</div>

<!-- Mobilde sepete in -->
<a href="#pos-cart-anchor" class="pos-mobile-bar d-lg-none" id="pos-mobile-bar">
    <span><span id="pos-m-count">0</span> ürün</span>
    <strong id="pos-m-total">0,00 TL</strong>
    <span class="btn btn-sm btn-light">Ödeme</span>
</a>

<template id="pos-line-tpl">
    <div class="pos-line">
        <div class="pos-line-main">
            <input class="form-control form-control-sm pos-name" data-f="name" placeholder="Kalem adı" maxlength="200" aria-label="Kalem adı">
            <span class="pos-name-text"></span>
            <small class="text-secondary pos-meta"></small>
        </div>
        <div class="pos-line-ctrl">
            <div class="pos-qty">
                <button type="button" class="btn btn-light btn-sm" data-act="dec" aria-label="Azalt">−</button>
                <input class="form-control form-control-sm text-center" data-f="quantity" inputmode="decimal" aria-label="Miktar">
                <button type="button" class="btn btn-light btn-sm" data-act="inc" aria-label="Artır">+</button>
            </div>
            <input class="form-control form-control-sm text-end pos-price" data-f="unit_price" inputmode="decimal" aria-label="Birim fiyat">
            <strong class="pos-line-total"></strong>
            <button type="button" class="btn btn-link btn-sm text-danger p-0" data-act="del" aria-label="Kaldır"><?= icon('x-lg') ?></button>
        </div>
    </div>
</template>

<div class="modal fade" id="pay-cash-modal" tabindex="-1" aria-labelledby="pay-cash-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form class="modal-content" id="pay-cash-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="pay-cash-title">Nakit ödeme · <span id="pc-total"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="pc-received">Alınan para</label>
                <input class="form-control form-control-lg text-end" id="pc-received" inputmode="decimal" autocomplete="off">
                <div class="d-flex flex-wrap gap-1 mt-2" id="pc-quick"></div>
                <div class="pos-change mt-3">Para üstü <strong id="pc-change">0,00 TL</strong></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-dark w-100 btn-lg">Satışı tamamla</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="pay-split-modal" tabindex="-1" aria-labelledby="pay-split-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <form class="modal-content" id="pay-split-form">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="pay-split-title">Parçalı ödeme · <span id="ps-total"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Kapat"></button>
            </div>
            <div class="modal-body">
                <?php foreach (['cash' => 'Nakit', 'card' => 'Kredi kartı', 'transfer' => 'Havale / EFT'] as $k => $l): ?>
                    <div class="input-group mb-2">
                        <span class="input-group-text" style="width: 110px"><?= $l ?></span>
                        <input class="form-control text-end ps-amt" id="ps-<?= $k ?>" data-k="<?= $k ?>" inputmode="decimal" autocomplete="off">
                        <button type="button" class="btn btn-light ps-rest" data-k="<?= $k ?>" title="Kalanı buraya yaz">Kalan</button>
                    </div>
                <?php endforeach ?>
                <div class="small mt-2" id="ps-info"></div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-dark w-100 btn-lg">Satışı tamamla</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="pay-done-modal" tabindex="-1" aria-labelledby="pay-done-title" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content text-center">
            <div class="modal-body py-4">
                <div class="pos-done-icon"><?= icon('check2-circle') ?></div>
                <h2 class="fs-5 mb-1" id="pay-done-title">Satış tamamlandı</h2>
                <div class="text-secondary small" id="pd-no"></div>
                <div class="fs-3 fw-semibold font-tabular mt-2" id="pd-total"></div>
                <div class="pos-change mt-2 d-none" id="pd-change-row">Para üstü <strong id="pd-change"></strong></div>
                <div class="small text-secondary mt-1 d-none" id="pd-credit"></div>
            </div>
            <div class="modal-footer d-grid gap-2">
                <a href="#" class="btn btn-light" id="pd-print" target="_blank"><?= icon('printer') ?> Fiş yazdır</a>
                <button type="button" class="btn btn-dark btn-lg" id="pd-new" data-bs-dismiss="modal">Yeni satış (Enter)</button>
            </div>
        </div>
    </div>
</div>

<?= View::partial('barcode/_scanner') ?>

<?php $canQuickCustomer = $canCredit && can('customers.manage'); ?>
<?php if ($canQuickCustomer): ?><?= View::partial('customers/_quick_modal') ?><?php endif ?>

<script>
window.POS = {
    favorites: <?= json_encode($favorites, JSON_UNESCAPED_UNICODE) ?>,
    canDiscount: <?= $canDiscount ? 'true' : 'false' ?>,
    safeRetry: <?= \App\Core\DB::columnExists('sales', 'client_key') ? 'true' : 'false' ?>,
    canCredit: <?= $canCredit ? 'true' : 'false' ?>,
    canQuickCustomer: <?= $canQuickCustomer ? 'true' : 'false' ?>,
};
</script>
<script src="<?= asset('js/pos.js') ?>"></script>
