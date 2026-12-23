<?php
$labels = ['create' => ['Yeni', 'text-bg-success'], 'update' => ['Güncelle', 'text-bg-primary'], 'error' => ['Hatalı', 'text-bg-danger']];
$show = array_values($columns);
?>
<div class="row g-3 mb-3">
    <div class="col-4"><div class="stat"><span class="stat-label">Yeni ürün</span><span class="stat-value"><?= (int) $summary['create'] ?></span></div></div>
    <div class="col-4"><div class="stat"><span class="stat-label">Güncellenecek</span><span class="stat-value"><?= (int) $summary['update'] ?></span></div></div>
    <div class="col-4"><div class="stat"><span class="stat-label">Hatalı (atlanacak)</span><span class="stat-value <?= $summary['error'] ? 'text-danger' : '' ?>"><?= (int) $summary['error'] ?></span></div></div>
</div>

<div class="card mb-3">
    <div class="card-header d-flex">
        <span><?= e($fileName) ?> · <?= (int) $total ?> satır</span>
        <span class="ms-auto small text-secondary fw-normal">İlk 100 satır ve tüm hatalı satırlar gösteriliyor</span>
    </div>
    <div class="table-responsive" style="max-height: 60vh">
        <table class="table table-sm align-middle small">
            <thead class="sticky-top">
            <tr>
                <th>Satır</th><th>Durum</th>
                <?php foreach ($show as $c): ?><th><?= e($headers[$c][0]) ?></th><?php endforeach ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($sample as $s): ?>
                <tr class="<?= $s['action'] === 'error' ? 'table-danger' : '' ?>">
                    <td><?= (int) $s['line'] ?></td>
                    <td>
                        <span class="badge <?= $labels[$s['action']][1] ?>"><?= $labels[$s['action']][0] ?></span>
                        <?php if ($s['error']): ?><div class="text-danger"><?= e($s['error']) ?></div><?php endif ?>
                        <?php if ($s['action'] === 'update' && $s['old_name']): ?><div class="text-secondary text-truncate" style="max-width:160px">→ <?= e($s['old_name']) ?></div><?php endif ?>
                    </td>
                    <?php foreach ($show as $c): ?><td><?= e(is_float($s['row'][$c] ?? '') ? str_replace('.', ',', (string) $s['row'][$c]) : ($s['row'][$c] ?? '')) ?></td><?php endforeach ?>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>

<form method="post" action="/urunler/aktar/uygula" class="form-actions" data-loading="Aktarılıyor...">
    <?= csrf_field() ?>
    <input type="hidden" name="token" value="<?= e($token) ?>">
    <button class="btn btn-dark btn-lg" <?= $summary['create'] + $summary['update'] === 0 ? 'disabled' : '' ?>>
        <?= (int) ($summary['create'] + $summary['update']) ?> ürünü aktar
    </button>
    <a href="/urunler/aktar" class="btn btn-link text-secondary">Vazgeç</a>
</form>
