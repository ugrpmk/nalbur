<?php
use App\Services\Barcode;

$w = (float) $paper['w'];
$h = (float) $paper['h'];
$perPage = $roll ? 1 : $paper['cols'] * $paper['rows'];
$cells = array_merge(array_fill(0, $skip, null), $labels);
$pages = $cells ? array_chunk($cells, $perPage) : [];
$mm = fn (float $v) => rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.') . 'mm';
$today = date('d.m.Y');
$svgCache = [];
$bc = function (array $p) use (&$svgCache) {
    $code = (string) ($p['barcode'] ?: $p['stock_code']);
    return $svgCache[$code] ??= ['svg' => Barcode::svg($code), 'text' => $code];
};
$price = function (array $p): array {
    $s = number_format((float) $p['sale_price'], 2, ',', '.');
    [$int, $dec] = explode(',', $s);
    return [$int, $dec];
};
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Etiketler (<?= count($labels) ?>)</title>
    <style>
        @page { size: <?= $roll ? $mm($w) . ' ' . $mm($h) : 'A4' ?>; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; color: #000; font-family: Arial, "Helvetica Neue", "DejaVu Sans", sans-serif; }
        body { background: #e9eaec; }
        .sheet {
            position: relative; background: #fff; overflow: hidden; margin: 10mm auto; box-shadow: 0 1px 6px rgba(0,0,0,.18);
            width: <?= $roll ? $mm($w) : '210mm' ?>; height: <?= $roll ? $mm($h) : '297mm' ?>;
        }
        .grid {
            position: absolute; display: grid;
            top: <?= $mm(($roll ? 0 : (float) $paper['top']) + $opts['offsetY']) ?>; left: <?= $mm(($roll ? 0 : (float) $paper['left']) + $opts['offsetX']) ?>;
            grid-template-columns: repeat(<?= $roll ? 1 : (int) $paper['cols'] ?>, <?= $mm($w) ?>);
            grid-auto-rows: <?= $mm($h) ?>;
            column-gap: <?= $mm((float) $paper['gx']) ?>; row-gap: <?= $mm((float) $paper['gy']) ?>;
        }
        .lb { width: <?= $mm($w) ?>; height: <?= $mm($h) ?>; padding: <?= $mm(max(1.2, $h * 0.07)) ?> <?= $mm(max(1.5, $w * 0.05)) ?>; overflow: hidden; display: flex; flex-direction: column; }
        .nm { font-weight: 700; line-height: 1.15; overflow: hidden; display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; word-break: break-word; }
        .bc { display: block; width: 100%; height: 100%; }
        .bcbox { flex: 1 1 auto; min-height: 0; }
        .small { font-size: <?= $mm(max(1.6, $h * 0.07)) ?>; line-height: 1.2; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }

        /* Raf fiyat etiketi */
        .shelf .nm { font-size: <?= $mm(max(2.2, min($h * 0.105, $w * 0.065))) ?>; }
        .shelf .pr { flex: 1 1 auto; min-height: 0; display: flex; align-items: center; justify-content: flex-end; gap: .4mm; font-weight: 800; line-height: 1; letter-spacing: -.02em; white-space: nowrap; }
        .shelf .pr .i { font-size: <?= $mm(min($h * 0.3, $w * 0.17)) ?>; }
        .shelf .pr .d { font-size: <?= $mm(min($h * 0.14, $w * 0.08)) ?>; align-self: flex-start; margin-top: <?= $mm($h * 0.06) ?>; }
        .shelf .pr .u { font-size: <?= $mm(min($h * 0.08, $w * 0.05)) ?>; font-weight: 600; align-self: flex-end; margin-bottom: <?= $mm($h * 0.04) ?>; }
        .shelf .ft { flex: 0 0 auto; display: flex; align-items: flex-end; gap: 1.5mm; height: <?= $mm($h * 0.24) ?>; }
        .shelf .ft .bcwrap { width: 52%; height: 100%; display: flex; flex-direction: column; min-height: 0; }
        .shelf .ft .bcwrap .small { flex: 0 0 auto; }
        .shelf .ft .meta { flex: 1; text-align: right; min-width: 0; }

        /* Ürün barkod etiketi */
        .barcode .nm, .barcode .num, .barcode .p { flex: 0 0 auto; }
        .barcode .nm { font-size: <?= $mm(max(1.8, min($h * 0.1, $w * 0.06))) ?>; -webkit-line-clamp: <?= $h < 26 ? 1 : 2 ?>; margin-bottom: .6mm; }
        .barcode .bcbox { padding: 0 <?= $mm($w * 0.03) ?>; }
        .barcode .num { text-align: center; font-size: <?= $mm(max(1.7, $h * 0.085)) ?>; letter-spacing: .04em; line-height: 1.1; margin-top: .3mm; white-space: nowrap; }
        .barcode .p { text-align: center; font-weight: 800; font-size: <?= $mm(max(2, min($h * 0.12, $w * 0.09))) ?>; line-height: 1.1; white-space: nowrap; }

        .noprint { position: sticky; top: 0; z-index: 2; font: 14px/1.4 system-ui, sans-serif; text-align: center; padding: 10px; background: #26282c; color: #fff; }
        .noprint button { font: inherit; padding: 7px 18px; border: 0; border-radius: 6px; background: #fff; color: #26282c; cursor: pointer; margin-left: 10px; font-weight: 600; }
        @media screen { .lb { outline: 1px dashed #c9ccd1; outline-offset: -1px; } .lb.empty { background: repeating-linear-gradient(45deg, #fafafa, #fafafa 4px, #f0f0f0 4px, #f0f0f0 8px); } }
        @media print {
            body { background: #fff; }
            .noprint { display: none; }
            .sheet { margin: 0; box-shadow: none; page-break-after: always; break-after: page; }
            .sheet:last-child { page-break-after: auto; break-after: auto; }
        }
    </style>
</head>
<body>
<div class="noprint">
    <?= count($labels) ?> etiket · <?= count($pages) ?> sayfa<?= $roll ? '' : ' A4' ?>
    <?= $skip ? ' · ilk ' . $skip . ' etiket boş bırakıldı' : '' ?>
    <button type="button" onclick="window.print()">Yazdır</button>
    <div style="font-size: 12px; opacity: .8; margin-top: 4px">Yazdırırken ölçeği <strong>%100 / Gerçek boyut</strong> seçin, “Sayfaya sığdır” kapalı olsun.</div>
</div>
<?php if (!$labels): ?>
    <p style="text-align:center; font: 15px system-ui; margin-top: 40px">Yazdırılacak etiket yok.</p>
<?php endif ?>
<?php foreach ($pages as $page): ?>
    <div class="sheet">
        <div class="grid">
            <?php foreach ($page as $p): ?>
                <?php if ($p === null): ?>
                    <div class="lb empty"></div>
                    <?php continue; ?>
                <?php endif ?>
                <?php [$int, $dec] = $price($p); $b = $bc($p); $unit = (string) ($p['unit_short'] ?? ''); ?>
                <?php if ($template === 'shelf'): ?>
                    <div class="lb shelf">
                        <div class="nm"><?= e($p['name']) ?></div>
                        <div class="pr"><span class="i"><?= e($int) ?></span><span class="d">,<?= e($dec) ?> TL</span><?php if ($unit): ?><span class="u">/<?= e($unit) ?></span><?php endif ?></div>
                        <div class="ft">
                            <?php if ($opts['barcode'] && $b['svg'] && $w >= 50): ?>
                                <div class="bcwrap"><div class="bcbox"><?= $b['svg'] ?></div><div class="small" style="text-align:center"><?= e($b['text']) ?></div></div>
                            <?php endif ?>
                            <div class="meta">
                                <?php if ($opts['code']): ?><div class="small"><?= e($p['stock_code']) ?></div><?php endif ?>
                                <?php if ($opts['date']): ?><div class="small"><?= e($today) ?></div><?php endif ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="lb barcode">
                        <div class="nm"><?= e($p['name']) ?></div>
                        <?php if ($b['svg']): ?>
                            <div class="bcbox"><?= $b['svg'] ?></div>
                        <?php else: ?>
                            <div class="bcbox small">Barkod yazdırılamıyor</div>
                        <?php endif ?>
                        <div class="num"><?= e($b['text']) ?></div>
                        <?php if ($opts['price']): ?><div class="p"><?= e($int) ?>,<?= e($dec) ?> TL</div><?php endif ?>
                    </div>
                <?php endif ?>
            <?php endforeach ?>
        </div>
    </div>
<?php endforeach ?>
</body>
</html>
