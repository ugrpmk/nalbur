<?php
use App\Services\Ledger;

$bucketLabels = ['current' => 'Vadesi gelmemiş', '1-30' => '1–30 gün', '31-60' => '31–60 gün', '61-90' => '61–90 gün', '90+' => '90 günden fazla'];
$maxBucket = max(1, max($buckets));
$months = ['01' => 'Oca', '02' => 'Şub', '03' => 'Mar', '04' => 'Nis', '05' => 'May', '06' => 'Haz', '07' => 'Tem', '08' => 'Ağu', '09' => 'Eyl', '10' => 'Eki', '11' => 'Kas', '12' => 'Ara'];
$maxMonth = 1;
foreach ($monthly as $m) {
    $maxMonth = max($maxMonth, (float) $m['sales'], (float) $m['payments']);
}
?>
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Toplam alacak</span><span class="stat-value"><?= e(money($totalBalance)) ?></span></div></div>
    <div class="col-6 col-md-3"><div class="stat<?= $totalOverdue > 0 ? ' stat-warn' : '' ?>"><span class="stat-label">Vadesi geçen</span><span class="stat-value"><?= e(money($totalOverdue)) ?></span></div></div>
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Bu ay verilen veresiye</span><span class="stat-value"><?= e(money($period['sales'])) ?></span></div></div>
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Bu ay tahsilat</span><span class="stat-value"><?= e(money($period['payments'])) ?></span></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Alacağın yaşı</div>
            <div class="card-body">
                <?php foreach ($buckets as $k => $v): ?>
                    <div class="bar-row">
                        <span class="bar-label"><?= e($bucketLabels[$k]) ?></span>
                        <span class="bar-track"><span class="bar-fill <?= $k === 'current' ? 'ok' : ($k === '1-30' ? 'mid' : 'bad') ?>" style="width: <?= round($v / $maxBucket * 100, 1) ?>%"></span></span>
                        <span class="bar-value"><?= e(money($v)) ?></span>
                    </div>
                <?php endforeach ?>
                <p class="small text-secondary mb-0 mt-2">Tahsilatlar en eski borçtan düşülerek hesaplanır. Vade yazılmayan veresiyelerde müşterinin ödeme süresi (yoksa <?= (int) setting('notify.credit_overdue_days') ?> gün) kullanılır.</p>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header d-flex">Son 6 ay <span class="ms-auto small fw-normal"><span class="legend debt"></span> Veresiye <span class="legend paid ms-2"></span> Tahsilat</span></div>
            <div class="card-body">
                <?php if (!$monthly): ?>
                    <p class="small text-secondary mb-0">Henüz hareket yok.</p>
                <?php endif ?>
                <?php foreach ($monthly as $m): ?>
                    <div class="bar-row two">
                        <span class="bar-label"><?= e($months[substr($m['ym'], 5, 2)] . ' ' . substr($m['ym'], 0, 4)) ?></span>
                        <span class="bar-stack">
                            <span class="bar-track"><span class="bar-fill bad" style="width: <?= round($m['sales'] / $maxMonth * 100, 1) ?>%"></span></span>
                            <span class="bar-track"><span class="bar-fill ok" style="width: <?= round($m['payments'] / $maxMonth * 100, 1) ?>%"></span></span>
                        </span>
                        <span class="bar-value"><?= e(money($m['sales'])) ?><br><small><?= e(money($m['payments'])) ?></small></span>
                    </div>
                <?php endforeach ?>
                <?php if ($byMethod): ?>
                    <div class="small text-secondary mt-3">Bu ayki tahsilatlar:
                        <?= e(implode(' · ', array_map(fn ($r) => (Ledger::METHODS[$r['payment_method']] ?? 'Diğer') . ' ' . money($r['total']), $byMethod))) ?>
                    </div>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">Borçlu müşteriler (<?= count($aging) ?>)</div>
    <?php if (!$aging): ?>
        <div class="card-body small text-secondary">Borçlu müşteri yok.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr><th>Müşteri</th><th class="text-end">Bakiye</th><th class="text-end">Vadesi geçen</th><th class="text-end">En eski gecikme</th><th class="text-end d-none d-md-table-cell">Son ödeme</th></tr>
                </thead>
                <tbody>
                    <?php
                    $lastPay = [];
                    foreach (App\Core\DB::all("SELECT customer_id, MAX(trans_date) d FROM customer_transactions WHERE credit > 0 GROUP BY customer_id") as $r) {
                        $lastPay[(int) $r['customer_id']] = $r['d'];
                    }
                    foreach ($aging as $cid => $a): ?>
                        <tr>
                            <td><a href="/musteriler/<?= (int) $cid ?>"><?= e($a['customer']['name']) ?></a>
                                <?php if ($a['customer']['phone']): ?><small class="d-block text-secondary"><?= e(phone_format($a['customer']['phone'])) ?></small><?php endif ?></td>
                            <td class="text-end font-tabular fw-semibold"><?= e(money($a['balance'])) ?></td>
                            <td class="text-end font-tabular <?= $a['overdue'] > 0 ? 'text-danger' : 'text-secondary' ?>"><?= $a['overdue'] > 0 ? e(money($a['overdue'])) : '—' ?></td>
                            <td class="text-end"><?= $a['oldest_days'] > 0 ? (int) $a['oldest_days'] . ' gün' : '—' ?></td>
                            <td class="text-end d-none d-md-table-cell"><?= isset($lastPay[$cid]) ? e(date_tr($lastPay[$cid])) : '<span class="text-secondary">Hiç</span>' ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>
