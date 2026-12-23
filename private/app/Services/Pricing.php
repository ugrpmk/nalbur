<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Settings;

/**
 * Fiyat hesabı:
 *   TL net maliyet = maliyet × kur (maliyet KDV dahilse KDV düşülür)
 *   Satış (KDV dahil) = net maliyet × (1 + kâr%) × (1 + KDV%), ayarlardaki adıma yukarı yuvarlanır
 */
final class Pricing
{
    public const ROUNDING_OPTIONS = [
        '0' => 'Yuvarlama yok (kuruşlu)',
        '0.10' => '10 kuruşa',
        '0.25' => '25 kuruşa',
        '0.50' => '50 kuruşa',
        '1' => '1 TL\'ye',
        '5' => '5 TL\'ye',
        '10' => '10 TL\'ye',
    ];

    public static function netCostTl(float $cost, string $currency, bool $includesVat, float $vatRate, ?float $rate = null): float
    {
        $rate ??= Rates::sell($currency);
        $tl = $cost * $rate;
        if ($includesVat && $vatRate > 0) {
            $tl /= (1 + $vatRate / 100);
        }
        return $tl;
    }

    public static function salePrice(float $netCostTl, float $profitRate, float $vatRate): float
    {
        $gross = $netCostTl * (1 + $profitRate / 100) * (1 + $vatRate / 100);
        return self::round($gross);
    }

    /** Satış fiyatından kâr oranını geri hesaplar (elle fiyat girildiğinde) */
    public static function profitFromSale(float $netCostTl, float $salePrice, float $vatRate): float
    {
        if ($netCostTl <= 0) {
            return 0.0;
        }
        $net = $salePrice / (1 + $vatRate / 100);
        return round(($net / $netCostTl - 1) * 100, 2);
    }

    public static function round(float $value): float
    {
        $step = (float) Settings::get('price.rounding');
        if ($step <= 0) {
            return round($value, 2);
        }
        // Kayan nokta hatasını önlemek için küçük tolerans
        return round(ceil(round($value / $step, 6)) * $step, 2);
    }

    /** Ürün satırı için güncel hesaplanmış değerler */
    public static function forProduct(array $p): array
    {
        $rate = Rates::sell($p['cost_currency']);
        $net = self::netCostTl((float) $p['cost_price'], $p['cost_currency'], (bool) $p['cost_includes_vat'], (float) $p['vat_rate'], $rate);
        $sale = (float) $p['sale_price'];
        $saleNet = $sale / (1 + (float) $p['vat_rate'] / 100);
        return [
            'rate' => $rate,
            'net_cost_tl' => $net,
            'gross_cost_tl' => $net * (1 + (float) $p['vat_rate'] / 100),
            'sale_net' => $saleNet,
            'profit_amount' => $saleNet - $net,
            'real_profit_rate' => $net > 0 ? ($saleNet / $net - 1) * 100 : null,
        ];
    }

    /**
     * Otomatik fiyatlı ürünlerin satış fiyatını güncel kurla yeniden hesaplar.
     * @return int fiyatı değişen ürün sayısı
     */
    public static function recalculateAll(?string $currency = null): int
    {
        $sql = "SELECT id, cost_price, cost_currency, cost_includes_vat, vat_rate, profit_rate, sale_price
                FROM products WHERE price_mode = 'auto'";
        $params = [];
        if ($currency) {
            $sql .= ' AND cost_currency = ?';
            $params[] = $currency;
        }
        $changed = 0;
        foreach (DB::all($sql, $params) as $p) {
            if ($p['cost_currency'] !== 'TRY' && Rates::sell($p['cost_currency']) <= 0) {
                continue;
            }
            $net = self::netCostTl((float) $p['cost_price'], $p['cost_currency'], (bool) $p['cost_includes_vat'], (float) $p['vat_rate']);
            $new = self::salePrice($net, (float) $p['profit_rate'], (float) $p['vat_rate']);
            if (abs($new - (float) $p['sale_price']) >= 0.005) {
                DB::update('products', ['sale_price' => $new, 'price_updated_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $p['id']]);
                $changed++;
            }
        }
        return $changed;
    }
}
