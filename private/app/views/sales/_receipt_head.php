<?php
$w = setting('receipt.width') === '58' ? 58 : 80;
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($docTitle) ?></title>
    <style>
        @page { size: <?= $w ?>mm auto; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; }
        body { font: <?= $w === 58 ? '10px' : '11.5px' ?>/1.35 "Courier New", ui-monospace, Consolas, monospace; }
        .rc { width: <?= $w ?>mm; padding: 3mm <?= $w === 58 ? '2mm' : '3.5mm' ?> 6mm; margin: 0 auto; }
        .c { text-align: center; }
        .r { text-align: right; }
        .b { font-weight: 700; }
        .big { font-size: 1.45em; }
        .co { font-size: 1.25em; font-weight: 700; }
        hr { border: 0; border-top: 1px dashed #000; margin: 5px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 0; }
        .it td { padding-top: 3px; }
        .sub td { font-size: .92em; }
        .row { display: flex; justify-content: space-between; gap: 6px; }
        .logo { max-width: 70%; max-height: 22mm; display: block; margin: 0 auto 4px; filter: grayscale(1) contrast(1.4); }
        .cancel { border: 2px solid #000; padding: 3px; margin: 4px 0; text-align: center; font-weight: 700; }
        .noprint { font-family: system-ui, sans-serif; text-align: center; padding: 10px; background: #f0f1f3; }
        .noprint button { font: inherit; padding: 8px 18px; border: 0; border-radius: 6px; background: #26282c; color: #fff; cursor: pointer; }
        @media print { .noprint { display: none; } }
    </style>
</head>
<body>
<div class="noprint"><button type="button" onclick="window.print()">Yazdır</button></div>
<div class="rc">
    <?php if (logo_url() !== ''): ?><img src="<?= e(logo_url()) ?>" alt="" class="logo"><?php endif ?>
    <div class="c co"><?= e($company['title'] ?: $company['name']) ?></div>
    <?php if ($company['address']): ?><div class="c"><?= nl2br(e($company['address'])) ?></div><?php endif ?>
    <?php if ($company['phone']): ?><div class="c">Tel: <?= e($company['phone']) ?></div><?php endif ?>
    <?php if ($company['tax_number']): ?><div class="c"><?= e(trim($company['tax_office'] . ' V.D. ' . $company['tax_number'])) ?></div><?php endif ?>
    <?php if (setting('receipt.header')): ?><div class="c"><?= nl2br(e((string) setting('receipt.header'))) ?></div><?php endif ?>
    <hr>
