<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;

final class ProductRepo
{
    public const SELECT = 'SELECT p.*, c.name AS category_name, u.name AS unit_name, u.short_name AS unit_short, u.allow_decimal
        FROM products p
        LEFT JOIN product_categories c ON c.id = p.category_id
        LEFT JOIN units u ON u.id = p.unit_id';

    public static function find(int $id): ?array
    {
        return DB::one(self::SELECT . ' WHERE p.id = ?', [$id]);
    }

    public static function findByCode(string $code): ?array
    {
        $code = ProductCodes::normalizeBarcode($code);
        if ($code === '') {
            return null;
        }
        return DB::one(self::SELECT . ' WHERE p.barcode = ? OR p.stock_code = ? LIMIT 1', [$code, strtoupper($code)]);
    }

    /** Arama: ad, barkod, stok kodu, marka */
    public static function search(string $q, int $limit = 20, bool $activeOnly = true): array
    {
        $where = $activeOnly ? 'p.is_active = 1' : '1=1';
        $params = [];
        foreach (preg_split('/\s+/', trim($q)) as $word) {
            if ($word === '') {
                continue;
            }
            $where .= ' AND (p.name LIKE ? OR p.barcode LIKE ? OR p.stock_code LIKE ? OR p.brand LIKE ?)';
            array_push($params, "%$word%", "$word%", "$word%", "%$word%");
        }
        return DB::all(self::SELECT . " WHERE $where ORDER BY p.name LIMIT " . (int) $limit, $params);
    }

    public static function categories(bool $activeOnly = true): array
    {
        return DB::all('SELECT * FROM product_categories' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order, name');
    }

    public static function units(): array
    {
        return DB::all('SELECT * FROM units WHERE is_active = 1 ORDER BY sort_order, name');
    }

    public static function vatRates(): array
    {
        return DB::all('SELECT * FROM vat_rates WHERE is_active = 1 ORDER BY sort_order, rate DESC');
    }

    public static function addHistory(array $p, string $source, ?int $userId): void
    {
        DB::insert('product_price_history', [
            'product_id' => $p['id'],
            'cost_price' => $p['cost_price'],
            'cost_currency' => $p['cost_currency'],
            'profit_rate' => $p['profit_rate'],
            'sale_price' => $p['sale_price'],
            'rate_used' => Rates::sell($p['cost_currency']),
            'source' => $source,
            'user_id' => $userId,
        ]);
    }
}
