<?php
use App\Services\Ledger;

$rows = $statement['rows'];
$bal = (float) $statement['closing'];
$period = ($from ? date_tr($from) : 'Başlangıç') . ' – ' . ($to ? date_tr($to) : date_tr(date('Y-m-d')));
?>
<style>
    body { font-family: dejavusans; font-size: 8.5pt; color: #1f2124; }
    .head td { vertical-align: top; }
    .company { font-size: 8pt; color: #4a4e55; line-height: 1.45; }
    .company strong { font-size: 11pt; color: #1f2124; }
    h1 { font-size: 15pt; margin: 0; font-weight: bold; }
    .muted { color: #6b7079; }
    
    .grid { width: 100%; border-collapse: collapse; margin-top: 4mm; }
    .grid th { background: #26282c; color: #fff; font-weight: bold; padding: 1.8mm 2mm; text-align: left; font-size: 8pt; }
    .grid td { padding: 1.6mm 2mm; border-bottom: 0.2mm solid #dfe2e6; vertical-align: top; }
    .grid tr.items td { padding-top: 0; color: #4a4e55; font-size: 7.5pt; }
    .grid tr.has-items td { border-bottom: none; }
    .r { text-align: right; }
    .nowrap { white-space: nowrap; }
    .sum td { font-weight: bold; background: #eceef1; border-bottom: none; }
    .debt { color: #a1281c; }
    .total-box { background: #26282c; color: #fff; padding: 3mm 4mm; }
    .total-box .v { font-size: 15pt; font-weight: bold; }
    .banks td { padding: 1.4mm 2mm; border-bottom: 0.2mm solid #dfe2e6; }
    .items-tbl { width: 100%; border-collapse: collapse; }
    .items-tbl td { padding: 0.4mm 0; border: none; font-size: 7.5pt; color: #4a4e55; }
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
                <?php if ($company['tax_number']): ?><br><?= e(trim($company['tax_office'] . ' V.D. ' . $company['tax_number'])) ?><?php endif ?>
            </div>
        </td>
        <td width="45%" class="r">
            <h1>HESAP EKSTRESİ</h1>
            <div class="muted">Düzenleme: <?= e(date('d.m.Y H:i')) ?></div>
            <div class="muted">Dönem: <?= e($period) ?></div>
            <br>
            <table width="100%" class="box" style="border-collapse: collapse;"><tr><td style="text-align: left; padding: 3mm; border: 0.3mm solid #c9cdd3;">
                <div class="muted" style="font-size: 7.5pt;">SAYIN</div>
                <strong style="font-size: 10pt;"><?= e($c['name']) ?></strong><br>
                <?php if ($c['phone']): ?><?= e(phone_format($c['phone'])) ?><br><?php endif ?>
                <?php if ($c['address']): ?><span class="muted"><?= e($c['address']) ?></span><br><?php endif ?>
                <?php if ($c['tax_number']): ?><span class="muted"><?= e(trim($c['tax_office'] . ' ' . $c['tax_number'])) ?></span><?php endif ?>
            </td></tr></table>
        </td>
    </tr>
</table>

<table class="grid">
    <thead>
        <tr>
            <th width="13%">Tarih</th>
            <th width="13%">Belge</th>
            <th>Açıklama</th>
            <th width="13%" class="r">Borç</th>
            <th width="13%" class="r">Alacak</th>
            <th width="14%" class="r">Bakiye</th>
        </tr>
    </thead>
    <tbody>
        <?php if ($from): ?>
            <tr>
                <td class="nowrap"><?= e(date_tr($from)) ?></td>
                <td></td>
                <td><strong>Önceki dönemden devir</strong></td>
                <td class="r"></td>
                <td class="r"></td>
                <td class="r nowrap"><?= e(money($statement['opening'])) ?></td>
            </tr>
        <?php endif ?>
        <?php foreach ($rows as $r): ?>
            <tr<?= !empty($items[(int) $r['id']]) ? ' class="has-items"' : '' ?>>
                <td class="nowrap"><?= e(date_tr($r['trans_date'])) ?></td>
                <td class="nowrap"><?= e($r['doc_no']) ?></td>
                <td>
                    <?= e(Ledger::TYPES[$r['type']]) ?><?= $r['payment_method'] ? ' (' . e(Ledger::METHODS[$r['payment_method']] ?? '') . ')' : '' ?>
                    <?php if ($r['description']): ?> — <?= e($r['description']) ?><?php endif ?>
                    <?php if ($r['due_date']): ?><span class="muted"> · Vade <?= e(date_tr($r['due_date'])) ?></span><?php endif ?>
                </td>
                <td class="r nowrap"><?= (float) $r['debit'] > 0 ? e(money($r['debit'])) : '' ?></td>
                <td class="r nowrap"><?= (float) $r['credit'] > 0 ? e(money($r['credit'])) : '' ?></td>
                <td class="r nowrap"><?= e(money($r['balance'])) ?></td>
            </tr>
            <?php if (!empty($items[(int) $r['id']])): ?>
                <tr>
                    <td colspan="2" style="border-top: none;"></td>
                    <td colspan="4" style="padding-top: 0;">
                        <table class="items-tbl">
                            <?php foreach ($items[(int) $r['id']] as $it):
                                $v = (float) $it['vat_rate'];
                                $unit = (float) $it['unit_price'];
                                $piv = !empty($it['prices_include_vat']);
                                // KDV gösterilmiyorsa birim fiyat KDV dahil, gösteriliyorsa KDV hariç + oran
                                $shown = $showVat ? ($piv ? $unit / (1 + $v / 100) : $unit) : ($piv ? $unit : $unit * (1 + $v / 100)); ?>
                                <tr>
                                    <td><?= e($it['name']) ?></td>
                                    <td class="r nowrap" width="38%"><?= e(qty_format($it['quantity'])) ?> <?= e($it['unit'] ?? '') ?> × <?= e(money($shown)) ?><?= $showVat ? ' + KDV %' . e(qty_format($v)) : '' ?><?= (float) $it['discount_rate'] > 0 ? ' (isk. %' . e(qty_format($it['discount_rate'])) . ')' : '' ?></td>
                                    <td class="r nowrap" width="16%"><?= e(money($it['line_total'])) ?></td>
                                </tr>
                            <?php endforeach ?>
                        </table>
                    </td>
                </tr>
            <?php endif ?>
        <?php endforeach ?>
        <?php if ($items): ?>
            <tr><td colspan="6" class="muted" style="font-size: 7pt; border-bottom: none;">Tutarlar KDV dahildir.</td></tr>
        <?php endif ?>
        <tr class="sum">
            <td colspan="3">Toplam</td>
            <td class="r nowrap"><?= e(money($statement['debit'])) ?></td>
            <td class="r nowrap"><?= e(money($statement['credit'])) ?></td>
            <td class="r nowrap"><?= e(money($bal)) ?></td>
        </tr>
    </tbody>
</table>

<br>
<table width="100%">
    <tr>
        <td width="62%" style="vertical-align: top; padding-right: 4mm;">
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
        <td width="38%" style="vertical-align: top;">
            <table width="100%" style="border-collapse: collapse;"><tr><td class="total-box">
                <div style="font-size: 8pt;"><?= $bal > 0.004 ? 'ÖDENECEK BAKİYE' : ($bal < -0.004 ? 'ALACAK BAKİYENİZ' : 'HESAP KAPALI') ?></div>
                <div style="font-size: 16pt; font-weight: bold;"><?= e(money(abs($bal))) ?></div>
                <?php if ($aging['overdue'] > 0 && !$to): ?>
                    <div style="font-size: 7.5pt;">Vadesi geçen: <?= e(money($aging['overdue'])) ?></div>
                <?php endif ?>
            </td></tr></table>
            <table width="100%" style="margin-top: 3mm;">
                <tr>
                    <td width="30mm"><img src="<?= $qr ?>" style="width: 26mm; height: 26mm;"></td>
                    <td class="muted" style="font-size: 7pt; vertical-align: middle;">Karekodu telefonunuzla okutarak hesabınızı her zaman güncel olarak görebilirsiniz.</td>
                </tr>
            </table>
        </td>
    </tr>
</table>
