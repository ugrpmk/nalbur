<?php $u = user(); ?>
<div class="greeting">
    <h2>Merhaba, <?= e(explode(' ', $u['name'])[0]) ?></h2>
    <p><?= e(strftime_tr()) ?></p>
</div>

<?php if (!empty($rates)): ?>
    <section class="rate-strip mb-3">
        <?php foreach ($rates as $code => $r):
            $prev = $yesterday[$code] ?? null;
            $chg = $prev ? ((float) $r['sell'] / $prev - 1) * 100 : null;
            $label = ['USD' => 'Dolar', 'EUR' => 'Euro', 'GA' => 'Gram Altın'][$code] ?? $r['name']; ?>
            <a href="/kurlar" class="rate-tile">
                <span class="rate-name"><?= e($label) ?></span>
                <span class="rate-value"><?= e(number_format((float) $r['sell'], $r['type'] === 'gold' ? 2 : 4, ',', '.')) ?></span>
                <span class="rate-foot">
                    <?php if ($chg !== null): ?>
                        <span class="rate-chg <?= $chg > 0 ? 'up' : ($chg < 0 ? 'down' : '') ?>"><?= $chg > 0 ? '▲' : ($chg < 0 ? '▼' : '') ?> %<?= e(number_format(abs($chg), 2, ',', '.')) ?></span>
                    <?php endif ?>
                    <?php $ts = strtotime((string) ($r['updated_at'] ?? $ratesUpdated)); ?>
                    <span class="rate-time" title="Son güncelleme"><?= icon('clock') ?> <?= e(date('Y-m-d', $ts) === date('Y-m-d') ? date('H:i', $ts) : date('d.m H:i', $ts)) ?></span>
                </span>
            </a>
        <?php endforeach ?>
    </section>
<?php endif ?>

<?php if (can('products.view') || can('credit.add')): ?>
    <div class="quick-actions mb-3">
        <?php if (can('credit.add')): ?>
            <a href="/veresiye/yeni" class="quick-action"><?= icon('journal-plus') ?><span>Veresiye ekle</span></a>
        <?php endif ?>
        <?php if (can('credit.collect')): ?>
            <a href="/musteriler?filtre=borclu" class="quick-action"><?= icon('cash-coin') ?><span>Tahsilat al</span></a>
        <?php endif ?>
        <?php if (can('products.view')): ?>
        <a href="/barkod" class="quick-action"><?= icon('upc-scan') ?><span>Barkod oku</span></a>
        <a href="/urunler" class="quick-action"><?= icon('search') ?><span>Ürün ara</span></a>
        <?php if (can('products.manage')): ?>
            <a href="/urunler/yeni" class="quick-action"><?= icon('plus-square') ?><span>Ürün ekle</span></a>
        <?php endif ?>
        <?php endif ?>
    </div>
<?php endif ?>

<?php if (isset($pos)): ?>
    <div class="row g-2 mb-3">
        <div class="col-12 col-md-6">
            <a href="/satis" class="stat stat-link d-flex align-items-center gap-3">
                <span class="flex-grow-1 d-flex flex-column">
                    <span class="stat-label">Bugün satış · <?= (int) $pos['n'] ?> fiş<?= can('sales.history') ? '' : ' (sizin)' ?></span>
                    <span class="stat-value"><?= e(money($pos['total'])) ?></span>
                    <span class="small text-secondary">Nakit <?= e(money($pos['cash'])) ?> · Kart <?= e(money($pos['card'])) ?></span>
                </span>
                <span class="btn btn-dark"><?= icon('cart3') ?> Satış yap</span>
            </a>
        </div>
        <?php if (isset($stockLow)): ?>
            <div class="col-12 col-md-6">
                <a href="/stok?durum=azalan" class="stat stat-link d-flex align-items-center gap-3">
                    <span class="flex-grow-1 d-flex flex-column">
                        <span class="stat-label">Stok</span>
                        <span class="stat-value <?= $stockLow['out'] ? 'text-danger' : '' ?>"><?= (int) $stockLow['out'] ?> biten · <?= (int) $stockLow['low'] ?> azalan</span>
                        <span class="small text-secondary">En az stoğun altına inen ürünler</span>
                    </span>
                    <?= icon('boxes', 'fs-3 text-secondary') ?>
                </a>
            </div>
        <?php endif ?>
    </div>
