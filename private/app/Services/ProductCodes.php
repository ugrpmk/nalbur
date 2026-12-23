<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Settings;

final class ProductCodes
{
    /** Sıradaki stok kodu: TI-000001 */
    public static function nextStockCode(): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) Settings::get('product.code_prefix'))) ?: 'UR';
        $n = max(1, (int) Settings::get('product.next_code'));
        do {
            $code = sprintf('%s-%06d', $prefix, $n);
            $n++;
        } while (DB::value('SELECT 1 FROM products WHERE stock_code = ?', [$code]));
        return $code;
    }

    /** Kod kullanıldıktan sonra sayacı ilerletir */
    public static function commitStockCode(string $code): void
    {
        if (preg_match('/-(\d+)$/', $code, $m)) {
            $next = (int) $m[1] + 1;
            if ($next > (int) Settings::get('product.next_code')) {
                Settings::set('product.next_code', (string) $next);
            }
        }
    }

    /** Mağaza içi EAN-13 barkod: 29 + 10 haneli sıra + kontrol hanesi */
    public static function generateBarcode(): string
    {
        $prefix = preg_replace('/\D/', '', (string) Settings::get('product.barcode_prefix')) ?: '29';
        $prefix = substr($prefix, 0, 3);
        $len = 12 - strlen($prefix);
        $max = DB::value(
            'SELECT MAX(CAST(SUBSTRING(barcode, ?, ?) AS UNSIGNED)) FROM products WHERE barcode LIKE ? AND CHAR_LENGTH(barcode) = 13',
            [strlen($prefix) + 1, $len, $prefix . '%']
        );
        $seq = (int) $max + 1;
        do {
            $body = $prefix . str_pad((string) $seq, $len, '0', STR_PAD_LEFT);
            $code = $body . self::ean13Check($body);
            $seq++;
        } while (DB::value('SELECT 1 FROM products WHERE barcode = ?', [$code]));
        return $code;
    }

    public static function ean13Check(string $twelve): int
    {
        $sum = 0;
        foreach (str_split($twelve) as $i => $d) {
            $sum += (int) $d * ($i % 2 === 0 ? 1 : 3);
        }
        return (10 - $sum % 10) % 10;
    }

    public static function normalizeBarcode(string $code): string
    {
        return preg_replace('/\s+/', '', trim($code));
    }
}
