<style>
    body { font-family: dejavusans; font-size: 9pt; color: #1f2124; }
    .head td { vertical-align: top; }
    .company { font-size: 8pt; color: #4a4e55; line-height: 1.45; }
    .company strong { font-size: 11pt; color: #1f2124; }
    h1 { font-size: 15pt; margin: 0; font-weight: bold; }
    .muted { color: #6b7079; }
    .grid { width: 100%; border-collapse: collapse; margin-top: 5mm; }
    .grid th { background: #26282c; color: #fff; font-weight: bold; padding: 1.8mm 2mm; text-align: left; font-size: 8pt; }
    .grid th.r { text-align: right; }
    .grid td { padding: 2mm; border-bottom: 0.2mm solid #dfe2e6; vertical-align: top; }
    .r { text-align: right; }
</style>

<table width="100%" class="head">
    <tr>
        <td width="55%">
            <?php if ($company['logo_path']): ?><img src="<?= e($company['logo_path']) ?>" style="max-height: 18mm; max-width: 45mm;"><br><?php endif ?>
            <div class="company">
                <strong><?= e($company['title'] ?: $company['name']) ?></strong><br>
                <?php if ($company['address']): ?><?= nl2br(e($company['address'])) ?><br><?php endif ?>
                <?= e(implode(' · ', array_filter([$company['phone'], $company['email']]))) ?>
            </div>
        </td>
        <td width="45%" class="r">
            <h1>SİPARİŞ FORMU</h1>
            <div class="muted">No: <strong style="color:#1f2124"><?= e($o['order_no']) ?></strong></div>
            <div class="muted">Tarih: <?= e(date_tr($o['order_date'])) ?></div>
            <?php if ($o['expected_date']): ?><div class="muted">İstenen teslim: <?= e(date_tr($o['expected_date'])) ?></div><?php endif ?>
            <br>
            <table width="100%" style="border-collapse: collapse;"><tr><td style="text-align: left; padding: 3mm; border: 0.3mm solid #c9cdd3;">
                <div class="muted" style="font-size: 7.5pt;">TOPTANCI</div>
                <strong style="font-size: 10pt;"><?= e($o['supplier_name']) ?></strong>
                <?php if ($o['contact_person']): ?><br><?= e($o['contact_person']) ?><?php endif ?>
                <?php if ($o['supplier_phone']): ?><br><?= e(phone_format($o['supplier_phone'])) ?><?php endif ?>
            </td></tr></table>
        </td>
    </tr>
</table>

<table class="grid">
    <thead><tr><th width="6%">#</th><th>Ürün</th><th width="16%">Barkod / kod</th><th width="14%" class="r">Miktar</th><th width="24%">Not</th></tr></thead>
    <tbody>
        <?php foreach ($items as $i => $it): ?>
            <tr>
                <td class="muted"><?= $i + 1 ?></td>
                <td><?= e($it['name']) ?></td>
                <td class="muted" style="font-size: 7.5pt;"><?= e($it['barcode'] ?: ($it['stock_code'] ?? '')) ?></td>
                <td class="r"><strong><?= e(qty_format($it['quantity'])) ?></strong> <?= e($it['unit'] ?? '') ?></td>
                <td class="muted" style="font-size: 8pt;"><?= e($it['note'] ?? '') ?></td>
            </tr>
        <?php endforeach ?>
    </tbody>
</table>

<?php if ($o['notes']): ?><p style="margin-top: 5mm;"><strong>Not:</strong> <?= nl2br(e($o['notes'])) ?></p><?php endif ?>