<?php endif ?>
<?php if (!isset($pos) && isset($stockLow)): ?>
    <div class="row g-2 mb-3"><div class="col-12 col-md-6">
        <a href="/stok?durum=azalan" class="stat stat-link d-flex flex-column">
            <span class="stat-label">Stok</span>
            <span class="stat-value <?= $stockLow['out'] ? 'text-danger' : '' ?>"><?= (int) $stockLow['out'] ?> biten · <?= (int) $stockLow['low'] ?> azalan</span>
        </a>
    </div></div>
<?php endif ?>

<?php if (isset($today)): ?>
    <div class="row g-2 mb-3">
        <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Bugün veresiye</span><span class="stat-value"><?= e(money($today['sale'])) ?></span></div></div>
        <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Bugün tahsilat</span><span class="stat-value text-success"><?= e(money($today['payment'])) ?></span></div></div>
        <?php if (can('reports.view')): ?>
            <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Bu ay veresiye</span><span class="stat-value"><?= e(money($today['sale_month'])) ?></span></div></div>
            <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Bu ay tahsilat</span><span class="stat-value"><?= e(money($today['payment_month'])) ?></span></div></div>
        <?php endif ?>
    </div>
<?php endif ?>

<?php if (isset($credit)): ?>
    <div class="row g-3 mb-3">
        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-header d-flex align-items-center">
                    <span>Veresiye</span>
                    <a href="/musteriler" class="ms-auto small">Tüm müşteriler</a>
                </div>
                <div class="card-body pb-2">
                    <div class="row g-2">
                        <div class="col-6"><div class="stat"><span class="stat-label">Toplam alacak · <?= (int) $credit['debtors'] ?> kişi</span><span class="stat-value"><?= e(money($credit['balance'])) ?></span></div></div>
                        <div class="col-6"><div class="stat<?= $credit['overdue'] > 0 ? ' stat-warn' : '' ?>"><span class="stat-label">Vadesi geçen</span><span class="stat-value"><?= e(money($credit['overdue'])) ?></span></div></div>
                    </div>
                </div>
                <?php if ($credit['late']): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($credit['late'] as $cid => $a): ?>
                            <a href="/musteriler/<?= (int) $cid ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                                <span class="flex-grow-1 min-w-0 text-truncate"><?= e($a['customer']['name']) ?>
                                    <small class="d-block text-danger"><?= (int) $a['oldest_days'] ?> gün gecikmiş · <?= e(money($a['overdue'])) ?></small></span>
                                <strong class="font-tabular"><?= e(money($a['balance'])) ?></strong>
                            </a>
                        <?php endforeach ?>
                    </div>
                <?php else: ?>
                    <div class="card-body pt-0 small text-secondary">Vadesi geçen veresiye yok.</div>
                <?php endif ?>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100">
                <div class="card-header">Son hareketler</div>
                <?php if (!$credit['recent']): ?>
                    <div class="card-body small text-secondary">Henüz veresiye veya tahsilat yok.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($credit['recent'] as $r):
                            $isDebit = (float) $r['debit'] > 0; ?>
                            <a href="/hareket/<?= (int) $r['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                                <span class="flex-grow-1 min-w-0 text-truncate"><?= e($r['name']) ?>
                                    <small class="d-block text-secondary"><?= e(date_tr($r['trans_date'])) ?> · <?= e(App\Services\Ledger::TYPES[$r['type']]) ?><?= $r['payment_method'] ? ' · ' . e(App\Services\Ledger::METHODS[$r['payment_method']] ?? '') : '' ?></small></span>
                                <strong class="font-tabular <?= $isDebit ? 'text-danger' : 'text-success' ?>"><?= $isDebit ? '+' : '−' ?><?= e(money($isDebit ? $r['debit'] : $r['credit'])) ?></strong>
                            </a>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
            </section>
        </div>
    </div>
<?php endif ?>

