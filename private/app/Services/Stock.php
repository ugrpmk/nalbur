<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;
use RuntimeException;

/**
 * Stok: tüm miktar değişimleri buradan geçer ve stock_movements tablosuna yazılır.
 * Hareket miktarı işaretlidir: giriş +, çıkış −.
 */
final class Stock
{
    public const REFS = [
        'sale' => 'Satış',
        'credit' => 'Veresiye',
        'purchase' => 'Alış',
        'return' => 'Toptancıya iade',
        'sale_return' => 'Müşteri iadesi',
        'credit_return' => 'Veresiye iadesi',
        'count' => 'Sayım',
        'manual' => 'Elle',
        'product' => 'Ürün kartı',
    ];

    private const EPS = 0.0005;

    public static function enabled(): bool
    {
        return Settings::get('stock.enabled') === '1';
    }

    /**
     * Bir belgenin (satış, alış, veresiye…) stok etkisini kalemlere eşitler.
     * İlk kayıtta düşer/ekler; düzeltmede yalnız farkı, silmede ($items = []) tamamını geri alır.
     * @param array<int, array{product_id?:int|null, quantity:float|string}> $items
     * @param int $sign −1 stoktan çıkış, +1 stoğa giriş
     */
    public static function sync(string $refType, int $refId, array $items, int $sign, ?string $note = null): void
    {
        if (!self::enabled()) {
            return;
        }
        $desired = [];
        foreach ($items as $it) {
            if (!empty($it['product_id'])) {
                $pid = (int) $it['product_id'];
                $desired[$pid] = ($desired[$pid] ?? 0) + $sign * (float) $it['quantity'];
            }
        }
        $existing = [];
        foreach (DB::all('SELECT product_id, SUM(quantity) AS q FROM stock_movements WHERE reference_type = ? AND reference_id = ? GROUP BY product_id', [$refType, $refId]) as $r) {
            $existing[(int) $r['product_id']] = (float) $r['q'];
        }
        $ids = array_unique(array_merge(array_keys($desired), array_keys($existing)));
        if (!$ids) {
            return;
        }
        $tracked = array_map('intval', array_column(DB::all('SELECT id FROM products WHERE track_stock = 1 AND id IN ('
            . implode(',', array_fill(0, count($ids), '?')) . ')', array_values($ids)), 'id'));
        foreach ($ids as $pid) {
            // Takibi kapalı ürün: daha önce bu belgeyle hareket görmediyse dokunulmaz
            if (!in_array($pid, $tracked, true) && !isset($existing[$pid])) {
                continue;
            }
            $diff = round(($desired[$pid] ?? 0) - ($existing[$pid] ?? 0), 3);
            if (abs($diff) > self::EPS) {
                self::write($pid, $diff, $refType, $refId, $note);
            }
        }
    }

    /** Sayım: ürünün stoğunu sayılan miktara getirir; takip kapalıysa açar */
    public static function count(int $productId, float $counted, ?string $note = null, string $refType = 'count'): float
    {
        return DB::transaction(function () use ($productId, $counted, $note, $refType) {
            $p = DB::one('SELECT id, stock_qty, track_stock FROM products WHERE id = ? FOR UPDATE', [$productId]) ?? throw new RuntimeException('Ürün bulunamadı');
            if (!(int) $p['track_stock']) {
                DB::update('products', ['track_stock' => 1], 'id = :id', ['id' => $productId]);
            }
            $diff = round($counted - (float) $p['stock_qty'], 3);
            // Fark olmasa da sayım kaydı tutulur (son sayım tarihi için)
            self::write($productId, $diff, $refType, null, $note, 'adjust');
            return $diff;
        });
    }

    /** Elle giriş (+) veya çıkış (−): fire, kırılma, depodan alınan vb. */
    public static function manual(int $productId, float $delta, string $note): void
    {
        if (abs($delta) < self::EPS) {
            throw new RuntimeException('Miktar girin.');
        }
        DB::transaction(function () use ($productId, $delta, $note) {
            $p = DB::one('SELECT id, track_stock FROM products WHERE id = ? FOR UPDATE', [$productId]) ?? throw new RuntimeException('Ürün bulunamadı');
            if (!(int) $p['track_stock']) {
                DB::update('products', ['track_stock' => 1], 'id = :id', ['id' => $productId]);
            }
            self::write($productId, round($delta, 3), 'manual', null, $note);
        });
    }

    private static function write(int $productId, float $qty, string $refType, ?int $refId, ?string $note, ?string $type = null): void
    {
        DB::insert('stock_movements', [
            'product_id' => $productId,
            'type' => $type ?? ($qty >= 0 ? 'in' : 'out'),
            'quantity' => $qty,
            'reference_type' => $refType,
            'reference_id' => $refId,
            'note' => $note !== null ? mb_substr($note, 0, 255) : null,
            'user_id' => Auth::id(),
        ]);
        if (abs($qty) > self::EPS) {
            DB::query('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?', [$qty, $productId]);
        }
    }

    /** Hareketin kaynağına bağlantı */
    public static function refUrl(array $m): ?string
    {
        return match ($m['reference_type']) {
            'sale' => '/satislar/' . $m['reference_id'],
            'credit', 'credit_return' => DB::value('SELECT 1 FROM customer_transactions WHERE id = ?', [$m['reference_id']]) ? '/hareket/' . $m['reference_id'] : null,
            'sale_return' => ($sid = DB::value('SELECT sale_id FROM sale_returns WHERE id = ?', [$m['reference_id']])) ? '/satislar/' . $sid : null,
            'purchase', 'return' => DB::value('SELECT 1 FROM supplier_transactions WHERE id = ?', [$m['reference_id']]) ? '/toptanci-hareket/' . $m['reference_id'] : null,
            default => null,
        };
    }

    public static function movements(array $filters = [], int $limit = 200): array
    {
        $where = ['1=1'];
        $params = [];
        if (!empty($filters['product_id'])) {
            $where[] = 'm.product_id = ?';
            $params[] = (int) $filters['product_id'];
        }
        if (!empty($filters['from'])) {
            $where[] = 'm.created_at >= ?';
            $params[] = $filters['from'] . ' 00:00:00';
        }
        if (!empty($filters['to'])) {
            $where[] = 'm.created_at <= ?';
            $params[] = $filters['to'] . ' 23:59:59';
        }
        if (!empty($filters['ref']) && isset(self::REFS[$filters['ref']])) {
            $where[] = 'm.reference_type = ?';
            $params[] = $filters['ref'];
        }
        return DB::all('SELECT m.*, p.name AS product_name, un.short_name AS unit_short, us.name AS user_name
            FROM stock_movements m
            JOIN products p ON p.id = m.product_id
            LEFT JOIN units un ON un.id = p.unit_id
            LEFT JOIN users us ON us.id = m.user_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY m.id DESC LIMIT ' . max(1, $limit), $params);
    }

    /** Stoğu en az seviyenin altına inmiş (veya bitmiş) ürünler */
    public static function lowCount(): array
    {
        $r = DB::one('SELECT SUM(stock_qty <= 0) AS out_count, SUM(min_stock IS NOT NULL AND stock_qty <= min_stock AND stock_qty > 0) AS low_count
            FROM products WHERE is_active = 1 AND track_stock = 1');
        return ['out' => (int) ($r['out_count'] ?? 0), 'low' => (int) ($r['low_count'] ?? 0)];
    }
}
