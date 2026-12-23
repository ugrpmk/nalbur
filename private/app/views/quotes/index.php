<?php
use App\Services\Quotes;

$chips = ['' => 'Tümü', 'draft' => 'Taslak', 'sent' => 'Gönderildi', 'accepted' => 'Kabul', 'rejected' => 'Red', 'expired' => 'Süresi dolan'];
?>
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><a href="/teklifler" class="stat stat-link"><span class="stat-label">Açık teklif · <?= (int) $stats['open_n'] ?> adet</span><span class="stat-value"><?= e(money($stats['open_total'] ?? 0)) ?></span></a></div>
    <div class="col-6 col-md-3"><a href="/teklifler?durum=accepted" class="stat stat-link"><span class="stat-label">Bu ay kabul · <?= (int) $stats['acc_n'] ?> adet</span><span class="stat-value"><?= e(money($stats['acc_total'] ?? 0)) ?></span></a></div>
    <div class="col-6 col-md-3"><div class="stat"><span class="stat-label">Bu ay hazırlanan</span><span class="stat-value"><?= (int) $stats['month_n'] ?></span></div></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <form class="search-box flex-grow-1" method="get" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Teklif no, kişi, konu veya telefon" autocomplete="off" aria-label="Teklif ara">
        <input type="hidden" name="durum" value="<?= e($status) ?>">
    </form>
    <a href="/teklifler/yeni" class="btn btn-dark"><?= icon('file-earmark-plus') ?> Yeni teklif</a>
</div>

<form method="get" class="filter-chips mb-3">
    <input type="hidden" name="q" value="<?= e($q) ?>">
    <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Durum">
        <?php foreach ($chips as $k => $l): ?>
            <button name="durum" value="<?= $k ?>" class="btn btn-outline-dark<?= $status === $k ? ' active' : '' ?>"><?= $l ?></button>
        <?php endforeach ?>
    </div>
    <span class="ms-auto small text-secondary align-self-center"><?= count($rows) ?> teklif</span>
</form>

<?php if (!$rows): ?>
    <div class="card"><div class="empty-state">
        <?= icon('file-earmark-text', 'empty-icon') ?>
        <h2><?= $q || $status ? 'Teklif bulunamadı' : 'Henüz teklif yok' ?></h2>
        <p>Müşteriye fiyat teklifi hazırlayıp PDF veya bağlantı olarak WhatsApp'tan gönderebilirsiniz.</p>
        <a href="/teklifler/yeni" class="btn btn-dark">Teklif hazırla</a>
    </div></div>
<?php else: ?>
    <div class="card">
        <div class="list-group list-group-flush">
            <?php foreach ($rows as $r):
                $st = Quotes::status($r); ?>
                <a href="/teklifler/<?= (int) $r['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-3">
                    <span class="flex-grow-1 min-w-0">
                        <span class="d-block fw-semibold text-truncate"><?= e($r['customer_name']) ?></span>
                        <small class="d-block text-secondary text-truncate">
                            <?= e($r['quote_no']) ?> · <?= e(date_tr($r['quote_date'])) ?> · <?= (int) $r['item_count'] ?> kalem<?= $r['subject'] ? ' · ' . e($r['subject']) : '' ?>
                        </small>
                    </span>
                    <span class="text-end">
                        <span class="d-block fw-semibold font-tabular"><?= e(money($r['total'])) ?></span>
                        <span class="badge <?= Quotes::STATUSES[$st][1] ?>"><?= e(Quotes::STATUSES[$st][0]) ?></span>
                        <?php if ($r['view_count'] > 0): ?><span class="small text-secondary" title="Müşteri bağlantıyı açtı"><?= icon('eye') ?></span><?php endif ?>
                    </span>
                </a>
            <?php endforeach ?>
        </div>
    </div>
<?php endif ?>
