<?php
use App\Services\Sales;

$cancelled = $s['status'] === 'cancelled';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <section class="card mb-3">
            <div class="card-body d-flex align-items-start gap-3">
                <div class="flex-grow-1">
                    <div class="small text-secondary"><?= e($s['sale_no']) ?> · <?= e(date_tr($s['sold_at'], true)) ?></div>
                    <div class="fs-3 fw-semibold font-tabular<?= $cancelled ? ' text-decoration-line-through text-secondary' : '' ?>"><?= e(money($s['total'])) ?></div>
                    <span class="badge <?= $cancelled ? 'text-bg-danger' : 'text-bg-light border' ?>"><?= $cancelled ? 'İptal edildi' : e(Sales::METHODS[$s['payment_method']]) ?></span>
                    <?php if ($s['customer_id']): ?>
                        <span class="small ms-1">Müşteri: <?php if (can('customers.view')): ?><a href="/musteriler/<?= (int) $s['customer_id'] ?>"><?= e($s['customer_name']) ?></a><?php else: ?><?= e($s['customer_name']) ?><?php endif ?></span>
                    <?php endif ?>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Ürün</th><th class="text-end">Miktar</th><th class="text-end">Fiyat</th><th class="text-end">Tutar</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $it): ?>
                            <tr>
                                <td><?php if ($it['product_id'] && can('products.view')): ?><a href="/urunler/<?= (int) $it['product_id'] ?>" class="text-reset"><?= e($it['name']) ?></a><?php else: ?><?= e($it['name']) ?><?php endif ?>
                                    <?= (float) $it['discount_rate'] > 0 ? '<small class="text-secondary">isk. %' . e(qty_format($it['discount_rate'])) . '</small>' : '' ?></td>
                                <td class="text-end text-nowrap"><?= e(qty_format($it['quantity'])) ?> <?= e($it['unit'] ?? '') ?><?php if ((float) $it['returned_qty'] > 0): ?><small class="d-block text-danger">iade <?= e(qty_format($it['returned_qty'])) ?></small><?php endif ?></td>
                                <td class="text-end text-nowrap"><?= e(money($it['unit_price'])) ?></td>
                                <td class="text-end text-nowrap"><?= e(money($it['line_total'])) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                <dl class="totals mb-0">
                    <?php if ((float) $s['discount_total'] > 0): ?><dt>İndirim (KDV hariç)</dt><dd>−<?= e(money($s['discount_total'])) ?></dd><?php endif ?>
                    <dt>KDV</dt><dd><?= e(money($s['vat_total'])) ?></dd>
                    <dt class="grand">Toplam</dt><dd class="grand"><?= e(money($s['total'])) ?></dd>
                </dl>
            </div>
        </section>
    </div>
    <div class="col-lg-5">
        <section class="card mb-3">
            <div class="card-header">Ödeme</div>
            <div class="card-body">
                <dl class="calc-table mb-0">
                    <?php foreach (['paid_cash' => 'Nakit', 'paid_card' => 'Kredi kartı', 'paid_transfer' => 'Havale / EFT', 'paid_credit' => 'Veresiye'] as $k => $l):
                        if ((float) $s[$k] > 0.004): ?><dt><?= $l ?></dt><dd><?= e(money($s[$k])) ?></dd><?php endif;
                    endforeach ?>
                    <?php if ((float) $s['change_given'] > 0): ?><dt>Alınan / para üstü</dt><dd><?= e(money($s['cash_received'])) ?> / <?= e(money($s['change_given'])) ?></dd><?php endif ?>
                    <?php if (can('products.cost') && $s['cost_total'] !== null): ?>
                        <dt>Brüt kâr (KDV hariç)</dt><dd><?= e(money((float) $s['total'] - (float) $s['vat_total'] - (float) $s['cost_total'])) ?></dd>
                    <?php endif ?>
                    <dt>Satışı yapan</dt><dd><?= e((string) $s['user_name']) ?></dd>
                    <?php if ($s['transaction_id']): ?><dt>Veresiye kaydı</dt><dd><a href="/hareket/<?= (int) $s['transaction_id'] ?>">Müşteri hesabında gör</a></dd><?php endif ?>
                    <?php if ($cancelled): ?>
                        <dt>İptal</dt><dd><?= e((string) $s['cancelled_by_name']) ?> · <?= e(date_tr($s['cancelled_at'], true)) ?><?= $s['cancel_reason'] ? '<br>' . e($s['cancel_reason']) : '' ?></dd>
                    <?php endif ?>
                </dl>
            </div>
        </section>

        <?php if ($returns): ?>
            <section class="card mb-3">
                <div class="card-header">İadeler</div>
                <ul class="list-group list-group-flush">
                    <?php foreach ($returns as $r): ?>
                        <li class="list-group-item<?= $newReturn === (int) $r['id'] ? ' list-group-item-success' : '' ?>">
                            <div class="d-flex align-items-start gap-2">
                                <div class="flex-grow-1">
                                    <strong><?= e($r['return_no']) ?></strong> · <?= e(money($r['total'])) ?>
                                    <small class="d-block text-secondary"><?= e(\App\Services\Returns::METHODS[$r['refund_method']]) ?> · <?= e(date_tr($r['returned_at'], true)) ?> · <?= e((string) $r['user_name']) ?></small>
                                    <?php if ($r['reason']): ?><small class="d-block"><?= e($r['reason']) ?></small><?php endif ?>
                                    <?php if ($r['transaction_id']): ?><small class="d-block"><a href="/hareket/<?= (int) $r['transaction_id'] ?>">Müşteri hesabında gör</a></small><?php endif ?>
                                </div>
                                <a href="/iadeler/<?= (int) $r['id'] ?>/fis?yazdir=1" target="_blank" class="btn btn-sm btn-light" title="İade fişi yazdır" aria-label="İade fişi <?= e($r['return_no']) ?> yazdır"><?= icon('printer') ?></a>
                                <?php if (can('sales.cancel')): ?>
                                    <form method="post" action="/iadeler/<?= (int) $r['id'] ?>/sil" data-confirm="İade <?= e($r['return_no']) ?> silinsin mi? Ürünler tekrar stoktan düşülür<?= $r['transaction_id'] ? ', müşteri hesabındaki iade kaydı silinir' : '' ?>.">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-outline-danger" aria-label="İade <?= e($r['return_no']) ?> sil"><?= icon('trash') ?></button>
                                    </form>
                                <?php endif ?>
                            </div>
                        </li>
                    <?php endforeach ?>
                </ul>
                <div class="card-footer small">Toplam iade <strong><?= e(money(array_sum(array_column($returns, 'total')))) ?></strong> · Net satış <strong><?= e(money((float) $s['total'] - array_sum(array_column($returns, 'total')))) ?></strong></div>
            </section>
        <?php endif ?>

        <?php if (!$cancelled && !$returns && can('sales.cancel')): ?>
            <section class="card mb-3">
                <div class="card-header">Satışı iptal et</div>
                <div class="card-body">
                    <form method="post" action="/satislar/<?= (int) $s['id'] ?>/iptal" data-confirm="Satış <?= e($s['sale_no']) ?> iptal edilsin mi?<?= $s['transaction_id'] ? ' Müşterinin hesabındaki veresiye kaydı da silinir.' : '' ?>">
                        <?= csrf_field() ?>
                        <input class="form-control mb-2" name="reason" maxlength="300" placeholder="İptal nedeni (örn: ürün iade edildi)" aria-label="İptal nedeni">
                        <button class="btn btn-outline-danger btn-sm">İptal et</button>
                        <div class="form-text">Stok takibi olan ürünler stoğa geri eklenir. Nakit iade varsa kasadan elle verin.</div>
                    </form>
                </div>
            </section>
        <?php endif ?>
    </div>
</div>

<div class="form-actions">
    <a href="/satislar/<?= (int) $s['id'] ?>/fis?yazdir=1" target="_blank" class="btn btn-dark btn-lg"><?= icon('printer') ?> Fiş yazdır</a>
    <?php if (!$cancelled && can('sales.return') && array_filter($items, fn ($i) => (float) $i['quantity'] - (float) $i['returned_qty'] > 0.0005)): ?>
        <a href="/satislar/<?= (int) $s['id'] ?>/iade" class="btn btn-light btn-lg"><?= icon('arrow-counterclockwise') ?> İade al</a>
    <?php endif ?>
    <a href="/satislar<?= can('sales.history') ? '?tarih=' . e(substr($s['sold_at'], 0, 10)) : '' ?>" class="btn btn-light btn-lg">Satışlar</a>
</div>
