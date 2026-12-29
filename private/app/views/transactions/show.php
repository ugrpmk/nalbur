<?php
use App\Services\Ledger;

$isDebit = (float) $t['debit'] > 0;
$amount = $isDebit ? (float) $t['debit'] : (float) $t['credit'];
$editUrl = match ($t['type']) {
    'sale' => '/veresiye/' . (int) $t['id'] . '/duzenle',
    'payment' => '/tahsilat/' . (int) $t['id'] . '/duzenle',
    'return' => $t['reference_type'] ? null : '/iade/' . (int) $t['id'] . '/duzenle',
    default => null,
};
?>
<div class="form-narrow">
    <a href="/musteriler/<?= (int) $c['id'] ?>" class="customer-pick mb-3 text-decoration-none">
        <span class="avatar-sm"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
        <span class="info"><strong><?= e($c['name']) ?></strong><small>Müşteri kartına dön</small></span>
        <?= icon('chevron-right', 'ms-auto text-secondary') ?>
    </a>

    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="text-secondary small"><?= e(Ledger::TYPES[$t['type']]) ?> · <?= e($t['doc_no']) ?></div>
                    <div class="trans-amount <?= $isDebit ? 'debt' : 'paid' ?>"><?= e(money($amount)) ?></div>
                </div>
                <?php if ($t['reference_type'] === 'sale_return' && ($saleId = \App\Core\DB::value('SELECT sale_id FROM sale_returns WHERE id = ?', [$t['reference_id']]))): ?>
                    <a href="/satislar/<?= (int) $saleId ?>" class="btn btn-light btn-sm">Satış fişine git</a>
                <?php elseif (!empty($posSale)): ?>
                    <div class="d-flex flex-column gap-2">
                        <?php if (can('sales.history') || can('sales.return')): ?><a href="/satislar/<?= (int) $posSale['id'] ?>" class="btn btn-light btn-sm">Satış fişine git</a><?php endif ?>
                        <?php if ($t['type'] === 'sale' && can('credit.edit')): ?><a href="<?= $editUrl ?>" class="btn btn-light btn-sm"><?= icon('pencil') ?> Vade / açıklama</a><?php endif ?>
                    </div>
                <?php elseif ($editUrl && can('credit.edit') && ($t['type'] !== 'return' || can('sales.return'))): ?>
                    <a href="<?= $editUrl ?>" class="btn btn-light btn-sm"><?= icon('pencil') ?> Düzenle</a>
                <?php elseif (can('credit.edit')): ?>
                    <form method="post" action="/hareket/<?= (int) $t['id'] ?>/sil" data-confirm="Bu kayıt silinsin mi?">
                        <?= csrf_field() ?><button class="btn btn-sm btn-outline-danger"><?= icon('trash') ?> Sil</button>
                    </form>
                <?php endif ?>
            </div>
            <dl class="calc-table mt-3 mb-0">
                <dt>Tarih</dt><dd><?= e(date_tr($t['trans_date'])) ?></dd>
                <?php if ($t['due_date']): ?><dt>Vade</dt><dd><?= e(date_tr($t['due_date'])) ?></dd><?php endif ?>
                <?php if ($t['payment_method']): ?><dt>Ödeme şekli</dt><dd><?= e(Ledger::METHODS[$t['payment_method']] ?? '') ?></dd><?php endif ?>
                <?php if (in_array($t['type'], ['sale', 'return'], true) && $t['entry_mode'] === 'items' && $t['reference_type'] !== 'sale_return'): ?>
                    <dt>Fiyatlar</dt><dd><?= $t['prices_include_vat'] ? 'KDV dahil girildi' : 'KDV hariç girildi' ?></dd>
                <?php endif ?>
                <?php if (!empty($cheque)): ?><dt><?= $cheque['kind'] === 'note' ? 'Senet' : 'Çek' ?></dt><dd><?php if (can('cheques.view')): ?><a href="/cekler/<?= (int) $cheque['id'] ?>"><?= e(\App\Services\Cheques::label($cheque)) ?></a><?php else: ?><?= e(\App\Services\Cheques::label($cheque)) ?><?php endif ?> · vade <?= e(date_tr($cheque['due_date'])) ?> · <span class="badge <?= \App\Services\Cheques::BADGES[$cheque['status']] ?>"><?= e(\App\Services\Cheques::STATUSES[$cheque['status']]) ?></span></dd><?php endif ?>
                <?php if ($t['description']): ?><dt>Açıklama</dt><dd><?= nl2br(e($t['description'])) ?></dd><?php endif ?>
                <dt>Kaydeden</dt><dd><?= e($user ?: '—') ?> · <?= e(date_tr($t['created_at'], true)) ?></dd>
                <?php if ($t['updated_at'] && $t['updated_at'] !== $t['created_at']): ?>
                    <dt>Son düzeltme</dt><dd><?= e(date_tr($t['updated_at'], true)) ?></dd>
                <?php endif ?>
            </dl>
        </div>
    </div>

    <?php if ($items): ?>
        <div class="card">
            <div class="card-header">Ürünler</div>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Ürün</th><th class="text-end">Miktar</th><th class="text-end">Fiyat</th><th class="text-end">Tutar</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td>
                                    <?php if ($it['product_id'] && can('products.view')): ?>
                                        <a href="/urunler/<?= (int) $it['product_id'] ?>"><?= e($it['name']) ?></a>
                                    <?php else: ?><?= e($it['name']) ?><?php endif ?>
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
