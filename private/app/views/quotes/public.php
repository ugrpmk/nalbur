<?php
use App\Core\Upload;
use App\Services\Quotes;

$logo = (string) setting('company.logo');
$incl = $q['display_vat'] === 'incl';
$showVat = (bool) $q['show_vat'];
$it2 = Quotes::inclTotals($q, $items);
$expired = $status === 'expired';
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#26282c">
    <title>Fiyat Teklifi <?= e($q['quote_no']) ?> · <?= e($company['name']) ?></title>
    <link rel="icon" href="<?= e(\App\Services\AppIcon::url(32)) ?>" sizes="32x32">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="public-body">
<main class="public-wrap">
    <header class="public-head">
        <?php if (logo_url() !== ''): ?><img src="<?= e(logo_url()) ?>" alt="<?= e($company['name']) ?>" class="public-logo"><?php endif ?>
        <div>
            <strong><?= e($company['title'] ?: $company['name']) ?></strong>
            <?php if ($company['phone']): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $company['phone'])) ?>" class="d-block small"><?= e($company['phone']) ?></a><?php endif ?>
        </div>
    </header>

    <section class="public-card public-balance">
        <span class="small text-secondary">Sayın <?= e($q['customer_name']) ?> · Teklif <?= e($q['quote_no']) ?> · <?= e(date_tr($q['quote_date'])) ?></span>
        <?php if ($q['subject']): ?><span class="fw-semibold mt-1"><?= e($q['subject']) ?></span><?php endif ?>
        <span class="label">Teklif toplamı (KDV dahil)</span>
        <span class="value"><?= e(money($q['total'])) ?></span>
        <?php if ($q['valid_until']): ?>
            <span class="small <?= $expired ? 'text-danger' : 'text-secondary' ?>"><?= $expired ? 'Teklifin geçerlilik süresi ' . e(date_tr($q['valid_until'])) . ' tarihinde doldu. Güncel fiyat için bize ulaşın.' : e(date_tr($q['valid_until'])) . ' tarihine kadar geçerlidir.' ?></span>
        <?php endif ?>
        <a href="/teklif/<?= e($token) ?>/pdf" class="btn btn-light btn-sm mt-2" target="_blank"><?= icon('file-earmark-pdf') ?> PDF olarak indir</a>
    </section>

    <section class="public-card p-0">
        <h2 class="public-h px-3 pt-3">Kalemler <small class="text-secondary fw-normal">(fiyatlar KDV <?= $incl ? 'dahil' : 'hariç' ?>)</small></h2>
        <div class="ledger">
            <?php foreach ($items as $it):
                $d = Quotes::displayLine($q, $it); ?>
                <div class="ledger-row">
                    <span class="ledger-desc">
                        <strong><?= e($it['name']) ?></strong>
                        <small><?= e(qty_format($it['quantity'])) ?> <?= e($it['unit'] ?? '') ?> × <?= e(money($d['price'])) ?><?= (float) $it['discount_rate'] > 0 ? ' · isk. %' . e(qty_format($it['discount_rate'])) : '' ?><?= $showVat ? ' · KDV %' . e(qty_format($it['vat_rate'])) : '' ?></small>
                    </span>
                    <span class="ledger-amt"><?= e(money($d['amount'])) ?></span>
                </div>
            <?php endforeach ?>
        </div>
        <dl class="totals px-3 pb-3 pt-2 mb-0">
            <?php if ($showVat): ?>
                <dt>Ara toplam (KDV hariç)</dt><dd><?= e(money($q['subtotal'])) ?></dd>
                <?php if ((float) $q['discount_total'] > 0): ?><dt>İskonto</dt><dd>−<?= e(money($q['discount_total'])) ?></dd><?php endif ?>
                <?php foreach ($vat as $rate => [$net, $v]): ?>
                    <dt>KDV %<?= e((string) $rate) ?></dt><dd><?= e(money($v)) ?></dd>
                <?php endforeach ?>
            <?php elseif ($it2['discount'] > 0): ?>
                <dt>Ara toplam</dt><dd><?= e(money($it2['gross'])) ?></dd>
                <dt>İskonto</dt><dd>−<?= e(money($it2['discount'])) ?></dd>
            <?php endif ?>
            <dt class="grand">Genel toplam<?= $showVat ? '' : ' <small class="fw-normal">(KDV dahil)</small>' ?></dt><dd class="grand"><?= e(money($q['total'])) ?></dd>
        </dl>
    </section>

    <?php if ($q['notes']): ?>
        <section class="public-card">
            <h2 class="public-h">Şartlar ve notlar</h2>
            <div class="small"><?= nl2br(e($q['notes'])) ?></div>
        </section>
    <?php endif ?>

    <?php if ($banks): ?>
        <section class="public-card">
            <h2 class="public-h">Banka bilgileri</h2>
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
        </section>
    <?php endif ?>

    <footer class="public-foot">
        <?php if ($company['address']): ?><div><?= e($company['address']) ?></div><?php endif ?>
        <?php if ($company['footer_note']): ?><div><?= e($company['footer_note']) ?></div><?php endif ?>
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
