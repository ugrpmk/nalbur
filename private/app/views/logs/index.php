<?php
$query = $_GET;
$pageUrl = function (int $p) use ($query) {
    $query['sayfa'] = $p;
    return '?' . http_build_query($query);
};
?>
<form class="card card-body mb-3 filter-bar" method="get">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-md-4">
            <label class="form-label small" for="lg-q">Ara</label>
            <input name="q" id="lg-q" value="<?= e(input('q')) ?>" class="form-control" placeholder="Açıklama veya işlem">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="lg-user">Kullanıcı</label>
            <select name="kullanici" id="lg-user" class="form-select">
                <option value="">Tümü</option>
                <?php foreach ($users as $usr): ?>
                    <option value="<?= (int) $usr['id'] ?>" <?= (int) input('kullanici') === (int) $usr['id'] ? 'selected' : '' ?>><?= e($usr['name']) ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="lg-from">Başlangıç</label>
            <input type="date" id="lg-from" name="baslangic" value="<?= e(input('baslangic')) ?>" class="form-control">
        </div>
        <div class="col-6 col-md-2">
            <label class="form-label small" for="lg-to">Bitiş</label>
            <input type="date" id="lg-to" name="bitis" value="<?= e(input('bitis')) ?>" class="form-control">
        </div>
        <div class="col-6 col-md-2 d-flex gap-2">
            <button class="btn btn-dark flex-grow-1">Filtrele</button>
            <a href="/kayitlar" class="btn btn-light" title="Temizle"><?= icon('x-lg') ?></a>
        </div>
    </div>
</form>

<div class="card">
    <div class="card-header d-flex">
        <span><?= number_format($total, 0, ',', '.') ?> kayıt</span>
        <span class="ms-auto small text-secondary">Kayıtlar <?= (int) setting('log.retention_days') ?> gün saklanır</span>
    </div>
    <div class="list-group list-group-flush log-list">
        <?php foreach ($logs as $log): ?>
            <div class="list-group-item">
                <div class="d-flex gap-2">
                    <span class="log-time"><?= e(date_tr($log['created_at'], true)) ?></span>
                    <span class="log-user"><?= e($log['user_name'] ?? 'Sistem') ?></span>
                </div>
                <div class="log-desc"><?= e($log['description']) ?></div>
                <?php if ($log['data']): ?>
                    <details class="log-data">
                        <summary>Ayrıntı</summary>
                        <pre><?= e(json_encode(json_decode($log['data'], true), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) ?></pre>
                    </details>
                <?php endif ?>
            </div>
        <?php endforeach ?>
        <?php if (!$logs): ?>
            <div class="list-group-item text-center text-secondary py-4">Kayıt bulunamadı.</div>
        <?php endif ?>
    </div>
</div>

<?php if ($pages > 1): ?>
    <nav class="mt-3"><ul class="pagination justify-content-center">
        <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e($pageUrl($page - 1)) ?>">Önceki</a></li>
        <li class="page-item disabled"><span class="page-link"><?= $page ?> / <?= $pages ?></span></li>
        <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e($pageUrl($page + 1)) ?>">Sonraki</a></li>
    </ul></nav>
<?php endif ?>
