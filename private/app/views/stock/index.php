<?php
$tabs = ['' => 'Tümü', 'azalan' => 'Azalan ve biten', 'biten' => 'Biten', 'eksi' => 'Eksiye düşen'];
?>
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2">
        <small class="text-secondary d-block">Takip edilen ürün</small><strong class="fs-5"><?= (int) $tracked ?></strong>
    </div></div></div>
    <div class="col-6 col-md-3"><a href="/stok?durum=azalan" class="card h-100 text-reset text-decoration-none"><div class="card-body py-2">
        <small class="text-secondary d-block">Azalan</small><strong class="fs-5 <?= $low['low'] ? 'text-warning-emphasis' : '' ?>"><?= (int) $low['low'] ?></strong>
    </div></a></div>
    <div class="col-6 col-md-3"><a href="/stok?durum=biten" class="card h-100 text-reset text-decoration-none"><div class="card-body py-2">
        <small class="text-secondary d-block">Biten</small><strong class="fs-5 <?= $low['out'] ? 'text-danger' : '' ?>"><?= (int) $low['out'] ?></strong>
    </div></a></div>
    <?php if ($value !== null): ?>
        <div class="col-6 col-md-3"><div class="card h-100"><div class="card-body py-2">
            <small class="text-secondary d-block">Stok değeri (maliyet, KDV hariç)</small><strong class="fs-5"><?= e(money($value)) ?></strong>
        </div></div></div>
    <?php endif ?>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <form class="search-box flex-grow-1" method="get" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" value="<?= e(input('q')) ?>" class="form-control" placeholder="Ürün adı, barkod, stok kodu veya marka" autocomplete="off" aria-label="Ürün ara">
        <?php if ($filter): ?><input type="hidden" name="durum" value="<?= e($filter) ?>"><?php endif ?>
        <?php if (input('kategori')): ?><input type="hidden" name="kategori" value="<?= (int) input('kategori') ?>"><?php endif ?>
    </form>
    <?php if (can('stock.manage')): ?>
        <a href="/stok/sayim" class="btn btn-dark"><?= icon('clipboard-check') ?> Sayım yap</a>
    <?php endif ?>
    <a href="/stok/hareketler" class="btn btn-light" aria-label="Stok hareketleri"><?= icon('clock-history') ?><span class="d-none d-md-inline"> Hareketler</span></a>
</div>

<form method="get" class="filter-chips mb-3">
    <input type="hidden" name="q" value="<?= e(input('q')) ?>">
    <select name="durum" class="form-select form-select-sm" aria-label="Durum" onchange="this.form.submit()">
        <?php foreach ($tabs as $k => $l): ?><option value="<?= $k ?>" <?= $filter === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
    </select>
    <select name="kategori" class="form-select form-select-sm" aria-label="Kategori" onchange="this.form.submit()">
        <option value="">Tüm kategoriler</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) input('kategori') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach ?>
    </select>
    <?php if (can('orders.manage') && ($low['low'] + $low['out']) > 0): ?>
        <button form="sh-low" class="btn btn-sm btn-light ms-auto"><?= icon('cart-x') ?> Azalanları eksik listesine ekle</button>
    <?php endif ?>
</form>
<?php if (can('orders.manage')): ?>
    <form method="post" action="/eksikler/stok" id="sh-low"><?= csrf_field() ?></form>
<?php endif ?>

<?php if (!$rows): ?>
    <div class="card"><div class="empty-state">
        <?= icon('box-seam', 'empty-icon') ?>
        <h2><?= $tracked ? 'Bu süzgeçte ürün yok' : 'Stoğu takip edilen ürün yok' ?></h2>
        <p><?= $tracked ? 'Arama veya süzgeci değiştirin.' : 'Sayım ekranında ürünü okutup miktarını girdiğinizde takip kendiliğinden açılır. Ürün kartındaki "Stok ayarları" bölümünden de açabilirsiniz.' ?></p>
    </div></div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>Ürün</th>
                    <th class="text-end">Stok</th>
                    <th class="text-end d-none d-sm-table-cell">En az</th>
                    <th class="d-none d-md-table-cell">Son sayım</th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $r):
                    $q = (float) $r['stock_qty'];
                    $state = $q <= 0 ? 'danger' : ($r['min_stock'] !== null && $q <= (float) $r['min_stock'] ? 'warning' : ''); ?>
                    <tr>
                        <td>
                            <a href="/urunler/<?= (int) $r['id'] ?>#stok" class="text-reset fw-semibold"><?= e($r['name']) ?></a>
                            <small class="text-secondary d-block"><?= e($r['barcode'] ?: $r['stock_code']) ?><?= $r['shelf'] ? ' · Raf ' . e($r['shelf']) : '' ?></small>
                        </td>
                        <td class="text-end text-nowrap">
                            <span class="fw-semibold <?= $state === 'danger' ? 'text-danger' : ($state === 'warning' ? 'text-warning-emphasis' : '') ?>"><?= e(qty_format($q)) ?></span>
                            <small class="text-secondary"><?= e($r['unit_short']) ?></small>
                            <?php if ($state): ?><span class="badge text-bg-<?= $state ?> d-block mt-1 ms-auto" style="width: fit-content"><?= $state === 'danger' ? 'Bitti' : 'Azaldı' ?></span><?php endif ?>
                        </td>
                        <td class="text-end d-none d-sm-table-cell text-secondary"><?= $r['min_stock'] !== null ? e(qty_format($r['min_stock'])) : '—' ?></td>
                        <td class="small d-none d-md-table-cell"><?= e(date_tr($r['last_count']) ?: '—') ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (count($rows) >= 500): ?><p class="small text-secondary mt-2">İlk 500 ürün gösteriliyor; aramayı daraltın.</p><?php endif ?>
<?php endif ?>
