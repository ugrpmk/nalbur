<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Options as CsvOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;

/**
 * Excel (xlsx/csv) ile ürün içe/dışa aktarma.
 * Aynı şablon dışa aktarılıp düzenlenerek tekrar yüklenebilir (toplu fiyat güncelleme).
 */
final class ProductImport
{
    /** alan => [başlık, maliyet yetkisi gerekir mi] */
    public const COLUMNS = [
        'stock_code' => ['Stok Kodu', false],
        'barcode' => ['Barkod', false],
        'name' => ['Ürün Adı', false],
        'brand' => ['Marka', false],
        'category' => ['Kategori', false],
        'unit' => ['Birim', false],
        'vat' => ['KDV %', false],
        'cost_price' => ['Maliyet', true],
        'cost_currency' => ['Para Birimi', true],
        'cost_includes_vat' => ['Maliyete KDV Dahil', true],
        'profit_rate' => ['Kâr %', true],
        'sale_price' => ['Satış Fiyatı', false],
        'shelf' => ['Raf', false],
        'is_active' => ['Aktif', false],
    ];

    private const ALIASES = [
        'stokkodu' => 'stock_code', 'kod' => 'stock_code', 'urunkodu' => 'stock_code',
        'barkod' => 'barcode', 'barkodno' => 'barcode', 'ean' => 'barcode',
        'urunadi' => 'name', 'ad' => 'name', 'urun' => 'name', 'aciklama' => 'name', 'stokadi' => 'name',
        'marka' => 'brand',
        'kategori' => 'category', 'grup' => 'category',
        'birim' => 'unit',
        'kdv' => 'vat', 'kdvorani' => 'vat',
        'maliyet' => 'cost_price', 'alisfiyati' => 'cost_price', 'gelisfiyati' => 'cost_price', 'alis' => 'cost_price',
        'parabirimi' => 'cost_currency', 'doviz' => 'cost_currency', 'dovizcinsi' => 'cost_currency',
        'maliyetekdvdahil' => 'cost_includes_vat', 'kdvdahil' => 'cost_includes_vat',
        'kar' => 'profit_rate', 'karorani' => 'profit_rate',
        'satisfiyati' => 'sale_price', 'satis' => 'sale_price', 'fiyat' => 'sale_price', 'etiketfiyati' => 'sale_price',
        'raf' => 'shelf', 'rafyeri' => 'shelf',
        'aktif' => 'is_active', 'durum' => 'is_active',
    ];

    public static function headers(bool $canCost): array
    {
        $out = [];
        foreach (self::COLUMNS as $key => [$label, $needCost]) {
            if (!$needCost || $canCost) {
                $out[$key] = $label;
            }
        }
        return $out;
    }

    // ---- Dışa aktarma ----

    public static function export(bool $canCost, bool $templateOnly, string $filename): void
    {
        $headers = self::headers($canCost);
        $writer = new XlsxWriter();
        $writer->openToBrowser($filename);
        $bold = (new Style())->setFontBold()->setBackgroundColor('E6E8EB');
        $writer->addRow(Row::fromValues(array_values($headers), $bold));

        if ($templateOnly) {
            $sample = [
                'stock_code' => '', 'barcode' => '8690000000001', 'name' => 'Örnek: Matkap Ucu 6 mm', 'brand' => 'Bosch',
                'category' => 'El Aletleri', 'unit' => 'Adet', 'vat' => 20, 'cost_price' => 2.5, 'cost_currency' => 'USD',
                'cost_includes_vat' => 'H', 'profit_rate' => 35, 'sale_price' => '', 'shelf' => 'A3', 'is_active' => 'E',
            ];
            $writer->addRow(Row::fromValues(array_values(array_intersect_key($sample, $headers))));
        } else {
            $stmt = DB::query(ProductRepo::SELECT . ' ORDER BY p.name');
            while ($p = $stmt->fetch()) {
                $row = [
                    'stock_code' => $p['stock_code'],
                    'barcode' => (string) $p['barcode'],
                    'name' => $p['name'],
                    'brand' => (string) $p['brand'],
                    'category' => (string) $p['category_name'],
                    'unit' => (string) $p['unit_name'],
                    'vat' => (float) $p['vat_rate'],
                    'cost_price' => (float) $p['cost_price'],
                    'cost_currency' => $p['cost_currency'] === 'TRY' ? 'TL' : $p['cost_currency'],
                    'cost_includes_vat' => $p['cost_includes_vat'] ? 'E' : 'H',
                    'profit_rate' => $p['price_mode'] === 'auto' ? (float) $p['profit_rate'] : '',
                    'sale_price' => $p['price_mode'] === 'manual' || !$canCost ? (float) $p['sale_price'] : '',
                    'shelf' => (string) $p['shelf'],
                    'is_active' => $p['is_active'] ? 'E' : 'H',
                ];
                // "=" ile başlayan metin Excel'de formül olarak çalışmasın diye düz metin hücresi yazılır
                $cells = array_map(
                    fn ($v) => is_string($v) && $v !== '' && $v[0] === '=' ? new StringCell($v, null) : Cell::fromValue($v),
                    array_values(array_intersect_key($row, $headers))
                );
                $writer->addRow(new Row($cells));
            }
        }
        $writer->close();
        exit;
    }

