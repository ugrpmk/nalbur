<?php
use App\Core\Upload;
use App\Services\Quotes;

$logo = (string) setting('company.logo');
$incl = $q['display_vat'] === 'incl';
$hasDisc = (float) $q['discount_total'] > 0;
$showVat = (bool) $q['show_vat'];
$it2 = Quotes::inclTotals($q, $items);
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Fiyat Teklifi <?= e($q['quote_no']) ?></title>
    <style>
        @page { size: A4; margin: 12mm; }
        * { box-sizing: border-box; }
        body { font: 10pt/1.45 system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; color: #1f2124; margin: 0; padding: 16px; }
        .doc { max-width: 190mm; margin: 0 auto; }
        .head { display: flex; justify-content: space-between; gap: 16px; }
        .company { font-size: 9pt; color: #4a4e55; }
        .company strong { font-size: 12pt; color: #1f2124; display: block; }
        .logo { max-height: 60px; max-width: 160px; display: block; margin-bottom: 6px; }
        h1 { font-size: 16pt; margin: 0 0 4px; text-align: right; }
        .muted { color: #6b7079; }
        .meta { text-align: right; font-size: 9pt; }
        .to { border: 1px solid #c9cdd3; padding: 8px 10px; margin-top: 8px; text-align: left; min-width: 240px; }
        table { width: 100%; border-collapse: collapse; }
        .grid { margin-top: 14px; }
        .grid th { background: #26282c; color: #fff; padding: 6px 7px; text-align: left; font-size: 9pt; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .grid td { padding: 6px 7px; border-bottom: 1px solid #dfe2e6; vertical-align: top; }
        .r { text-align: right; white-space: nowrap; }
        .bottom { display: flex; gap: 20px; margin-top: 12px; }
        .bottom > div { flex: 1; }
        .tot td { padding: 4px 7px; }
        .grand td { background: #26282c; color: #fff; font-weight: 700; font-size: 12pt; padding: 8px 7px; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .banks td { padding: 4px 0; border-bottom: 1px solid #dfe2e6; font-size: 9pt; }
        .qr { width: 90px; height: 90px; }
        .noprint { text-align: center; margin-bottom: 12px; }
        .noprint button { font: inherit; padding: 8px 18px; border: 0; border-radius: 6px; background: #26282c; color: #fff; cursor: pointer; }
        @media print { body { padding: 0; } .noprint { display: none; } }
    </style>
</head>
<body>
<div class="noprint"><button type="button" onclick="window.print()">Yazdır</button></div>
<div class="doc">
    <div class="head">
        <div class="company">
            <?php if (logo_url() !== ''): ?><img src="<?= e(logo_url()) ?>" alt="" class="logo"><?php endif ?>
            <strong><?= e($company['title'] ?: $company['name']) ?></strong>
            <?php if ($company['address']): ?><?= nl2br(e($company['address'])) ?><br><?php endif ?>
            <?= e(implode(' · ', array_filter([$company['phone'], $company['email']]))) ?>
        </div>
        <div class="meta">
            <h1>FİYAT TEKLİFİ</h1>
            <div>No: <strong><?= e($q['quote_no']) ?></strong></div>
            <div class="muted">Tarih: <?= e(date_tr($q['quote_date'])) ?></div>
            <?php if ($q['valid_until']): ?><div class="muted">Geçerlilik: <?= e(date_tr($q['valid_until'])) ?></div><?php endif ?>
            <div class="to">
                <div class="muted" style="font-size: 8pt;">SAYIN</div>
                <strong><?= e($q['customer_name']) ?></strong>
                <?php if ($q['customer_phone']): ?><br><?= e(phone_format($q['customer_phone'])) ?><?php endif ?>
                <?php if ($q['customer_email']): ?><br><span class="muted"><?= e($q['customer_email']) ?></span><?php endif ?>
                <?php if ($q['customer_address']): ?><br><span class="muted"><?= e($q['customer_address']) ?></span><?php endif ?>
            </div>
        </div>
    </div>

    <?php if ($q['subject']): ?><p style="margin: 12px 0 0;"><strong>Konu:</strong> <?= e($q['subject']) ?></p><?php endif ?>

    <table class="grid">
        <thead>
            <tr>
                <th>#</th><th>Ürün / hizmet</th><th class="r">Miktar</th><th class="r">Birim fiyat</th><?php if ($showVat): ?><th class="r">KDV</th><?php endif ?>
                <?php if ($hasDisc): ?><th class="r">İsk.</th><?php endif ?>
                <th class="r">Tutar</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $i => $it):
                $d = Quotes::displayLine($q, $it); ?>
                <tr>
                    <td class="muted"><?= $i + 1 ?></td>
                    <td><?= e($it['name']) ?></td>
                    <td class="r"><?= e(qty_format($it['quantity'])) ?> <?= e($it['unit'] ?? '') ?></td>
                    <td class="r"><?= e(money($d['price'])) ?></td>
                    <?php if ($showVat): ?><td class="r">%<?= e(qty_format($it['vat_rate'])) ?></td><?php endif ?>
                    <?php if ($hasDisc): ?><td class="r"><?= (float) $it['discount_rate'] > 0 ? '%' . e(qty_format($it['discount_rate'])) : '' ?></td><?php endif ?>
                    <td class="r"><?= e(money($d['amount'])) ?></td>
                </tr>
            <?php endforeach ?>
        </tbody>
    </table>
    <div class="muted" style="font-size: 8pt; margin-top: 3px;"><?= $showVat ? 'Birim fiyat ve tutarlar KDV ' . ($incl ? 'dahildir' : 'hariçtir') : 'Fiyatlara KDV dahildir' ?>.</div>

    <div class="bottom">
        <div>
            <?php if ($q['notes']): ?><strong>Şartlar ve notlar</strong><div style="font-size: 9pt; margin-top: 4px;"><?= nl2br(e($q['notes'])) ?></div><?php endif ?>
        </div>
        <div>
            <table class="tot">
                <?php if ($showVat): ?>
                    <tr><td>Ara toplam (KDV hariç)</td><td class="r"><?= e(money($q['subtotal'])) ?></td></tr>
                    <?php if ($hasDisc): ?><tr><td>İskonto</td><td class="r">−<?= e(money($q['discount_total'])) ?></td></tr><?php endif ?>
                    <?php foreach ($vat as $rate => [$net, $v]): ?>
                        <tr><td>KDV %<?= e((string) $rate) ?> <span class="muted" style="font-size: 8pt;">(matrah <?= e(money($net)) ?>)</span></td><td class="r"><?= e(money($v)) ?></td></tr>
                    <?php endforeach ?>
                    <tr class="grand"><td>GENEL TOPLAM</td><td class="r"><?= e(money($q['total'])) ?></td></tr>
                <?php else: ?>
                    <?php if ($it2['discount'] > 0): ?>
                        <tr><td>Ara toplam</td><td class="r"><?= e(money($it2['gross'])) ?></td></tr>
                        <tr><td>İskonto</td><td class="r">−<?= e(money($it2['discount'])) ?></td></tr>
                    <?php endif ?>
                    <tr class="grand"><td>GENEL TOPLAM <small style="font-weight: 400;">(KDV dahil)</small></td><td class="r"><?= e(money($q['total'])) ?></td></tr>
                <?php endif ?>
            </table>
        </div>
    </div>

    <div class="bottom">
        <div>
            <?php if ($banks): ?>
                <strong>Banka hesaplarımız</strong>
                <table class="banks">
                    <?php foreach ($banks as $b): ?>
                        <tr><td><strong><?= e($b['bank_name']) ?></strong><?= $b['branch'] ? ' · ' . e($b['branch']) : '' ?> <span class="muted"><?= e($b['account_holder']) ?></span></td>
                            <td class="r" style="font-family: ui-monospace, Consolas, monospace;"><?= e(format_iban($b['iban'])) ?></td></tr>
                    <?php endforeach ?>
                </table>
            <?php endif ?>
            <?php if ($company['footer_note']): ?><p class="muted" style="font-size: 9pt;"><?= e($company['footer_note']) ?></p><?php endif ?>
        </div>
        <div style="flex: 0 0 auto; text-align: center;">
            <img src="<?= $qr ?>" alt="" class="qr"><div class="muted" style="font-size: 7.5pt; max-width: 110px;">Teklifi telefonunuzda görmek için okutun.</div>
        </div>
    </div>
</div>
<?php if (!empty($autoPrint)): ?><script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script><?php endif ?>
</body>
</html>
