<?php
use App\Services\SupplierLedger;

$isDebit = (float) $t['debit'] > 0;
$amount = $isDebit ? (float) $t['debit'] : (float) $t['credit'];
$editUrl = match ($t['type']) {
    'purchase', 'return' => '/alis/' . (int) $t['id'] . '/duzenle',
    'payment' => '/odeme/' . (int) $t['id'] . '/duzenle',
    default => null,
};
?>
<div class="form-narrow">
    <a href="/toptancilar/<?= (int) $s['id'] ?>" class="customer-pick mb-3 text-decoration-none">
        <span class="avatar-sm"><?= icon('truck') ?></span>
        <span class="info"><strong><?= e($s['name']) ?></strong><small>Toptancı kartına dön</small></span>
        <?= icon('chevron-right', 'ms-auto text-secondary') ?>
    </a>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-secondary small"><?= e(SupplierLedger::TYPES[$t['type']]) ?> · <?= e($t['doc_no']) ?></div>
                    <div class="trans-amount <?= $isDebit ? 'debt' : 'paid' ?>"><?= e(money($amount)) ?></div>
                </div>
                <?php if (can('suppliers.manage')): ?>
                    <?php if ($editUrl): ?>
                        <a href="<?= $editUrl ?>" class="btn btn-light btn-sm"><?= icon('pencil') ?> Düzenle</a>
                    <?php else: ?>
                        <form method="post" action="/toptanci-hareket/<?= (int) $t['id'] ?>/sil" data-confirm="Bu kayıt silinsin mi?">
                            <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><?= icon('trash') ?> Sil</button>
                        </form>
                    <?php endif ?>
                <?php endif ?>
            </div>
            <dl class="calc-table mt-3 mb-0">
                <dt>Tarih</dt><dd><?= e(date_tr($t['trans_date'])) ?></dd>
                <?php if ($t['invoice_no']): ?><dt>Fatura no</dt><dd><?= e($t['invoice_no']) ?></dd><?php endif ?>
                <?php if ($t['due_date']): ?><dt>Ödeme vadesi</dt><dd><?= e(date_tr($t['due_date'])) ?></dd><?php endif ?>
                <?php if ($t['payment_method']): ?><dt>Ödeme şekli</dt><dd><?= e(SupplierLedger::METHODS[$t['payment_method']]) ?></dd><?php endif ?>
                <?php if ($bank): ?><dt>Hesabımız</dt><dd><?= e($bank['bank_name']) ?> <small class="text-secondary"><?= e(format_iban($bank['iban'])) ?></small></dd><?php endif ?>
                <?php if ($t['card_name']): ?><dt>Kart</dt><dd><?= e($t['card_name']) ?></dd><?php endif ?>
                <?php if ($t['doc_number']): ?><dt><?= $t['payment_method'] === 'note' ? 'Senet no' : 'Çek no' ?></dt><dd><?= e($t['doc_number']) ?></dd><?php endif ?>
                <?php if ($t['doc_bank']): ?><dt>Çek bankası</dt><dd><?= e($t['doc_bank']) ?></dd><?php endif ?>
                <?php if ($t['doc_due_date']): ?><dt>Çek/senet vadesi</dt><dd><?= e(date_tr($t['doc_due_date'])) ?></dd><?php endif ?>
                <?php if ($t['type'] !== 'payment' && $t['entry_mode'] === 'items'): ?>
                    <dt>Fiyatlar</dt><dd><?= $t['prices_include_vat'] ? 'KDV dahil girildi' : 'KDV hariç girildi' ?></dd>
                <?php endif ?>
                <?php if (!empty($cheque)): ?><dt><?= $cheque['kind'] === 'note' ? 'Senet' : 'Çek' ?></dt><dd><?php if (can('cheques.view')): ?><a href="/cekler/<?= (int) $cheque['id'] ?>"><?= e(\App\Services\Cheques::label($cheque)) ?></a><?php else: ?><?= e(\App\Services\Cheques::label($cheque)) ?><?php endif ?> · vade <?= e(date_tr($cheque['due_date'])) ?> · <span class="badge <?= \App\Services\Cheques::BADGES[$cheque['status']] ?>"><?= e(\App\Services\Cheques::STATUSES[$cheque['status']]) ?></span></dd><?php endif ?>
                <?php if ($t['description']): ?><dt>Açıklama</dt><dd><?= nl2br(e($t['description'])) ?></dd><?php endif ?>
                <dt>Kaydeden</dt><dd><?= e($user ?: '—') ?> · <?= e(date_tr($t['created_at'], true)) ?></dd>
            </dl>
        </div>
    </div>

    <?php if ($items): ?>
        <div class="card">
            <div class="card-header">Ürünler</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Ürün</th><th class="text-end">Miktar</th><th class="text-end">Birim fiyat</th><th class="text-end">Tutar</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td>
                                    <?php if ($it['product_id'] && can('products.view')): ?><a href="/urunler/<?= (int) $it['product_id'] ?>"><?= e($it['name']) ?></a><?php else: ?><?= e($it['name']) ?><?php endif ?>
                                    <small class="d-block text-secondary">KDV %<?= e(qty_format($it['vat_rate'])) ?><?= (float) $it['discount_rate'] > 0 ? ' · İsk. %' . e(qty_format($it['discount_rate'])) : '' ?></small>
                                </td>
                                <td class="text-end text-nowrap"><?= e(qty_format($it['quantity'])) ?> <?= e($it['unit'] ?? '') ?></td>
                                <td class="text-end text-nowrap"><?= e(money($it['unit_price'])) ?></td>
                                <td class="text-end text-nowrap fw-semibold"><?= e(money($it['line_total'])) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                <dl class="totals">
                    <dt>Ara toplam (KDV hariç)</dt><dd><?= e(money($t['subtotal'])) ?></dd>
                    <?php if ((float) $t['discount_total'] > 0): ?><dt>İskonto</dt><dd>−<?= e(money($t['discount_total'])) ?></dd><?php endif ?>
                    <dt>KDV</dt><dd><?= e(money($t['vat_total'])) ?></dd>
                    <dt class="grand">Toplam</dt><dd class="grand"><?= e(money($amount)) ?></dd>
                </dl>
            </div>
        </div>
    <?php endif ?>
</div>
