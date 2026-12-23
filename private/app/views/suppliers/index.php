<?php
$filter = (string) input('filtre', 'aktif');
?>
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Toptancılara borcumuz</span><span class="stat-value"><?= e(money($totalDebt)) ?></span></div></div>
    <div class="col-6 col-md-3"><div class="stat<?= $overdue > 0 ? ' stat-warn' : '' ?>"><span class="stat-label">Vadesi geçen</span><span class="stat-value"><?= e(money($overdue)) ?></span></div></div>
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">7 gün içinde ödenecek</span><span class="stat-value"><?= e(money($week)) ?></span></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="d-flex flex-wrap gap-2 mb-3">
            <form class="search-box flex-grow-1" method="get" role="search">
                <?= icon('search') ?>
                <input type="search" name="q" value="<?= e(input('q')) ?>" class="form-control" placeholder="Toptancı, yetkili veya telefon" autocomplete="off" aria-label="Toptancı ara">
                <input type="hidden" name="filtre" value="<?= e($filter) ?>">
            </form>
            <?php if (can('suppliers.manage')): ?>
                <a href="/alis/yeni" class="btn btn-light" aria-label="Alış ekle"><?= icon('cart-plus') ?><span class="d-none d-md-inline">Alış</span></a>
                <a href="/toptancilar/yeni" class="btn btn-dark"><?= icon('plus-lg') ?> Yeni toptancı</a>
            <?php endif ?>
        </div>
        <form method="get" class="filter-chips mb-3">
            <input type="hidden" name="q" value="<?= e(input('q')) ?>">
            <div class="btn-group btn-group-sm" role="group" aria-label="Filtre">
                <?php foreach (['aktif' => 'Tümü', 'borclu' => 'Borcumuz olanlar', 'pasif' => 'Pasif'] as $k => $l): ?>
                    <button name="filtre" value="<?= $k ?>" class="btn btn-outline-dark<?= $filter === $k ? ' active' : '' ?>"><?= $l ?></button>
                <?php endforeach ?>
            </div>
            <span class="ms-auto small text-secondary align-self-center"><?= count($suppliers) ?> toptancı</span>
        </form>

        <?php if (!$suppliers): ?>
            <div class="card"><div class="empty-state">
                <?= icon('truck', 'empty-icon') ?>
                <h2><?= input('q') ? 'Toptancı bulunamadı' : 'Henüz toptancı yok' ?></h2>
                <p>Mal aldığınız firmaları ekleyin; alışları ve ödemeleri buradan izleyin.</p>
                <?php if (can('suppliers.manage')): ?>
                    <a href="/toptancilar/yeni<?= input('q') ? '?ad=' . urlencode((string) input('q')) : '' ?>" class="btn btn-dark">Toptancı ekle</a>
                <?php endif ?>
            </div></div>
        <?php else: ?>
            <div class="card">
                <div class="customer-list">
                    <?php foreach ($suppliers as $s):
                        $a = $aging[(int) $s['id']] ?? null;
                        $bal = (float) $s['balance']; ?>
                        <a href="/toptancilar/<?= (int) $s['id'] ?>" class="customer-row<?= $s['is_active'] ? '' : ' inactive' ?>">
                            <span class="avatar-sm"><?= icon('truck') ?></span>
                            <span class="info">
                                <span class="name"><?= e($s['name']) ?></span>
                                <span class="meta">
                                    <?= e(implode(' · ', array_filter([$s['contact_person'], $s['phone'] ? phone_format($s['phone']) : null,
                                        $s['last_purchase'] ? 'Son alış ' . date_tr($s['last_purchase']) : null]))) ?>
                                </span>
                            </span>
                            <span class="badges">
                                <?php if ($a && $a['overdue'] > 0): ?>
                                    <span class="badge badge-overdue">Vadesi geçti · <?= e(money($a['overdue'])) ?></span>
                                <?php endif ?>
                            </span>
                            <span class="balance <?= $bal > 0.004 ? 'debt' : ($bal < -0.004 ? 'credit' : 'zero') ?>">
                                <?= e(money(abs($bal))) ?>
                                <small><?= $bal > 0.004 ? 'borcumuz' : ($bal < -0.004 ? 'alacağımız' : 'kapalı') ?></small>
                            </span>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif ?>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">Yaklaşan ödemeler <small class="text-secondary fw-normal">(30 gün)</small></div>
            <?= App\Core\View::partial('suppliers/_upcoming', ['upcoming' => $upcoming]) ?>
        </div>
    </div>
</div>
