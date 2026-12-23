<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Veritabanı güncellemeleri</div>
            <div class="card-body">
                <?php if ($pending): ?>
                    <p><strong><?= count($pending) ?></strong> güncelleme bekliyor. Uygulamadan önce yedek almanız önerilir.</p>
                    <ul class="small font-monospace">
                        <?php foreach ($pending as $p): ?><li><?= e($p) ?></li><?php endforeach ?>
                    </ul>
                    <form method="post" action="/sistem/guncelle" data-loading="Güncelleniyor...">
                        <?= csrf_field() ?>
                        <button class="btn btn-dark" data-confirm="Veritabanı güncellemeleri uygulansın mı?">Güncellemeleri uygula</button>
                    </form>
                <?php else: ?>
                    <p class="mb-0 text-success"><?= icon('check-circle') ?> Veritabanı güncel (<?= count($ran) ?> güncelleme uygulanmış).</p>
                <?php endif ?>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Sunucu bilgileri</div>
            <div class="card-body">
                <dl class="row small mb-0">
                    <?php foreach ($info as $k => $v): ?>
                        <dt class="col-5 fw-normal text-secondary"><?= e($k) ?></dt><dd class="col-7"><?= e($v) ?></dd>
                    <?php endforeach ?>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-12">
        <div class="card">
            <div class="card-header">Zamanlanmış görevler</div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Görev</th><th>Zaman</th><th>Son çalışma</th><th>Sonuç</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($tasks as $name => $t): $r = $runs[$name] ?? null; ?>
                        <tr>
                            <td><?= e($t['label']) ?><?= isset($t['enabled']) && !$t['enabled'] ? ' <span class="badge text-bg-light border">kapalı</span>' : '' ?></td>
                            <td class="small"><?= isset($t['daily']) ? 'Her gün ' . e($t['daily']) : 'Her ' . (int) $t['interval'] . ' dk' ?></td>
                            <td class="small"><?= e($r ? date_tr($r['last_run_at'], true) : '—') ?></td>
                            <td class="small <?= ($r['last_status'] ?? '') === 'error' ? 'text-danger' : 'text-secondary' ?>"><?= e($r['last_message'] ?? '') ?></td>
                            <td class="text-end">
                                <form method="post" action="/sistem/gorev/<?= e($name) ?>" data-loading="Çalışıyor...">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-light">Şimdi çalıştır</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="card-body border-top small">
                <p class="mb-2"><strong>Cron ayarı</strong> (hosting kontrol panelinizde Cron Jobs / Zamanlanmış Görevler → yeni görev, her 5 dakikada bir):</p>
                <code class="d-block p-2 bg-light rounded user-select-all">php <?= e(PRIVATE_PATH) ?>/app/cron.php</code>
                <p class="mt-3 mb-2">Komut çalışmazsa bunun yerine bu adresi çağırın:</p>
                <code class="d-block p-2 bg-light rounded user-select-all">wget -q -O /dev/null "<?= e(base_url('cron/' . $cronKey)) ?>"</code>
            </div>
        </div>
    </div>
</div>
