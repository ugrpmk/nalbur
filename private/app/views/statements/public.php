<?php
use App\Core\Upload;
use App\Services\Ledger;

$logo = (string) setting('company.logo');
$bal = (float) $statement['closing'];
$rows = array_reverse($statement['rows']);
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#26282c">
    <title>Hesap Ekstresi · <?= e($company['name']) ?></title>
    <link rel="icon" href="<?= e(\App\Services\AppIcon::url(32)) ?>" sizes="32x32">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="public-body">
<main class="public-wrap">
    <header class="public-head">
        <?php if ($logo): ?><img src="<?= e(Upload::url($logo)) ?>" alt="<?= e($company['name']) ?>" class="public-logo"><?php endif ?>
        <div>
            <strong><?= e($company['title'] ?: $company['name']) ?></strong>
            <?php if ($company['phone']): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $company['phone'])) ?>" class="d-block small"><?= e($company['phone']) ?></a><?php endif ?>
        </div>
    </header>

    <section class="public-card public-balance">
        <span class="small text-secondary">Sayın <?= e($c['name']) ?>, <?= e(date_tr(date('Y-m-d'))) ?> itibarıyla</span>
        <span class="label"><?= $bal > 0.004 ? 'Ödenecek bakiye' : ($bal < -0.004 ? 'Alacak bakiyeniz' : 'Hesabınız kapalı') ?></span>
        <span class="value"><?= e(money(abs($bal))) ?></span>
        <a href="/hesap/<?= e($token) ?>/pdf" class="btn btn-light btn-sm mt-2" target="_blank"><?= icon('file-earmark-pdf') ?> PDF olarak indir</a>
    </section>

    <?php if ($banks && $bal > 0.004): ?>
        <section class="public-card">
            <h2 class="public-h">Ödeme için banka bilgileri</h2>
            <?php foreach ($banks as $b): ?>
                <div class="bank-item">
                    <div class="fw-semibold"><?= e($b['bank_name']) ?><?= $b['branch'] ? ' · ' . e($b['branch']) : '' ?></div>
                    <div class="small text-secondary"><?= e($b['account_holder']) ?></div>
                    <div class="iban-row">
                        <code><?= e(format_iban($b['iban'])) ?></code>
                        <button type="button" class="btn btn-sm btn-dark copy-iban" data-iban="<?= e(normalize_iban($b['iban'])) ?>">IBAN kopyala</button>
                    </div>
                </div>
            <?php endforeach ?>
            <p class="small text-secondary mb-0 mt-2">Açıklamaya adınızı yazmanız yeterli.</p>
        </section>
    <?php endif ?>

    <section class="public-card p-0">
        <h2 class="public-h px-3 pt-3">Hesap hareketleri <small class="text-secondary fw-normal">(son 12 ay)</small></h2>
        <?php if (!$rows): ?>
            <p class="px-3 pb-3 text-secondary small">Bu dönemde hareket yok.</p>
        <?php else: ?>
            <div class="ledger">
                <?php foreach ($rows as $r):
                    $isDebit = (float) $r['debit'] > 0; ?>
                    <div class="ledger-row">
                        <span class="ledger-date"><?= e(date_tr($r['trans_date'])) ?></span>
                        <span class="ledger-desc">
                            <strong><?= $r['type'] === 'sale' ? 'Alışveriş' : e(Ledger::TYPES[$r['type']]) ?><?= $r['payment_method'] ? ' · ' . e(Ledger::METHODS[$r['payment_method']] ?? '') : '' ?></strong>
                            <small><?= e($r['description'] ?: $r['doc_no']) ?></small>
                        </span>
                        <span class="ledger-amt <?= $isDebit ? 'debt' : 'paid' ?>"><?= $isDebit ? '+' : '−' ?><?= e(money($isDebit ? $r['debit'] : $r['credit'])) ?></span>
                        <span class="ledger-bal"><?= e(money($r['balance'])) ?></span>
                    </div>
                <?php endforeach ?>
                <?php if (abs($statement['opening']) > 0.004): ?>
                    <div class="ledger-row opening">
                        <span class="ledger-date"><?= e(date_tr($from)) ?></span>
                        <span class="ledger-desc"><strong>Önceki dönemden devir</strong></span>
                        <span class="ledger-amt"></span>
                        <span class="ledger-bal"><?= e(money($statement['opening'])) ?></span>
                    </div>
                <?php endif ?>
            </div>
        <?php endif ?>
    </section>

    <footer class="public-foot">
        <?php if ($company['address']): ?><div><?= e($company['address']) ?></div><?php endif ?>
        <?php if ($company['footer_note']): ?><div><?= e($company['footer_note']) ?></div><?php endif ?>
        <div>Bu sayfa size özeldir, lütfen başkalarıyla paylaşmayın.</div>
    </footer>
</main>
<script>
document.querySelectorAll('.copy-iban').forEach((b) => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.iban); } catch (e) {
        const t = document.createElement('textarea'); t.value = b.dataset.iban; document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove();
    }
    b.textContent = 'Kopyalandı';
    setTimeout(() => (b.textContent = 'IBAN kopyala'), 2000);
}));
</script>
</body>
</html>
