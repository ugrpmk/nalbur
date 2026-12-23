<?php
use App\Services\Orders;
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <form method="get" class="filter-chips">
        <div class="btn-group btn-group-sm" role="group" aria-label="Durum">
            <?php foreach (['acik' => 'Açık', 'teslim' => 'Teslim alınan', 'iptal' => 'İptal', 'tumu' => 'Tümü'] as $k => $l): ?>
                <button name="durum" value="<?= $k ?>" class="btn btn-outline-dark<?= $status === $k ? ' active' : '' ?>"><?= $l ?></button>
            <?php endforeach ?>
        </div>
    </form>
    <a href="/eksikler" class="btn btn-dark ms-auto"><?= icon('cart-x') ?> Eksik listesi</a>
</div>

<?php if (!$rows): ?>
    <div class="card"><div class="empty-state">
        <?= icon('truck', 'empty-icon') ?>
        <h2>Sipariş yok</h2>
        <p>Eksik listesinden toptancıya göre seçip sipariş oluşturabilirsiniz.</p>
        <a href="/eksikler" class="btn btn-dark">Eksik listesi</a>
    </div></div>
<?php else: ?>
    <div class="card">
        <div class="list-group list-group-flush">
            <?php foreach ($rows as $r): ?>
                <a href="/siparisler/<?= (int) $r['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-semibold text-truncate"><?= e($r['supplier_name']) ?></span>
                        <small class="d-block text-secondary"><?= e($r['order_no']) ?> · <?= e(date_tr($r['order_date'])) ?> · <?= (int) $r['item_count'] ?> kalem<?= $r['expected_date'] ? ' · teslim ' . e(date_tr($r['expected_date'])) : '' ?></small>
                    </span>
                    <span class="badge <?= Orders::STATUSES[$r['status']][1] ?>"><?= e(Orders::STATUSES[$r['status']][0]) ?></span>
                </a>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
