<?php
use App\Services\Quotes;

$incl = $q['display_vat'] === 'incl';
$hasDisc = (float) $q['discount_total'] > 0;
$showVat = (bool) $q['show_vat'];
$it2 = Quotes::inclTotals($q, $items);
?>
<style>
    body { font-family: dejavusans; font-size: 8.5pt; color: #1f2124; }
    .head td { vertical-align: top; }
    .company { font-size: 8pt; color: #4a4e55; line-height: 1.45; }
    .company strong { font-size: 11pt; color: #1f2124; }
    h1 { font-size: 15pt; margin: 0; font-weight: bold; }
    .muted { color: #6b7079; }
    .grid { width: 100%; border-collapse: collapse; margin-top: 5mm; }
    .grid th { background: #26282c; color: #fff; font-weight: bold; padding: 1.8mm 2mm; text-align: left; font-size: 8pt; }
    .grid td { padding: 1.8mm 2mm; border-bottom: 0.2mm solid #dfe2e6; vertical-align: top; }
    .r, .grid th.r { text-align: right; }
    .grid th.c { text-align: center; }
    .c { text-align: center; }
    .nowrap { white-space: nowrap; }
    .tot td { padding: 1.2mm 2mm; }
    .grand td { background: #26282c; color: #fff; font-weight: bold; font-size: 11pt; padding: 2.5mm 2mm; }
    .banks td { padding: 1.4mm 2mm; border-bottom: 0.2mm solid #dfe2e6; }
    .notes { font-size: 8pt; color: #33363b; line-height: 1.5; }
</style>

<table width="100%" class="head">
    <tr>
        <td width="55%">
            <?php if ($company['logo_path']): ?>
                <img src="<?= e($company['logo_path']) ?>" style="max-height: 20mm; max-width: 45mm;"><br>
            <?php endif ?>
            <div class="company">
                <strong><?= e($company['title'] ?: $company['name']) ?></strong><br>
                <?php if ($company['address']): ?><?= nl2br(e($company['address'])) ?><br><?php endif ?>
                <?= e(implode(' · ', array_filter([$company['phone'], $company['email']]))) ?>
            </div>
        </td>
        <td width="45%" class="r">
            <h1>FİYAT TEKLİFİ</h1>
            <div class="muted">No: <strong style="color:#1f2124"><?= e($q['quote_no']) ?></strong></div>
            <div class="muted">Tarih: <?= e(date_tr($q['quote_date'])) ?></div>
            <?php if ($q['valid_until']): ?><div class="muted">Geçerlilik: <?= e(date_tr($q['valid_until'])) ?></div><?php endif ?>
            <br>
            <table width="100%" style="border-collapse: collapse;"><tr><td style="text-align: left; padding: 3mm; border: 0.3mm solid #c9cdd3;">
                <div class="muted" style="font-size: 7.5pt;">SAYIN</div>
                <strong style="font-size: 10pt;"><?= e($q['customer_name']) ?></strong><br>
                <?php if ($q['customer_phone']): ?><?= e(phone_format($q['customer_phone'])) ?><br><?php endif ?>
                <?php if ($q['customer_email']): ?><span class="muted"><?= e($q['customer_email']) ?></span><br><?php endif ?>
                <?php if ($q['customer_address']): ?><span class="muted"><?= e($q['customer_address']) ?></span><?php endif ?>
            </td></tr></table>
        </td>
    </tr>
</table>

<?php if ($q['subject']): ?>
    <p style="margin: 5mm 0 0;"><strong>Konu:</strong> <?= e($q['subject']) ?></p>
<?php endif ?>

<table class="grid">
    <thead>
        <tr>
            <th width="5%" class="c">#</th>
            <th>Ürün / hizmet</th>
            <th width="11%" class="r">Miktar</th>
            <th width="14%" class="r">Birim fiyat</th>
            <?php if ($showVat): ?><th width="7%" class="r">KDV</th><?php endif ?>
            <?php if ($hasDisc): ?><th width="7%" class="r">İsk.</th><?php endif ?>
            <th width="15%" class="r">Tutar</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $i => $it):
            $d = Quotes::displayLine($q, $it); ?>
            <tr>
                <td class="c muted"><?= $i + 1 ?></td>
                <td><?= e($it['name']) ?></td>
                <td class="r nowrap"><?= e(qty_format($it['quantity'])) ?> <?= e($it['unit'] ?? '') ?></td>
                <td class="r nowrap"><?= e(money($d['price'])) ?></td>
                <?php if ($showVat): ?><td class="r nowrap">%<?= e(qty_format($it['vat_rate'])) ?></td><?php endif ?>
                <?php if ($hasDisc): ?><td class="r nowrap"><?= (float) $it['discount_rate'] > 0 ? '%' . e(qty_format($it['discount_rate'])) : '' ?></td><?php endif ?>
                <td class="r nowrap"><?= e(money($d['amount'])) ?></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>
<div class="muted" style="font-size: 7pt; margin-top: 1mm;"><?= $showVat ? 'Birim fiyat ve tutarlar KDV ' . ($incl ? 'dahildir' : 'hariçtir') : 'Fiyatlara KDV dahildir' ?>.</div>

<table width="100%" style="margin-top: 4mm;">
    <tr>
        <td width="56%" style="vertical-align: top; padding-right: 5mm;">
            <?php if ($q['notes']): ?>
                <strong>Şartlar ve notlar</strong>
                <div class="notes" style="margin-top: 1.5mm;"><?= nl2br(e($q['notes'])) ?></div>
            <?php endif ?>
        </td>
        <td width="44%" style="vertical-align: top;">
            <table width="100%" class="tot" style="border-collapse: collapse;">
                <?php if ($showVat): ?>
                    <tr><td>Ara toplam (KDV hariç)</td><td class="r nowrap"><?= e(money($q['subtotal'])) ?></td></tr>
                    <?php if ($hasDisc): ?><tr><td>İskonto</td><td class="r nowrap">−<?= e(money($q['discount_total'])) ?></td></tr><?php endif ?>
                    <?php foreach ($vat as $rate => [$net, $v]): ?>
                        <tr><td>KDV %<?= e((string) $rate) ?> <span class="muted" style="font-size: 7pt;">(matrah <?= e(money($net)) ?>)</span></td><td class="r nowrap"><?= e(money($v)) ?></td></tr>
                    <?php endforeach ?>
                    <tr class="grand"><td>GENEL TOPLAM</td><td class="r nowrap"><?= e(money($q['total'])) ?></td></tr>
                <?php else: ?>
                    <?php if ($it2['discount'] > 0): ?>
                        <tr><td>Ara toplam</td><td class="r nowrap"><?= e(money($it2['gross'])) ?></td></tr>
                        <tr><td>İskonto</td><td class="r nowrap">−<?= e(money($it2['discount'])) ?></td></tr>
                    <?php endif ?>
                    <tr class="grand"><td>GENEL TOPLAM <span style="font-size: 7.5pt; font-weight: normal;">(KDV dahil)</span></td><td class="r nowrap"><?= e(money($q['total'])) ?></td></tr>
                <?php endif ?>
            </table>
        </td>
    </tr>
</table>

<br>
<table width="100%">
    <tr>
        <td width="72%" style="vertical-align: top; padding-right: 4mm;">
            <?php if ($banks): ?>
                <strong>Banka hesaplarımız</strong>
                <table width="100%" class="banks" style="border-collapse: collapse; margin-top: 1.5mm;">
                    <?php foreach ($banks as $b): ?>
                        <tr>
                            <td><strong><?= e($b['bank_name']) ?></strong><?= $b['branch'] ? ' · ' . e($b['branch']) : '' ?><br>
                                <span class="muted"><?= e($b['account_holder']) ?></span></td>
                            <td class="r nowrap" style="font-family: dejavusansmono; font-size: 8pt;"><?= e(format_iban($b['iban'])) ?></td>
                        </tr>
                    <?php endforeach ?>
                </table>
            <?php endif ?>
            <?php if ($company['footer_note']): ?><p class="muted" style="margin-top: 3mm;"><?= e($company['footer_note']) ?></p><?php endif ?>
        </td>
        <td width="28%" style="vertical-align: top;">
            <table width="100%">
                <tr>
                    <td width="26mm"><img src="<?= $qr ?>" style="width: 24mm; height: 24mm;"></td>
                </tr>
                <tr><td class="muted" style="font-size: 7pt;">Teklifi telefonunuzda görmek için karekodu okutun.</td></tr>
            </table>
        </td>
    </tr>
</table>