<?php if (isset($supplierDue) || isset($chequeDue)): ?>
    <div class="row g-3 mb-3">
        <?php if (isset($supplierDue)): ?>
            <div class="<?= isset($chequeDue) ? 'col-lg-6' : 'col-12' ?>">
                <section class="card h-100">
                    <div class="card-header d-flex align-items-center">
                        <span>Toptancı ödemeleri <small class="text-secondary fw-normal">(14 gün)</small></span>
                        <span class="ms-auto small fw-normal"><?= e(money($supplierDue['total'])) ?><?= $supplierDue['overdue'] > 0 ? ' · <span class="text-danger">' . e(money($supplierDue['overdue'])) . ' gecikmiş</span>' : '' ?></span>
                    </div>
                    <?= App\Core\View::partial('suppliers/_upcoming', ['upcoming' => $supplierDue['list'], 'limit' => 6]) ?>
                    <?php if (count($supplierDue['list']) > 6): ?>
                        <div class="card-footer small"><a href="/toptancilar">Tümünü gör (<?= count($supplierDue['list']) ?>)</a></div>
                    <?php endif ?>
                </section>
            </div>
        <?php endif ?>
        <?php if (isset($chequeDue)): ?>
            <div class="<?= isset($supplierDue) ? 'col-lg-6' : 'col-12' ?>">
                <section class="card h-100">
                    <div class="card-header d-flex align-items-center">
                        <span>Tahsil edilecek çek/senet <small class="text-secondary fw-normal">(14 gün)</small></span>
                        <span class="ms-auto small fw-normal"><?= e(money($chequeDue['total'])) ?><?= $chequeDue['late'] ? ' · <span class="text-danger">' . (int) $chequeDue['late'] . ' gecikmiş</span>' : '' ?></span>
                    </div>
                    <?php if (!$chequeDue['list']): ?>
                        <div class="card-body small text-secondary">Önümüzdeki 14 günde vadesi gelen alınmış çek/senet yok.</div>
                    <?php else: ?>
                        <div class="list-group list-group-flush">
                            <?php foreach (array_slice($chequeDue['list'], 0, 6) as $ch): ?>
                                <?= App\Core\View::partial('cheques/_row', ['c' => $ch, 'showDate' => true]) ?>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                    <div class="card-footer small"><a href="/cekler">Çek/senet takvimi</a></div>
                </section>
            </div>
        <?php endif ?>
    </div>
<?php endif ?>

<?php if (isset($system)): ?>
    <?php
    $todo = [];
    if (!$system['company_ready']) {
        $todo[] = ['Firma bilgilerini ve logoyu girin', '/ayarlar/firma', 'building'];
    }
    if ($system['bank_count'] === 0) {
        $todo[] = ['Banka hesabı ekleyin (teklif ve ekstrelerde kullanılacak)', '/ayarlar/liste/banka', 'bank'];
    }
    if (!$system['mail'] && !$system['telegram']) {
        $todo[] = ['E-posta veya Telegram bildirimini kurun', '/ayarlar/telegram', 'bell'];
    }
    if ($system['pending_migrations'] > 0) {
        $todo[] = [$system['pending_migrations'] . ' veritabanı güncellemesi bekliyor', '/sistem', 'arrow-repeat'];
    }
    ?>
    <?php if ($todo): ?>
        <section class="card mb-3">
            <div class="card-header">Yapılacaklar</div>
            <div class="list-group list-group-flush">
                <?php foreach ($todo as [$text, $link, $ic]): ?>
                    <a href="<?= e($link) ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                        <?= icon($ic, 'text-secondary') ?><span><?= e($text) ?></span><?= icon('chevron-right', 'ms-auto text-secondary') ?>
                    </a>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>

    <div class="row g-3">
        <div class="col-6 col-md-3">
            <div class="stat">
                <span class="stat-label">Son yedek</span>
                <span class="stat-value"><?= $system['last_backup'] ? e(date('d.m H:i', $system['last_backup'])) : '—' ?></span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat">
                <span class="stat-label">Zamanlanmış görevler</span>
                <span class="stat-value"><?= $system['last_cron'] ? e(date_tr($system['last_cron'], true)) : 'Çalışmıyor' ?></span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat">
                <span class="stat-label">E-posta bildirimi</span>
                <span class="stat-value"><?= $system['mail'] ? 'Açık' : 'Kapalı' ?></span>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="stat">
                <span class="stat-label">Telegram bildirimi</span>
                <span class="stat-value"><?= $system['telegram'] ? 'Açık' : 'Kapalı' ?></span>
            </div>
        </div>
    </div>
<?php endif ?>
