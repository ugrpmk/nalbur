<?php
$fmt = fn ($n, $type) => number_format((float) $n, $type === 'gold' ? 2 : 4, ',', '.');
$groups = ['currency' => 'Döviz', 'gold' => 'Altın'];
?>
<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <p class="text-secondary small mb-0 me-auto">
        Kaynak: Altınkaynak · Son güncelleme: <?= e(date_tr($lastUpdate, true) ?: '—') ?> ·
        Her <?= (int) setting('rates.interval_minutes') ?> dakikada otomatik güncellenir.
    </p>
    <?php if (can('products.manage')): ?>
        <form method="post" action="/kurlar/guncelle" data-loading="Güncelleniyor...">
            <?= csrf_field() ?>
            <button class="btn btn-dark"><?= icon('arrow-repeat') ?> Şimdi güncelle</button>
        </form>
    <?php endif ?>
</div>

<?php if (!$rates): ?>
    <div class="card"><div class="empty-state"><h2>Kur bilgisi yok</h2><p>Kurlar henüz alınmadı. "Şimdi güncelle" düğmesine basın.</p></div></div>
<?php endif ?>

<div class="row g-3">
    <?php foreach ($groups as $type => $label): $list = array_filter($rates, fn ($r) => $r['type'] === $type); if (!$list) continue; ?>
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header"><?= $label ?></div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead><tr><th>Cins</th><th class="text-end">Alış</th><th class="text-end">Satış</th><th class="text-end">Dünden</th></tr></thead>
                        <tbody>
                        <?php foreach ($list as $r):
                            $prev = $yesterday[$r['code']] ?? null;
                            $chg = $prev ? ((float) $r['sell'] / $prev - 1) * 100 : null; ?>
                            <tr>
                                <td><strong><?= e($r['code']) ?></strong> <span class="small text-secondary"><?= e($r['name']) ?></span></td>
                                <td class="text-end font-tabular"><?= e($fmt($r['buy'], $type)) ?></td>
                                <td class="text-end font-tabular fw-semibold"><?= e($fmt($r['sell'], $type)) ?></td>
                                <td class="text-end small <?= $chg === null ? 'text-secondary' : ($chg > 0 ? 'text-success' : ($chg < 0 ? 'text-danger' : 'text-secondary')) ?>">
                                    <?= $chg === null ? '—' : ($chg > 0 ? '▲' : ($chg < 0 ? '▼' : '')) . ' %' . e(number_format(abs($chg), 2, ',', '.')) ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endforeach ?>
</div>
<p class="small text-secondary mt-3">Ürün maliyetlerinin TL karşılığı <strong>satış</strong> kuru ile hesaplanır.</p>