    // ---- İçe aktarma ----

    /** Dosyayı okur, sütunları eşler. @return array{columns: array, rows: array<int, array>} */
    public static function read(string $path, string $ext): array
    {
        if ($ext === 'csv') {
            $sample = (string) file_get_contents($path, false, null, 0, 4096);
            $opts = new CsvOptions();
            $opts->FIELD_DELIMITER = substr_count($sample, ';') > substr_count($sample, ',') ? ';' : ',';
            $reader = new CsvReader($opts);
        } else {
            $reader = new XlsxReader();
        }
        $reader->open($path);
        $columns = null;
        $rows = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $i => $row) {
                $cells = array_map(fn ($c) => $c instanceof \DateTimeInterface ? $c->format('Y-m-d') : $c, $row->toArray());
                if ($columns === null) {
                    $columns = self::mapHeaders($cells);
                    continue;
                }
                $data = [];
                foreach ($columns as $idx => $key) {
                    $data[$key] = $cells[$idx] ?? '';
                }
                if (implode('', array_map(fn ($v) => trim((string) $v), $data)) === '') {
                    continue;
                }
                $data['_line'] = $i;
                $rows[] = $data;
                if (count($rows) > 20000) {
                    break;
                }
            }
            break; // sadece ilk sayfa
        }
        $reader->close();
        return ['columns' => $columns ?? [], 'rows' => $rows];
    }

    private static function mapHeaders(array $cells): array
    {
        $map = [];
        $labels = [];
        foreach (self::COLUMNS as $k => [$label]) {
            $labels[self::norm($label)] = $k;
        }
        foreach ($cells as $idx => $h) {
            $n = self::norm((string) $h);
            $key = $labels[$n] ?? self::ALIASES[$n] ?? null;
            if ($key && !in_array($key, $map, true)) {
                $map[$idx] = $key;
            }
        }
        return $map;
    }

    private static function norm(string $s): string
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = strtr($s, ['ı' => 'i', 'İ' => 'i', 'ğ' => 'g', 'ü' => 'u', 'ş' => 's', 'ö' => 'o', 'ç' => 'c', 'â' => 'a', 'î' => 'i']);
        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    /**
     * Satırı ProductService girdisine çevirir ve mevcut ürünü bulur.
     * @return array{in: array, old: ?array, error: ?string, action: string}
     */
    public static function prepare(array $r, bool $canCost, array $lookups): array
    {
        $has = fn (string $k) => array_key_exists($k, $r) && trim((string) $r[$k]) !== '';
        $val = fn (string $k) => trim((string) ($r[$k] ?? ''));

        $old = null;
        if ($has('stock_code')) {
            $old = DB::one('SELECT * FROM products WHERE stock_code = ?', [strtoupper($val('stock_code'))]);
        }
        if (!$old && $has('barcode')) {
            $old = DB::one('SELECT * FROM products WHERE barcode = ?', [ProductCodes::normalizeBarcode($val('barcode'))]);
        }

        $in = [];
        foreach (['stock_code', 'barcode', 'name', 'brand', 'shelf'] as $k) {
            if ($has($k)) {
                $in[$k] = $val($k);
            }
        }
        if (!$old && !$has('name')) {
            return ['in' => $in, 'old' => null, 'error' => 'Ürün adı boş', 'action' => 'error'];
        }

        if ($has('category')) {
            $in['category_id'] = $lookups['categories'][mb_strtolower($val('category'))] ?? ('new:' . $val('category'));
        }
        if ($has('unit')) {
            $u = mb_strtolower($val('unit'));
            $unitId = $lookups['units'][$u] ?? null;
            if (!$unitId) {
                return ['in' => $in, 'old' => $old, 'error' => 'Birim tanımlı değil: ' . $val('unit'), 'action' => 'error'];
            }
            $in['unit_id'] = $unitId;
        }
        if ($has('vat')) {
            $rate = number_format(self::num($r['vat']), 2, '.', '');
            $vatId = $lookups['vat'][$rate] ?? null;
            if (!$vatId) {
                return ['in' => $in, 'old' => $old, 'error' => 'KDV oranı tanımlı değil: %' . $val('vat'), 'action' => 'error'];
            }
            $in['vat_rate_id'] = $vatId;
        }
        if ($has('is_active')) {
            $in['is_active'] = self::bool($val('is_active')) ? 1 : 0;
        }

        if ($canCost) {
            if ($has('cost_price')) {
                $in['cost_price'] = (string) self::num($r['cost_price']);
            }
            if ($has('cost_currency')) {
                $c = strtoupper($val('cost_currency'));
                $c = in_array($c, ['TL', 'TRY', '₺'], true) ? 'TRY' : ($c === '$' ? 'USD' : ($c === '€' ? 'EUR' : $c));
                if (!array_key_exists($c, Rates::CURRENCIES)) {
                    return ['in' => $in, 'old' => $old, 'error' => 'Para birimi TL, USD veya EUR olmalı', 'action' => 'error'];
                }
                $in['cost_currency'] = $c;
            }
            if ($has('cost_includes_vat')) {
                $in['cost_includes_vat'] = self::bool($val('cost_includes_vat')) ? 1 : 0;
            }
            if ($has('profit_rate')) {
                $in['profit_rate'] = (string) self::num($r['profit_rate']);
                $in['price_mode'] = 'auto';
            } elseif ($has('sale_price')) {
                $in['sale_price'] = (string) self::num($r['sale_price']);
                $in['price_mode'] = 'manual';
            } elseif (!$old) {
                $catProfit = null;
                if (isset($in['category_id']) && is_int($in['category_id'])) {
                    $catProfit = $lookups['category_profit'][$in['category_id']] ?? null;
                }
                $in['profit_rate'] = (string) ($catProfit ?? \App\Core\Settings::get('price.default_profit'));
                $in['price_mode'] = 'auto';
            }
        } elseif ($has('sale_price')) {
            $in['sale_price'] = (string) self::num($r['sale_price']);
        }

        return ['in' => $in, 'old' => $old, 'error' => null, 'action' => $old ? 'update' : 'create'];
    }

    public static function lookups(): array
    {
        $l = ['categories' => [], 'category_profit' => [], 'units' => [], 'vat' => []];
        foreach (DB::all('SELECT id, name, default_profit_rate FROM product_categories') as $c) {
            $l['categories'][mb_strtolower($c['name'])] = (int) $c['id'];
            $l['category_profit'][(int) $c['id']] = $c['default_profit_rate'];
        }
        foreach (DB::all('SELECT id, name, short_name FROM units') as $u) {
            $l['units'][mb_strtolower($u['name'])] = (int) $u['id'];
            $l['units'][mb_strtolower($u['short_name'])] = (int) $u['id'];
        }
        $l['units']['adet'] ??= null;
        $l['units']['ad.'] = $l['units']['ad'] ?? $l['units']['adet'];
        $l['units']['mt'] = $l['units']['m'] ?? null;
        $l['units']['m2'] = $l['units']['m²'] ?? null;
        $l['units']['m3'] = $l['units']['m³'] ?? null;
        $l['units'] = array_filter($l['units']);
        foreach (DB::all('SELECT id, rate FROM vat_rates ORDER BY is_active DESC, is_default DESC') as $v) {
            $l['vat'][number_format((float) $v['rate'], 2, '.', '')] ??= (int) $v['id'];
        }
        return $l;
    }

    public static function num(mixed $v): float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $v = str_replace(['TL', '₺', '$', '€', '%', ' '], '', (string) $v);
        return parse_decimal($v);
    }

    private static function bool(string $v): bool
    {
        return in_array(mb_strtolower($v), ['e', 'evet', '1', 'x', 'true', 'var', 'aktif', 'dahil'], true);
    }
}
