<?php
use App\Services\Sales;

$isToday = $date === date('Y-m-d');
$prev = date('Y-m-d', strtotime($date . ' -1 day'));
$next = date('Y-m-d', strtotime($date . ' +1 day'));
?>
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <?php if ($history): ?>
        <a href="?tarih=<?= e($prev) ?>" class="btn btn-light" aria-label="Önceki gün"><?= icon('chevron-left') ?></a>
        <form method="get" class="d-flex gap-2">
            <input type="date" name="tarih" value="<?= e($date) ?>" max="<?= date('Y-m-d') ?>" class="form-control" onchange="this.form.submit()" aria-label="Tarih">
        </form>
        <?php if (!$isToday): ?><a href="?tarih=<?= e($next) ?>" class="btn btn-light" aria-label="Sonraki gün"><?= icon('chevron-right') ?></a><?php endif ?>
    <?php else: ?>
        <strong>Bugünkü satışlarınız</strong>
    <?php endif ?>
    <?php if ($history || can('sales.return')): ?>
        <form method="get" class="d-flex gap-1" role="search">
            <input type="search" name="fis" class="form-control" placeholder="Fiş no (iade için)" aria-label="Fiş numarasıyla satış bul" style="max-width: 170px">
            <button class="btn btn-light" aria-label="Fişi bul"><?= icon('search') ?></button>
        </form>
    <?php endif ?>
    <div class="ms-auto d-flex gap-2">
        <?php if ($history): ?>
            <a href="/satislar/gun-sonu?tarih=<?= e($date) ?>" target="_blank" class="btn btn-light"><?= icon('printer') ?> Gün sonu</a>
        <?php endif ?>
        <a href="/satis" class="btn btn-dark"><?= icon('cart3') ?> Hızlı satış</a>
    </div>
</div>

<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label"><?= $isToday ? 'Bugün' : e(date_tr($date)) ?> · <?= (int) $summary['n'] ?> satış</span><span class="stat-value"><?= e(money($summary['total'])) ?></span></div></div>
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Nakit</span><span class="stat-value"><?= e(money($summary['cash'])) ?></span></div></div>
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Kart</span><span class="stat-value"><?= e(money($summary['card'])) ?></span></div></div>
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Havale · Veresiye</span><span class="stat-value"><?= e(money($summary['transfer'])) ?> · <?= e(money($summary['credit'])) ?></span></div></div>
</div>
<?php if ($summary['returns']['n'] > 0): ?>
    <p class="small mb-2"><span class="text-danger">İade: <?= (int) $summary['returns']['n'] ?> adet, <?= e(money($summary['returns']['total'])) ?></span>
        <?php if ($summary['returns']['cash'] > 0): ?> · kasadan nakit verilen <?= e(money($summary['returns']['cash'])) ?> · <strong>kasada olması gereken nakit <?= e(money($summary['cash_net'])) ?></strong><?php endif ?></p>
<?php endif ?>
<?php if (can('products.cost') && (float) $summary['total'] > 0): ?>
    <p class="small text-secondary">Brüt kâr (KDV hariç, kayıtlı maliyetlere göre): <strong><?= e(money($summary['profit'])) ?></strong>
        <?php if ($summary['cancelled_n']): ?> · İptal: <?= (int) $summary['cancelled_n'] ?> satış, <?= e(money($summary['cancelled_total'])) ?><?php endif ?></p>
<?php endif ?>

<?php if (!$rows): ?>
    <div class="card"><div class="empty-state">
        <?= icon('receipt', 'empty-icon') ?>
        <h2>Satış yok</h2>
        <p><?= $isToday ? 'Bugün henüz satış yapılmadı.' : 'Bu günde satış kaydı yok.' ?></p>
        <a href="/satis" class="btn btn-dark">Satış yap</a>
    </div></div>
<?php else: ?>
    <div class="card">
        <div class="list-group list-group-flush">
            <?php foreach ($rows as $r): ?>
                <a href="/satislar/<?= (int) $r['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3<?= $r['status'] === 'cancelled' ? ' text-decoration-line-through text-secondary' : '' ?>">
                    <span class="text-secondary small font-tabular" style="width: 44px"><?= e(date('H:i', strtotime($r['sold_at']))) ?></span>
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block text-truncate"><?= e($r['sale_no']) ?> · <?= (int) $r['item_count'] ?> kalem<?= $r['customer_name'] ? ' · ' . e($r['customer_name']) : '' ?></span>
                        <small class="d-block text-secondary"><?= e(Sales::METHODS[$r['payment_method']]) ?><?= $history ? ' · ' . e((string) $r['user_name']) : '' ?><?= $r['status'] === 'cancelled' ? ' · İptal' : '' ?><?= (float) $r['returned_total'] > 0 ? ' · <span class="text-danger">İade ' . e(money($r['returned_total'])) . '</span>' : '' ?></small>
                    </span>
                    <span class="fw-semibold font-tabular"><?= e(money($r['total'])) ?></span>
                </a>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
