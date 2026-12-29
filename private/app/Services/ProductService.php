<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Logger;

/**
 * Ürün kaydetme kuralları (form, hızlı ekleme ve Excel içe aktarma ortak kullanır).
 */
final class ProductService
{
    /**
     * @param array $in       ham girdi (form alanları)
     * @param array|null $old mevcut ürün (güncellemede)
     * @param bool $canCost   kullanıcı maliyet görebiliyor mu
     * @return array{0: ?int, 1: array} [ürün id, hatalar]
     */
    public static function save(array $in, ?array $old, bool $canCost, string $source = 'manual', ?int $userId = null): array
    {
        $errors = [];
        $has = fn (string $k) => array_key_exists($k, $in);
        $str = fn (string $k, string $def = '') => $has($k) ? trim((string) $in[$k]) : ($old[$k] ?? $def);

        $name = $str('name');
        if ($name === '') {
            $errors['name'] = 'Ürün adı zorunlu.';
        }

        // Barkod
        $barcode = ProductCodes::normalizeBarcode((string) $str('barcode'));
        if (!empty($in['generate_barcode']) && $barcode === '') {
            $barcode = ProductCodes::generateBarcode();
        }
        if ($barcode !== '' && !preg_match('/^[A-Za-z0-9\-\.\/]{3,50}$/', $barcode)) {
            $errors['barcode'] = 'Barkod sadece harf ve rakamdan oluşmalı.';
        } elseif ($barcode !== '' && DB::value('SELECT id FROM products WHERE barcode = ? AND id <> ?', [$barcode, $old['id'] ?? 0])) {
            $errors['barcode'] = 'Bu barkod başka bir üründe kayıtlı.';
        }

        // Stok kodu
        $stockCode = strtoupper((string) $str('stock_code'));
        $autoCode = false;
        if ($stockCode === '') {
            $stockCode = ProductCodes::nextStockCode();
            $autoCode = true;
        } elseif (!preg_match('/^[A-Z0-9\-_.]{1,30}$/', $stockCode)) {
            $errors['stock_code'] = 'Stok kodu en fazla 30 karakter; harf, rakam ve tire kullanılabilir.';
        } elseif (DB::value('SELECT id FROM products WHERE stock_code = ? AND id <> ?', [$stockCode, $old['id'] ?? 0])) {
            $errors['stock_code'] = 'Bu stok kodu başka bir üründe kayıtlı.';
        }

        // Birim ve KDV
        $unitId = (int) $str('unit_id', '0') ?: (int) DB::value('SELECT id FROM units WHERE is_active = 1 ORDER BY sort_order LIMIT 1');
        if (!DB::value('SELECT id FROM units WHERE id = ?', [$unitId])) {
            $errors['unit_id'] = 'Birim seçin.';
        }
        $vatId = (int) $str('vat_rate_id', '0') ?: (int) DB::value('SELECT id FROM vat_rates WHERE is_default = 1 LIMIT 1');
        $vat = DB::one('SELECT * FROM vat_rates WHERE id = ?', [$vatId]);
        if (!$vat) {
            $errors['vat_rate_id'] = 'KDV oranı seçin.';
        }
        $vatRate = (float) ($vat['rate'] ?? 0);

        $categoryId = (int) $str('category_id', '0') ?: null;
        if ($categoryId && !DB::value('SELECT id FROM product_categories WHERE id = ?', [$categoryId])) {
            $categoryId = null;
        }

        // Fiyat
        if ($canCost) {
            $cost = $has('cost_price') ? parse_decimal($in['cost_price']) : (float) ($old['cost_price'] ?? 0);
            $currency = strtoupper((string) $str('cost_currency', 'TRY'));
            if (!array_key_exists($currency, Rates::CURRENCIES)) {
                $currency = 'TRY';
            }
            $costInclVat = $has('cost_includes_vat') ? (int) !empty($in['cost_includes_vat']) : (int) ($old['cost_includes_vat'] ?? 0);
            $mode = $str('price_mode', 'auto') === 'manual' ? 'manual' : 'auto';
            $profit = $has('profit_rate') && $in['profit_rate'] !== '' ? parse_decimal($in['profit_rate']) : (float) ($old['profit_rate'] ?? 0);
        } else {
            $cost = (float) ($old['cost_price'] ?? 0);
            $currency = $old['cost_currency'] ?? 'TRY';
            $costInclVat = (int) ($old['cost_includes_vat'] ?? 0);
            $profit = (float) ($old['profit_rate'] ?? 0);
            $mode = $old ? $old['price_mode'] : 'manual';
            if ($has('sale_price') && $in['sale_price'] !== '') {
                $mode = 'manual';
            }
        }
        if ($cost < 0) {
            $errors['cost_price'] = 'Maliyet negatif olamaz.';
        }
        if ($currency !== 'TRY' && Rates::sell($currency) <= 0) {
            $errors['cost_currency'] = $currency . ' kuru henüz alınamadı. Kurlar sayfasından güncelleyin.';
        }

        $netCost = Pricing::netCostTl($cost, $currency, (bool) $costInclVat, $vatRate);
        // Maliyet girilmeden satış fiyatı yazıldıysa fiyat elle belirlenmiş sayılır (0 TL'ye düşmesin)
        if ($mode === 'auto' && $netCost <= 0 && $has('sale_price') && parse_decimal($in['sale_price']) > 0) {
            $mode = 'manual';
        }
        if ($mode === 'auto') {
            $sale = Pricing::salePrice($netCost, $profit, $vatRate);
        } else {
            $sale = $has('sale_price') ? parse_decimal($in['sale_price']) : (float) ($old['sale_price'] ?? 0);
            if ($sale < 0) {
                $errors['sale_price'] = 'Satış fiyatı negatif olamaz.';
            }
            if ($netCost > 0) {
                $profit = Pricing::profitFromSale($netCost, $sale, $vatRate);
            }
        }

        if ($errors) {
            return [null, $errors];
        }

        // Elle girişte "bosch" yazılırsa kayıtlı "Bosch" kullanılır; aynı üründe yalnız yazımı düzeltmek serbest
        $known = function (string $field, int $max) use ($str, $old, $source): ?string {
            $v = mb_substr(trim((string) $str($field)), 0, $max);
            if ($v !== '' && $source === 'manual' && (!$old || ProductRepo::textKey((string) $old[$field]) !== ProductRepo::textKey($v))) {
                $v = ProductRepo::existingValue($field, $v);
            }
            return $v !== '' ? $v : null;
        };

        $data = [
            'stock_code' => $stockCode,
            'barcode' => $barcode !== '' ? $barcode : null,
            'name' => mb_substr($name, 0, 200),
            'brand' => $known('brand', 100),
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'vat_rate_id' => $vatId,
            'vat_rate' => $vatRate,
            'cost_price' => round($cost, 4),
            'cost_currency' => $currency,
            'cost_includes_vat' => $costInclVat,
            'profit_rate' => max(-99.99, min(99999, round($profit, 2))),
            'price_mode' => $mode,
            'sale_price' => round($sale, 2),
            'shelf' => $known('shelf', 50),
            'notes' => (string) $str('notes') ?: null,
            'is_active' => $has('is_active') ? (int) !empty($in['is_active']) : (int) ($old['is_active'] ?? 1),
            'is_favorite' => $has('is_favorite') ? (int) !empty($in['is_favorite']) : (int) ($old['is_favorite'] ?? 0),
            'track_stock' => $has('track_stock') ? (int) !empty($in['track_stock']) : (int) ($old['track_stock'] ?? 0),
            'min_stock' => $has('min_stock') && $in['min_stock'] !== '' ? parse_decimal($in['min_stock']) : ($has('min_stock') ? null : ($old['min_stock'] ?? null)),
            'max_stock' => $has('max_stock') && $in['max_stock'] !== '' ? parse_decimal($in['max_stock']) : ($has('max_stock') ? null : ($old['max_stock'] ?? null)),
        ];

        $priceChanged = !$old
            || abs((float) $old['cost_price'] - $data['cost_price']) > 0.00001
            || $old['cost_currency'] !== $data['cost_currency']
            || abs((float) $old['profit_rate'] - $data['profit_rate']) > 0.001
            || abs((float) $old['sale_price'] - $data['sale_price']) > 0.001;
        if ($priceChanged) {
            $data['price_updated_at'] = date('Y-m-d H:i:s');
        }

        $id = DB::transaction(function () use ($data, $old, $userId, $autoCode, $stockCode, $priceChanged, $source) {
            if ($old) {
                DB::update('products', $data, 'id = :id', ['id' => $old['id']]);
                $id = (int) $old['id'];
            } else {
                $data['created_by'] = $userId;
                if ($autoCode) {
                    // Sıra kilidi altında yeniden verilir; aynı anda eklenen iki ürün aynı kodu almasın
                    $data['stock_code'] = $stockCode = ProductCodes::nextStockCode();
                }
                $id = DB::insert('products', $data);
            }
            if ($autoCode) {
                ProductCodes::commitStockCode($stockCode);
            }
            if ($priceChanged) {
                ProductRepo::addHistory(array_merge($data, ['id' => $id]), $source, $userId);
            }
            return $id;
        });

        if ($old) {
            $changes = [];
            foreach (['name', 'barcode', 'cost_price', 'cost_currency', 'profit_rate', 'sale_price', 'price_mode', 'is_active'] as $k) {
                if ((string) $old[$k] !== (string) $data[$k] && !(is_numeric($old[$k]) && abs((float) $old[$k] - (float) $data[$k]) < 0.0001)) {
                    $changes[$k] = ['önce' => $old[$k], 'sonra' => $data[$k]];
                }
            }
            if ($changes) {
                Logger::log('product.update', 'Ürün güncellendi: ' . $data['name'], 'product', $id, $changes, $userId);
            }
        } else {
            Logger::log('product.create', 'Ürün eklendi: ' . $data['name'] . ' (' . money($data['sale_price']) . ')', 'product', $id, null, $userId);
        }

        return [$id, []];
    }
}
