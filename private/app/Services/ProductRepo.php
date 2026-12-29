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

    /** Formda önerilen serbest metin alanları */
    private const SUGGEST = ['brand', 'shelf'];

    /** Ürünlerde kullanılan markalar / raflar, ada göre; farklı yazımlardan en çok kullanılanı */
    public static function suggestions(string $field): array
    {
        if (!in_array($field, self::SUGGEST, true)) {
            throw new \InvalidArgumentException($field);
        }
        $out = [];
        foreach (DB::all("SELECT MIN($field) AS v FROM products WHERE $field IS NOT NULL AND $field <> '' GROUP BY BINARY $field ORDER BY COUNT(*) DESC, MIN(id)") as $r) {
            $out[self::textKey($r['v'])] ??= $r['v'];
        }
        $out = array_values($out);
        usort($out, fn ($a, $b) => strnatcmp(self::sortKey($a), self::sortKey($b)));
        return $out;
    }

    /** Yazılan değer büyük/küçük harf farkıyla zaten varsa kayıtlı yazımı, yoksa yazılanı döndürür */
    public static function existingValue(string $field, string $value): string
    {
        $key = self::textKey($value);
        foreach (self::suggestions($field) as $v) {
            if (self::textKey($v) === $key) {
                return $v;
            }
        }
        return $value;
    }

    public static function textKey(string $value): string
    {
        $s = strtr(trim($value), ['İ' => 'i', 'I' => 'i', 'ı' => 'i']);
        return preg_replace('/\s+/u', ' ', mb_strtolower($s, 'UTF-8')) ?? $s;
    }

    private static function sortKey(string $s): string
    {
        return strtr(self::textKey($s), ['ç' => 'c~', 'ğ' => 'g~', 'ö' => 'o~', 'ş' => 's~', 'ü' => 'u~']);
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
