<?php
$query = $_GET;
$pageUrl = function (int $p) use ($query) {
    $query['sayfa'] = $p;
    return '?' . http_build_query($query);
};
$filter = (string) input('filtre', 'borclu');
?>
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="stat"><span class="stat-label">Toplam alacak</span><span class="stat-value"><?= e(money($sumBalance)) ?></span></div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat<?= $sumOverdue > 0 ? ' stat-warn' : '' ?>"><span class="stat-label">Vadesi geçen</span><span class="stat-value"><?= e(money($sumOverdue)) ?></span></div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <form class="search-box flex-grow-1" method="get" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" value="<?= e(input('q')) ?>" class="form-control" placeholder="Ad veya telefon" aria-label="Müşteri ara" autocomplete="off">
        <input type="hidden" name="filtre" value="<?= e($filter) ?>">
        <input type="hidden" name="sira" value="<?= e(input('sira', 'bakiye')) ?>">
    </form>
    <?php if (can('credit.add')): ?>
        <a href="/veresiye/yeni" class="btn btn-light" aria-label="Veresiye ekle"><?= icon('journal-plus') ?><span class="d-none d-md-inline">Veresiye</span></a>
    <?php endif ?>
    <?php if (can('customers.manage')): ?>
        <a href="/musteriler/yeni" class="btn btn-dark"><?= icon('person-plus') ?> Yeni müşteri</a>
    <?php endif ?>
</div>

<form method="get" class="filter-chips mb-3">
    <input type="hidden" name="q" value="<?= e(input('q')) ?>">
    <input type="hidden" name="filtre" value="<?= e($filter) ?>">
    <div class="btn-group btn-group-sm" role="group" aria-label="Filtre">
        <?php foreach (['borclu' => 'Borçlu', 'geciken' => 'Geciken', 'alacakli' => 'Alacaklı', 'tumu' => 'Tümü', 'pasif' => 'Pasif'] as $k => $l): ?>
            <button name="filtre" value="<?= $k ?>" class="btn btn-outline-dark<?= $filter === $k ? ' active' : '' ?>"><?= $l ?></button>
        <?php endforeach ?>
    </div>
    <select name="sira" class="form-select form-select-sm w-auto" aria-label="Sıralama" onchange="this.form.submit()">
        <?php foreach (['bakiye' => 'Bakiyeye göre', 'ad' => 'Ada göre', 'son' => 'Son işleme göre'] as $k => $l): ?>
            <option value="<?= $k ?>" <?= input('sira', 'bakiye') === $k ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach ?>
    </select>
    <span class="ms-auto small text-secondary align-self-center"><?= (int) $total ?> müşteri</span>
</form>

<?php if (!$customers): ?>
    <div class="card"><div class="empty-state">
        <?= icon('person-lines-fill', 'empty-icon') ?>
        <h2><?= input('q') ? 'Müşteri bulunamadı' : ($filter === 'borclu' ? 'Borçlu müşteri yok' : 'Kayıt yok') ?></h2>
        <p><?= input('q') ? 'Farklı bir ad veya telefon deneyin.' : 'Veresiye verdiğiniz müşterileri buradan takip edersiniz.' ?></p>
        <?php if (can('customers.manage')): ?>
            <a href="/musteriler/yeni<?= input('q') ? '?ad=' . urlencode((string) input('q')) : '' ?>" class="btn btn-dark">Müşteri ekle</a>
        <?php endif ?>
        <?php if ($filter !== 'tumu' && !input('q')): ?>
            <a href="?filtre=tumu" class="btn btn-light">Tüm müşteriler</a>
        <?php endif ?>
    </div></div>
<?php else: ?>
    <div class="card">
        <div class="customer-list">
            <?php foreach ($customers as $c):
                $a = $aging[(int) $c['id']] ?? null;
                $bal = (float) $c['balance'];
                $overLimit = $c['credit_limit'] !== null && (float) $c['credit_limit'] > 0 && $bal > (float) $c['credit_limit']; ?>
                <a href="/musteriler/<?= (int) $c['id'] ?>" class="customer-row<?= $c['is_active'] ? '' : ' inactive' ?>">
                    <span class="avatar-sm"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
                    <span class="info">
                        <span class="name"><?= e($c['name']) ?></span>
                        <span class="meta">
                            <?= $c['phone'] ? e(phone_format($c['phone'])) : '' ?>
                            <?= $c['last_payment'] ? ($c['phone'] ? ' · ' : '') . 'Son ödeme ' . e(date_tr($c['last_payment'])) : '' ?>
                        </span>
                    </span>
                    <span class="badges">
                        <?php if ($a && $a['overdue'] > 0): ?>
                            <span class="badge badge-overdue" title="Vadesi geçen tutar"><?= $a['oldest_days'] ?> gün · <?= e(money($a['overdue'])) ?></span>
                        <?php endif ?>
                        <?php if ($overLimit): ?><span class="badge text-bg-warning">Limit aşıldı</span><?php endif ?>
                    </span>
                    <span class="balance <?= $bal > 0.004 ? 'debt' : ($bal < -0.004 ? 'credit' : 'zero') ?>">
                        <?= e(money(abs($bal))) ?>
                        <small><?= $bal > 0.004 ? 'borçlu' : ($bal < -0.004 ? 'alacaklı' : 'kapalı') ?></small>
                    </span>
                </a>
            <?php endforeach ?>
        </div>
    </div>
    <?php if ($pages > 1): ?>
        <nav class="mt-3"><ul class="pagination justify-content-center">
            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e($pageUrl($page - 1)) ?>">Önceki</a></li>
            <li class="page-item disabled"><span class="page-link"><?= $page ?> / <?= $pages ?></span></li>
            <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e($pageUrl($page + 1)) ?>">Sonraki</a></li>
        </ul></nav>
    <?php endif ?>
<?php endif ?>
