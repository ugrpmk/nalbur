<?php
use App\Core\View;
use App\Services\Cheques;

$months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
$ts = strtotime($month . '-01');
$prevMonth = date('Y-m', strtotime('-1 month', $ts));
$nextMonth = date('Y-m', strtotime('+1 month', $ts));
$yon = array_search($dir, ['alinan' => 'received', 'verilen' => 'issued'], true) ?: '';
$qs = fn (array $p) => '?' . http_build_query(array_filter(array_merge(['yon' => $yon, 'ay' => $month], $p), fn ($v) => $v !== '' && $v !== null));
// Takvim hücresi için kısa tutar: 850 · 3,5 bin · 12 bin · 1,2 mn
$short = function (float $n): string {
    $fmt = fn (float $v, int $d) => preg_replace('/,0$/', '', number_format($v, $d, ',', '.'));
    return match (true) {
        $n >= 1000000 => $fmt($n / 1000000, 1) . ' mn',
        $n >= 1000 => $fmt($n / 1000, $n >= 10000 ? 0 : 1) . ' bin',
        default => number_format($n, 0, ',', '.'),
    };
};
$late = $summary['late_in'][1] + $summary['late_out'][1];
?>
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3"><a href="/cekler?yon=alinan&amp;durum=portfolio" class="stat stat-link"><span class="stat-label">Portföyde · <?= $summary['portfolio'][0] ?> adet</span><span class="stat-value"><?= e(money($summary['portfolio'][1])) ?></span></a></div>
    <div class="col-6 col-md-3"><a href="/cekler?yon=alinan&amp;durum=deposited" class="stat stat-link"><span class="stat-label">Tahsilde · <?= $summary['deposited'][0] ?> adet</span><span class="stat-value"><?= e(money($summary['deposited'][1])) ?></span></a></div>
    <div class="col-6 col-md-3"><a href="/cekler?yon=verilen&amp;durum=pending" class="stat stat-link"><span class="stat-label">Verilen, ödenecek · <?= $summary['pending'][0] ?> adet</span><span class="stat-value"><?= e(money($summary['pending'][1])) ?></span></a></div>
    <div class="col-6 col-md-3"><div class="stat<?= $late > 0 ? ' stat-warn' : '' ?>"><span class="stat-label">Vadesi geçmiş, sonuçlanmamış</span><span class="stat-value"><?= e(money($late)) ?></span></div></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    <form class="search-box flex-grow-1" method="get" role="search">
        <?= icon('search') ?>
        <input type="search" name="q" value="<?= e($q) ?>" class="form-control" aria-label="Çek/senet ara" placeholder="Çek no, banka, keşideci, müşteri, toptancı" autocomplete="off">
        <input type="hidden" name="yon" value="<?= e($yon) ?>">
    </form>
    <?php if (can('cheques.manage')): ?>
        <a href="/cekler/yeni?yon=alinan" class="btn btn-dark"><?= icon('arrow-down-left') ?> Çek/senet al</a>
        <a href="/cekler/yeni?yon=verilen" class="btn btn-light"><?= icon('arrow-up-right') ?> Çek/senet ver</a>
    <?php endif ?>
</div>

<form method="get" class="filter-chips mb-3 d-flex flex-wrap gap-2 align-items-center">
    <input type="hidden" name="q" value="<?= e($q) ?>">
    <input type="hidden" name="ay" value="<?= e($month) ?>">
    <div class="btn-group btn-group-sm" role="group" aria-label="Yön">
        <?php foreach (['' => 'Tümü', 'alinan' => 'Alınan', 'verilen' => 'Verilen'] as $k => $l): ?>
            <button name="yon" value="<?= $k ?>" class="btn btn-outline-dark<?= $yon === $k ? ' active' : '' ?>"><?= $l ?></button>
        <?php endforeach ?>
    </div>
    <select name="durum" class="form-select form-select-sm w-auto" onchange="this.form.querySelector('input[name=yon]').disabled=false;this.form.submit()" aria-label="Durum">
        <option value="">Tüm durumlar (takvim)</option>
        <?php foreach (Cheques::STATUSES as $k => $l): ?>
            <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach ?>
    </select>
    <input type="hidden" name="yon" value="<?= e($yon) ?>" disabled>
    <?php if ($listMode): ?>
        <a href="/cekler<?= e($qs(['ay' => null])) ?>" class="small ms-auto">Takvime dön</a>
    <?php endif ?>
</form>

