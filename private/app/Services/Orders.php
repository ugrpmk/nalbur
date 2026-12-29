<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;
use RuntimeException;

/**
 * Eksik listesi ve toptancı siparişleri.
 */
final class Orders
{
    public const STATUSES = [
        'draft' => ['Hazırlanıyor', 'text-bg-light border'],
        'sent' => ['Gönderildi', 'text-bg-info'],
        'received' => ['Teslim alındı', 'text-bg-success'],
        'cancelled' => ['İptal', 'text-bg-secondary'],
    ];

    public static function nextNo(): string
    {
        $key = 'doc.next.SP';
        $n = max(1, (int) Settings::get($key, '1'));
        do {
            $no = sprintf('SP-%06d', $n++);
        } while (DB::value('SELECT 1 FROM purchase_orders WHERE order_no = ?', [$no]));
        Settings::set($key, (string) $n);
        return $no;
    }

    // ---- Eksik listesi ----

    /** Açık eksikler (toptancıya göre gruplamak için toptancı adıyla) */
    public static function openShortages(): array
    {
        return DB::all("SELECT s.*, sp.name AS supplier_name, p.stock_qty, p.track_stock, p.min_stock, p.barcode, u.name AS user_name
            FROM shortages s
            LEFT JOIN suppliers sp ON sp.id = s.supplier_id
            LEFT JOIN products p ON p.id = s.product_id
            LEFT JOIN users u ON u.id = s.created_by
            WHERE s.status = 'open'
            ORDER BY sp.name IS NULL, sp.name, s.is_urgent DESC, s.id DESC");
    }

    /**
     * Eksik ekler. Aynı ürün listede açıksa yeni satır açmaz, miktarı artırır.
     * @return array{id: int, merged: bool}
     */
    public static function addShortage(?int $productId, string $name, ?float $qty, ?string $note, bool $urgent, string $source = 'manual', ?int $supplierId = null): array
    {
        $p = $productId ? ProductRepo::find($productId) : null;
        if ($productId && !$p) {
            throw new RuntimeException('Ürün bulunamadı.');
        }
        $name = $p ? $p['name'] : trim($name);
        if ($name === '') {
            throw new RuntimeException('Eksik ürünün adını yazın.');
        }
        if ($p && ($ex = DB::one("SELECT * FROM shortages WHERE product_id = ? AND status = 'open'", [$p['id']]))) {
            $upd = ['is_urgent' => $urgent || $ex['is_urgent'] ? 1 : 0];
            if ($qty) {
                $upd['quantity'] = (float) $ex['quantity'] + $qty;
            }
            if ($note) {
                $upd['note'] = mb_substr(trim(($ex['note'] ? $ex['note'] . ' · ' : '') . $note), 0, 300);
            }
            DB::update('shortages', $upd, 'id = :id', ['id' => $ex['id']]);
            return ['id' => (int) $ex['id'], 'merged' => true];
        }
        $id = DB::insert('shortages', [
            'product_id' => $p['id'] ?? null,
            'name' => mb_substr($name, 0, 200),
            'quantity' => $qty ?: null,
            'unit' => $p ? ($p['unit_short'] ?: null) : null,
            'note' => $note ? mb_substr(trim($note), 0, 300) : null,
            'supplier_id' => $supplierId ?: ($p['last_supplier_id'] ?? null),
            'is_urgent' => $urgent ? 1 : 0,
            'source' => $source,
            'created_by' => Auth::id(),
        ]);
        return ['id' => $id, 'merged' => false];
    }

    /** En az stoğun altına inmiş, listede olmayan ve yolda siparişi bulunmayan ürünler */
    private const LOW_STOCK = "p.is_active = 1 AND p.track_stock = 1 AND p.min_stock IS NOT NULL AND p.stock_qty <= p.min_stock
        AND NOT EXISTS (SELECT 1 FROM shortages s WHERE s.product_id = p.id AND s.status = 'open')
        AND NOT EXISTS (SELECT 1 FROM purchase_order_items i JOIN purchase_orders o ON o.id = i.order_id
            WHERE i.product_id = p.id AND o.status IN ('draft','sent'))";

    public static function lowStockCount(): int
    {
        return (int) DB::value('SELECT COUNT(*) FROM products p WHERE ' . self::LOW_STOCK);
    }

    /** Stok takibi açık ve en az stoğun altına inmiş ürünleri listeye ekler */
    public static function addLowStock(): int
    {
        $rows = DB::all('SELECT p.id, p.min_stock, p.max_stock, p.stock_qty FROM products p WHERE ' . self::LOW_STOCK);
        foreach ($rows as $r) {
            // Hedef: en çok stok yazılıysa ona tamamla, değilse en az stoğun iki katına
            $target = $r['max_stock'] !== null && (float) $r['max_stock'] > 0 ? (float) $r['max_stock'] : (float) $r['min_stock'] * 2;
            $qty = max(1, ceil($target - (float) $r['stock_qty']));
            self::addShortage((int) $r['id'], '', $qty, null, false, 'stock');
        }
        return count($rows);
    }

    // ---- Sipariş ----

    public static function find(int $id): ?array
    {
        return DB::one('SELECT o.*, s.name AS supplier_name, s.phone AS supplier_phone, s.contact_person, s.email AS supplier_email, u.name AS user_name
            FROM purchase_orders o JOIN suppliers s ON s.id = o.supplier_id LEFT JOIN users u ON u.id = o.user_id WHERE o.id = ?', [$id]);
    }

    public static function items(int $orderId): array
    {
        return DB::all('SELECT i.*, p.barcode, p.stock_code FROM purchase_order_items i LEFT JOIN products p ON p.id = i.product_id
            WHERE i.order_id = ? ORDER BY i.sort_order, i.id', [$orderId]);
    }

    /** Seçili eksiklerden toptancıya sipariş oluşturur */
    public static function createFromShortages(int $supplierId, array $shortageIds): int
    {
        $ids = array_values(array_filter(array_map('intval', $shortageIds)));
        if (!$ids) {
            throw new RuntimeException('Siparişe eklenecek eksikleri seçin.');
        }
        if (!DB::value('SELECT 1 FROM suppliers WHERE id = ?', [$supplierId])) {
            throw new RuntimeException('Toptancı bulunamadı.');
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = DB::all("SELECT * FROM shortages WHERE status = 'open' AND id IN ($in) ORDER BY is_urgent DESC, name", $ids);
        if (!$rows) {
            throw new RuntimeException('Seçilen eksikler artık açık değil.');
        }
        return DB::transaction(function () use ($supplierId, $rows) {
            $id = DB::insert('purchase_orders', [
                'order_no' => self::nextNo(), 'supplier_id' => $supplierId, 'order_date' => date('Y-m-d'), 'status' => 'draft', 'user_id' => Auth::id(),
            ]);
            foreach ($rows as $i => $s) {
                DB::insert('purchase_order_items', [
                    'order_id' => $id, 'product_id' => $s['product_id'], 'name' => $s['name'], 'quantity' => (float) $s['quantity'] ?: 1,
                    'unit' => $s['unit'], 'note' => $s['note'], 'sort_order' => $i,
                ]);
                DB::update('shortages', ['status' => 'ordered', 'order_id' => $id, 'supplier_id' => $supplierId], 'id = :id', ['id' => $s['id']]);
            }
            return $id;
        });
    }

    /** Siparişin kalemlerini kaydeder (düzenleme) */
    public static function saveItems(int $orderId, array $items): void
    {
        DB::transaction(function () use ($orderId, $items) {
            DB::query('DELETE FROM purchase_order_items WHERE order_id = ?', [$orderId]);
            $i = 0;
            foreach ($items as $it) {
                $name = trim((string) ($it['name'] ?? ''));
                $qty = parse_decimal($it['quantity'] ?? '0');
                if ($name === '' || $qty <= 0) {
                    continue;
                }
                $pid = (int) ($it['product_id'] ?? 0);
                DB::insert('purchase_order_items', [
                    'order_id' => $orderId,
                    'product_id' => $pid && DB::value('SELECT 1 FROM products WHERE id = ?', [$pid]) ? $pid : null,
                    'name' => mb_substr($name, 0, 200), 'quantity' => $qty,
                    'unit' => mb_substr(trim((string) ($it['unit'] ?? '')), 0, 10) ?: null,
                    'note' => mb_substr(trim((string) ($it['note'] ?? '')), 0, 300) ?: null,
                    'sort_order' => $i++,
                ]);
            }
        });
    }

    /** İptal: bağlı eksikler listeye geri döner */
    public static function cancel(array $o): void
    {
        if ($o['status'] === 'received') {
            throw new RuntimeException('Teslim alınmış sipariş iptal edilemez.');
        }
        DB::transaction(function () use ($o) {
            DB::query("UPDATE shortages SET status = 'open', order_id = NULL WHERE order_id = ? AND status = 'ordered'", [$o['id']]);
            DB::update('purchase_orders', ['status' => 'cancelled'], 'id = :id', ['id' => $o['id']]);
        });
    }

    /** Alış kaydedilince sipariş teslim alındı olur, eksikler kapanır */
    public static function markReceived(int $orderId, int $transactionId): void
    {
        DB::update('purchase_orders', ['status' => 'received', 'received_at' => date('Y-m-d H:i:s'), 'transaction_id' => $transactionId], 'id = :id', ['id' => $orderId]);
        DB::query("UPDATE shortages SET status = 'done', done_at = NOW() WHERE order_id = ? AND status = 'ordered'", [$orderId]);
    }

    /** Toptancıya WhatsApp ile gönderilecek düz metin */
    public static function messageText(array $o, array $items): string
    {
        $company = (string) Settings::get('company.name');
        $lines = ['Merhaba' . ($o['contact_person'] ? ' ' . $o['contact_person'] : '') . ',', $company . ' sipariş listemiz (' . $o['order_no'] . '):', ''];
        foreach ($items as $i => $it) {
            $lines[] = ($i + 1) . ') ' . qty_format($it['quantity']) . ($it['unit'] ? ' ' . $it['unit'] : ' ad') . ' — ' . $it['name'] . ($it['note'] ? ' (' . $it['note'] . ')' : '');
        }
        if ($o['notes']) {
            $lines[] = '';
            $lines[] = 'Not: ' . $o['notes'];
        }
        if ($o['expected_date']) {
            $lines[] = 'İstenen teslim: ' . date_tr($o['expected_date']);
        }
        $lines[] = '';
        $lines[] = 'Teşekkürler.';
        return implode("\n", $lines);
    }
}
