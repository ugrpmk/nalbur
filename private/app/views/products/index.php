<?php
use App\Core\Upload;
use App\Services\Rates;

$canCost = can('products.cost');
$query = $_GET;
$pageUrl = function (int $p) use ($query) {
    $query['sayfa'] = $p;
    return '?' . http_build_query($query);
};
$curLabel = Rates::CURRENCIES;
?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <form class="search-box flex-grow-1" method="get" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" value="<?= e(input('q')) ?>" class="form-control" placeholder="Ürün adı, barkod, stok kodu veya marka" autocomplete="off" autofocus aria-label="Ürün ara">
        <?php foreach (['kategori', 'doviz', 'durum', 'sira'] as $k): if (input($k) !== null && input($k) !== ''): ?>
            <input type="hidden" name="<?= $k ?>" value="<?= e(input($k)) ?>">
        <?php endif; endforeach ?>
    </form>
    <a href="/barkod" class="btn btn-light d-lg-none" title="Barkod oku"><?= icon('upc-scan') ?></a>
    <?php if (can('products.manage')): ?>
        <a href="/urunler/fotograflar" class="btn btn-light" aria-label="Fotoğrafları internetten tamamla" title="Fotoğrafı olmayan ürünlere internetten fotoğraf bul"><?= icon('images') ?><span class="d-none d-md-inline">Fotoğraflar</span></a>
        <a href="/urunler/aktar" class="btn btn-light" aria-label="Excel ile yükle / indir"><?= icon('file-earmark-spreadsheet') ?><span class="d-none d-md-inline">Excel</span></a>
        <a href="/urunler/yeni" class="btn btn-dark"><?= icon('plus-lg') ?> Yeni ürün</a>
    <?php endif ?>
</div>

<form method="get" class="filter-chips mb-3">
    <input type="hidden" name="q" value="<?= e(input('q')) ?>">
    <select name="kategori" class="form-select form-select-sm" aria-label="Kategori" onchange="this.form.submit()">
        <option value="">Tüm kategoriler</option>
        <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= (int) input('kategori') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach ?>
    </select>
    <?php if ($canCost): ?>
    <select name="doviz" class="form-select form-select-sm" aria-label="Para birimi" onchange="this.form.submit()">
        <option value="">Tüm para birimleri</option>
        <?php foreach ($curLabel as $k => $l): ?>
            <option value="<?= $k ?>" <?= input('doviz') === $k ? 'selected' : '' ?>><?= $l ?> maliyetli</option>
        <?php endforeach ?>
    </select>
    <?php endif ?>
    <select name="durum" class="form-select form-select-sm" aria-label="Durum" onchange="this.form.submit()">
        <?php foreach (['aktif' => 'Aktif ürünler', 'pasif' => 'Pasif ürünler', 'favori' => 'Favoriler', 'tumu' => 'Tümü'] as $k => $l): ?>
            <option value="<?= $k ?>" <?= (input('durum', 'aktif')) === $k ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach ?>
    </select>
    <select name="sira" class="form-select form-select-sm" aria-label="Sıralama" onchange="this.form.submit()">
        <?php foreach (['ad' => 'Ada göre', 'yeni' => 'Son eklenen', 'guncel' => 'Fiyatı son değişen', 'fiyat' => 'Fiyata göre'] as $k => $l): ?>
            <option value="<?= $k ?>" <?= (input('sira', 'ad')) === $k ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach ?>
    </select>
    <span class="ms-auto small text-secondary align-self-center"><?= number_format($total, 0, ',', '.') ?> ürün</span>
</form>

<?php if (!$products): ?>
    <div class="card"><div class="empty-state">
        <?= icon('box-seam', 'empty-icon') ?>
        <h2><?= input('q') ? 'Ürün bulunamadı' : 'Henüz ürün yok' ?></h2>
        <p><?= input('q') ? 'Farklı bir kelime veya barkod deneyin.' : 'İlk ürününüzü ekleyin ya da Excel\'den toplu yükleyin.' ?></p>
        <?php if (can('products.manage')): ?>
            <a href="/urunler/yeni<?= input('q') && preg_match('/^\d{6,}$/', (string) input('q')) ? '?barkod=' . e(input('q')) : '' ?>" class="btn btn-dark">Ürün ekle</a>
        <?php endif ?>
    </div></div>
<?php else: ?>
    <div class="card">
        <div class="product-list">
            <?php foreach ($products as $p): ?>
                <a href="/urunler/<?= (int) $p['id'] ?>" class="product-row<?= $p['is_active'] ? '' : ' inactive' ?>">
                    <span class="thumb">
                        <?php if ($p['photo']): ?><img src="<?= e(Upload::thumbUrl($p['photo'])) ?>" alt="" loading="lazy"><?php else: ?><?= icon('box-seam') ?><?php endif ?>
                    </span>
                    <span class="info">
                        <span class="name"><?= e($p['name']) ?><?= $p['is_favorite'] ? ' ' . icon('star-fill', 'fav') : '' ?></span>
                        <span class="meta">
                            <?= e($p['stock_code']) ?><?= $p['barcode'] ? ' · ' . e($p['barcode']) : '' ?><?= $p['category_name'] ? ' · ' . e($p['category_name']) : '' ?>
                        </span>
                    </span>
                    <?php if ($canCost): ?>
                        <span class="cost d-none d-md-flex">
                            <small>Maliyet</small>
                            <?= e(money($p['cost_price'], $p['cost_currency'] === 'TRY' ? 'TL' : $p['cost_currency'])) ?>
                        </span>
                        <span class="profit d-none d-md-flex">
                            <small>Kâr</small>
                            %<?= e(number_format((float) $p['profit_rate'], 0, ',', '.')) ?>
                        </span>
                    <?php endif ?>
                    <span class="price">
                        <?= e(money($p['sale_price'])) ?>
                        <small>/ <?= e($p['unit_short']) ?></small>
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