<?php if ($listMode): ?>
    <section class="card">
        <div class="card-header d-flex">
            <span><?= $status ? e(Cheques::STATUSES[$status]) : 'Arama sonuçları' ?></span>
            <span class="ms-auto small text-secondary fw-normal"><?= count($rows) ?> adet · <?= e(money(array_sum(array_column($rows, 'amount')))) ?></span>
        </div>
        <?php if (!$rows): ?>
            <div class="card-body text-secondary small">Kayıt bulunamadı.</div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($rows as $c): ?>
                    <?= View::partial('cheques/_row', ['c' => $c, 'showDate' => true]) ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>
<?php else: ?>
    <?php if ($overdue): ?>
        <section class="card mb-3 border-danger-subtle">
            <div class="card-header text-danger">Vadesi geçmiş, sonuçlanmamış (önceki aylar)</div>
            <div class="list-group list-group-flush">
                <?php foreach ($overdue as $c): ?>
                    <?= View::partial('cheques/_row', ['c' => $c, 'showDate' => true]) ?>
                <?php endforeach ?>
            </div>
        </section>
    <?php endif ?>

    <div class="row g-3">
        <div class="col-lg-7">
            <section class="card cal-card">
                <div class="card-header d-flex align-items-center gap-2">
                    <a href="/cekler<?= e($qs(['ay' => $prevMonth])) ?>" class="btn btn-sm btn-light" aria-label="Önceki ay"><?= icon('chevron-left') ?></a>
                    <strong class="flex-grow-1 text-center"><?= e($months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts)) ?></strong>
                    <a href="/cekler<?= e($qs(['ay' => $nextMonth])) ?>" class="btn btn-sm btn-light" aria-label="Sonraki ay"><?= icon('chevron-right') ?></a>
                </div>
                <div class="cal-grid">
                    <?php foreach (['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'] as $w): ?>
                        <div class="cal-head"><?= $w ?></div>
                    <?php endforeach ?>
                    <?php
                    $pad = ((int) date('N', $ts)) - 1;
                    for ($i = 0; $i < $pad; $i++) {
                        echo '<div class="cal-day empty"></div>';
                    }
                    $dim = (int) date('t', $ts);
                    $today = date('Y-m-d');
                    for ($d = 1; $d <= $dim; $d++):
                        $date = sprintf('%s-%02d', $month, $d);
                        $info = $days[$d] ?? null;
                        $cls = 'cal-day' . ($date === $today ? ' today' : '') . ($info ? ' has' : '') . ($info && !empty($info['open']) && $date < $today ? ' late' : '');
                        ?>
                        <?php if ($info): ?>
                            <a href="#gun-<?= $d ?>" class="<?= $cls ?>">
                                <span class="num"><?= $d ?></span>
                                <?php if (!empty($info['in'])): ?><span class="amt in">+<?= e($short($info['in'])) ?></span><?php endif ?>
                                <?php if (!empty($info['out'])): ?><span class="amt out">−<?= e($short($info['out'])) ?></span><?php endif ?>
                            </a>
                        <?php else: ?>
                            <div class="<?= $cls ?>"><span class="num"><?= $d ?></span></div>
                        <?php endif ?>
                    <?php endfor ?>
                </div>
                <div class="card-footer small text-secondary d-flex gap-3 flex-wrap">
                    <span><span class="dot in"></span> Alınan (tahsil edilecek)</span>
                    <span><span class="dot out"></span> Verilen (ödenecek)</span>
                </div>
            </section>
        </div>
        <div class="col-lg-5">
            <?php
            $in = array_filter($rows, fn ($c) => $c['direction'] === 'received');
            $out = array_filter($rows, fn ($c) => $c['direction'] === 'issued');
            ?>
            <section class="card mb-3">
                <div class="card-header">Bu ayın toplamı</div>
                <div class="card-body">
                    <dl class="calc-table mb-0">
                        <dt>Alınan · <?= count($in) ?> adet</dt><dd><?= e(money(array_sum(array_column($in, 'amount')))) ?></dd>
                        <dt>Verilen · <?= count($out) ?> adet</dt><dd class="text-danger"><?= e(money(array_sum(array_column($out, 'amount')))) ?></dd>
                    </dl>
                </div>
            </section>
        </div>
    </div>

    <section class="card mt-3">
        <div class="card-header">Vadesi bu ay olanlar</div>
        <?php if (!$rows): ?>
            <div class="card-body text-secondary small">Bu ay vadesi gelen çek veya senet yok.</div>
        <?php else: ?>
            <div class="list-group list-group-flush">
                <?php $cur = null;
                foreach ($rows as $c):
                    if ($c['due_date'] !== $cur):
                        $cur = $c['due_date'];
                        $dts = strtotime($cur); ?>
                        <div class="list-group-item day-head" id="gun-<?= (int) date('j', $dts) ?>">
                            <?= e(strftime_tr($dts)) ?>
                        </div>
                    <?php endif ?>
                    <?= View::partial('cheques/_row', ['c' => $c]) ?>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </section>
<?php endif ?>
