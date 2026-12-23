<?php
$tabs = ['' => ['Tümü', 'tumu'], 'pahali' => ['Biz pahalıyız', 'pahali'], 'ucuz' => ['Biz ucuzuz', 'ucuz'], 'hata' => ['Okunamayan', 'hata']];
?>
<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <div class="btn-group flex-wrap" role="group" aria-label="Süzgeç">
        <?php foreach ($tabs as $k => [$label, $ck]): ?>
            <a href="/fiyat-karsilastirma<?= $k ? '?durum=' . $k : '' ?>" class="btn btn-sm <?= $filter === $k ? 'btn-dark' : 'btn-light' ?>"><?= e($label) ?> (<?= (int) $counts[$ck] ?>)</a>
        <?php endforeach ?>
    </div>
    <?php if ($counts['tumu']): ?>
        <form method="post" action="/fiyat-karsilastirma/kontrol" class="ms-auto">
            <?= csrf_field() ?>
            <button class="btn btn-light btn-sm" title="En uzun süredir bakılmamış 10 link"><?= icon('arrow-repeat') ?> Şimdi kontrol et</button>
        </form>
    <?php endif ?>
</div>

<?php if (!$rows): ?>
    <div class="card"><div class="empty-state">
        <?= icon('graph-down-arrow', 'empty-icon') ?>
        <h2><?= $counts['tumu'] ? 'Bu süzgeçte ürün yok' : 'Takip edilen ürün yok' ?></h2>
        <p>Ürün kartındaki "İnternet fiyatları" bölümünden rakip sitelerdeki ürün sayfasını ekleyin; fiyat her gün okunur ve burada karşılaştırılır.</p>
    </div></div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead><tr>
                    <th>Ürün</th>
                    <th class="text-end">Bizim fiyat</th>
                    <th class="text-end">En düşük</th>
                    <th class="text-end">Fark</th>
                    <th class="d-none d-md-table-cell">Son kontrol</th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $r): $d = $r['diff_pct']; ?>
                    <tr>
                        <td>
                            <a href="/urunler/<?= (int) $r['id'] ?>#internet" class="text-reset fw-semibold"><?= e($r['name']) ?></a>
                            <small class="text-secondary d-block"><?= (int) $r['link_count'] ?> link<?= (int) $r['error_count'] ? ' · <span class="text-danger">' . (int) $r['error_count'] . ' okunamadı</span>' : '' ?></small>
                        </td>
                        <td class="text-end text-nowrap"><?= e(money($r['sale_price'])) ?></td>
                        <td class="text-end text-nowrap">
                            <?= $r['min_price'] !== null ? e(money($r['min_price'])) : '—' ?>
                            <?php if ($r['min_price'] !== null): ?><small class="text-secondary d-block"><?= e((string) $r['min_site']) ?></small><?php endif ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($d === null): ?>—
                            <?php elseif ($d > 0.5): ?><span class="text-danger fw-semibold">+%<?= e(number_format($d, 1, ',', '.')) ?></span>
                            <?php elseif ($d < -0.5): ?><span class="text-success fw-semibold">−%<?= e(number_format(-$d, 1, ',', '.')) ?></span>
                            <?php else: ?><span class="text-secondary">Aynı</span><?php endif ?>
                        </td>
                        <td class="small d-none d-md-table-cell"><?= e(date_tr($r['last_checked'], true) ?: '—') ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
    <p class="small text-secondary mt-2">Fark: bizim fiyatımızın en düşük rakip fiyatına göre yüzdesi. Kırmızı, rakibin daha ucuz olduğu ürünlerdir.</p>
<?php endif ?>
