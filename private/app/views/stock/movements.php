<?php
use App\Services\Stock;
?>
<form method="get" class="filter-chips mb-3 align-items-end">
    <?php if ($product): ?>
        <input type="hidden" name="urun" value="<?= (int) $product['id'] ?>">
        <span class="badge text-bg-light border align-self-center"><?= e($product['name']) ?> <a href="?bas=<?= e($filters['from']) ?>&bit=<?= e($filters['to']) ?>" class="text-reset ms-1" aria-label="Ürün süzgecini kaldır">×</a></span>
    <?php endif ?>
    <input type="date" name="bas" value="<?= e($filters['from']) ?>" class="form-control form-control-sm w-auto" aria-label="Başlangıç">
    <input type="date" name="bit" value="<?= e($filters['to']) ?>" class="form-control form-control-sm w-auto" aria-label="Bitiş">
    <select name="tur" class="form-select form-select-sm w-auto" aria-label="Hareket türü">
        <option value="">Tüm hareketler</option>
        <?php foreach (Stock::REFS as $k => $l): ?><option value="<?= $k ?>" <?= $filters['ref'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
    </select>
    <button class="btn btn-sm btn-dark">Göster</button>
    <a href="/stok" class="btn btn-sm btn-light ms-auto"><?= icon('box-seam') ?> Stok durumu</a>
</form>

<?php if (!$rows): ?>
    <div class="card"><div class="empty-state">
        <?= icon('clock-history', 'empty-icon') ?>
        <h2>Hareket yok</h2>
        <p>Seçilen tarihlerde stok hareketi bulunmuyor.</p>
    </div></div>
<?php else: ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Tarih</th><th>Ürün</th><th>Tür</th><th class="text-end">Miktar</th><th class="d-none d-md-table-cell">Açıklama</th><th class="d-none d-lg-table-cell">Kullanıcı</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $m): $q = (float) $m['quantity']; $url = Stock::refUrl($m); ?>
                    <tr>
                        <td class="small text-nowrap"><?= e(date_tr($m['created_at'], true)) ?></td>
                        <td><a href="/stok/hareketler?urun=<?= (int) $m['product_id'] ?>&bas=<?= e($filters['from']) ?>&bit=<?= e($filters['to']) ?>" class="text-reset"><?= e($m['product_name']) ?></a></td>
                        <td class="small"><?= $url ? '<a href="' . e($url) . '">' . e(Stock::REFS[$m['reference_type']] ?? $m['reference_type']) . '</a>' : e(Stock::REFS[$m['reference_type']] ?? (string) $m['reference_type']) ?></td>
                        <td class="text-end text-nowrap fw-semibold <?= $q > 0 ? 'text-success' : ($q < 0 ? 'text-danger' : 'text-secondary') ?>"><?= $q > 0 ? '+' : '' ?><?= e(qty_format($q)) ?> <small class="text-secondary fw-normal"><?= e((string) $m['unit_short']) ?></small></td>
                        <td class="small d-none d-md-table-cell"><?= e((string) $m['note']) ?></td>
                        <td class="small d-none d-lg-table-cell"><?= e((string) $m['user_name']) ?></td>
                    </tr>
                <?php endforeach ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if (count($rows) >= 500): ?><p class="small text-secondary mt-2">Son 500 hareket gösteriliyor; tarih aralığını daraltın.</p><?php endif ?>
<?php endif ?>
