<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;
use RuntimeException;

/**
 * Satış fişinden müşteri iadesi (kısmi olabilir). Ürün stoğa döner; para nakit/kart/havale
 * ile geri verilir ya da müşterinin veresiye hesabından düşülür.
 */
final class Returns
{
    public const METHODS = [
        'cash' => 'Nakit',
        'card' => 'Karta iade',
        'transfer' => 'Havale / EFT',
        'credit' => 'Veresiye hesabından düş',
    ];

    public static function nextNo(): string
    {
        $key = 'doc.next.R';
        $n = max(1, (int) Settings::get($key, '1'));
        do {
            $no = sprintf('R-%06d', $n++);
        } while (DB::value('SELECT 1 FROM sale_returns WHERE return_no = ?', [$no]));
        Settings::set($key, (string) $n);
        return $no;
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT r.*, s.sale_no, s.sold_at, u.name AS user_name, c.name AS customer_name
            FROM sale_returns r JOIN sales s ON s.id = r.sale_id
            LEFT JOIN users u ON u.id = r.user_id LEFT JOIN customers c ON c.id = r.customer_id
            WHERE r.id = ?', [$id]);
    }

    public static function items(int $returnId): array
    {
        return DB::all('SELECT * FROM sale_return_items WHERE return_id = ? ORDER BY id', [$returnId]);
    }

    /** Satışın iadeleri */
    public static function forSale(int $saleId): array
    {
        return DB::all('SELECT r.*, u.name AS user_name FROM sale_returns r LEFT JOIN users u ON u.id = r.user_id WHERE r.sale_id = ? ORDER BY r.id', [$saleId]);
    }

    /** Satış kalemleri ve her birinden daha önce iade edilen miktar/tutar */
    public static function saleLines(int $saleId): array
    {
        return DB::all('SELECT si.*, COALESCE(SUM(ri.quantity), 0) AS returned_qty, COALESCE(SUM(ri.line_total), 0) AS returned_total
            FROM sale_items si LEFT JOIN sale_return_items ri ON ri.sale_item_id = si.id
            WHERE si.sale_id = ? GROUP BY si.id ORDER BY si.sort_order, si.id', [$saleId]);
    }

    /**
     * İade kaydı oluşturur.
     * @param array<int, float> $qtys sale_item_id => iade miktarı
     */
    public static function create(array $sale, array $qtys, string $method, string $reason = ''): array
    {
        if ($sale['status'] !== 'completed') {
            throw new RuntimeException('İptal edilmiş satıştan iade alınamaz.');
        }
        if (!isset(self::METHODS[$method])) {
            throw new RuntimeException('İade şeklini seçin.');
        }
        if ($method === 'credit' && !$sale['customer_id']) {
            throw new RuntimeException('Bu satışta müşteri yok; iadeyi veresiye hesabına yazmak için müşterili bir satış olmalı.');
        }

        return DB::transaction(fn () => self::insertReturn($sale, $qtys, $method, $reason));
    }

    /** Kalan miktar kayıtla aynı anda denetlenir; aynı iade iki kez gönderilirse ikincisi reddedilir */
    private static function insertReturn(array $sale, array $qtys, string $method, string $reason): array
    {
        if (DB::value('SELECT status FROM sales WHERE id = ?', [$sale['id']]) !== 'completed') {
            throw new RuntimeException('İptal edilmiş satıştan iade alınamaz.');
        }
        $lines = [];
        $total = $vat = $cost = 0.0;
        $hasCost = true;
        foreach (self::saleLines((int) $sale['id']) as $si) {
            $q = round((float) ($qtys[$si['id']] ?? 0), 3);
            if ($q <= 0) {
                continue;
            }
            $sold = (float) $si['quantity'];
            $left = round($sold - (float) $si['returned_qty'], 3);
            if ($q > $left + 0.0005) {
                throw new RuntimeException(sprintf('"%s" için en fazla %s %s iade alınabilir.', $si['name'], qty_format($left), $si['unit'] ?? ''));
            }
            // Fiyat: satışta ödenen (indirimler dahil) birim tutar; kalanın tamamı iade ediliyorsa kuruş farkı kalmasın
            $unit = $sold > 0 ? (float) $si['line_total'] / $sold : 0.0;
            $lineTotal = abs($q - $left) < 0.0005
                ? round((float) $si['line_total'] - (float) $si['returned_total'], 2)
                : round($unit * $q, 2);
            $v = (float) $si['vat_rate'];
            $lineVat = round($lineTotal - $lineTotal / (1 + $v / 100), 2);
            $lines[] = [
                'sale_item_id' => (int) $si['id'], 'product_id' => $si['product_id'] ? (int) $si['product_id'] : null,
                'name' => $si['name'], 'quantity' => $q, 'unit' => $si['unit'], 'unit_price' => round($unit, 4),
                'vat_rate' => $v, 'line_vat' => $lineVat, 'line_total' => $lineTotal,
                'unit_cost' => $si['unit_cost'],
            ];
            $total += $lineTotal;
            $vat += $lineVat;
            if ($si['unit_cost'] === null) {
                $hasCost = false;
            }
            $cost += (float) $si['unit_cost'] * $q;
        }
        if (!$lines) {
            throw new RuntimeException('İade edilecek miktarı girin.');
        }
        $total = round($total, 2);

        $no = self::nextNo();
        $id = DB::insert('sale_returns', [
            'return_no' => $no, 'sale_id' => $sale['id'], 'customer_id' => $sale['customer_id'] ?: null,
            'refund_method' => $method, 'total' => $total, 'vat_total' => round($vat, 2),
            'cost_total' => $hasCost ? round($cost, 2) : null, 'reason' => $reason ?: null,
            'user_id' => Auth::id(), 'returned_at' => date('Y-m-d H:i:s'),
        ]);
        foreach ($lines as $l) {
            DB::insert('sale_return_items', $l + ['return_id' => $id]);
        }
        Stock::sync('sale_return', $id, $lines, 1, $no . ' (' . $sale['sale_no'] . ')');

        $tid = null;
        if ($method === 'credit') {
            $tid = DB::insert('customer_transactions', [
                'customer_id' => $sale['customer_id'], 'type' => 'return', 'doc_no' => Ledger::nextDocNo('return'), 'trans_date' => date('Y-m-d'),
                'description' => 'İade ' . $no . ' (satış fişi ' . $sale['sale_no'] . ')',
                'entry_mode' => 'items', 'prices_include_vat' => 1,
                'subtotal' => round($total - $vat, 2), 'discount_total' => 0, 'vat_total' => round($vat, 2),
                'debit' => 0, 'credit' => $total, 'reference_type' => 'sale_return', 'reference_id' => $id, 'user_id' => Auth::id(),
            ]);
            foreach ($lines as $i => $l) {
                DB::insert('customer_transaction_items', [
                    'transaction_id' => $tid, 'product_id' => $l['product_id'], 'name' => $l['name'], 'quantity' => $l['quantity'],
                    'unit' => $l['unit'], 'unit_price' => $l['unit_price'], 'vat_rate' => $l['vat_rate'], 'discount_rate' => 0,
                    'line_net' => round($l['line_total'] - $l['line_vat'], 2), 'line_vat' => $l['line_vat'], 'line_total' => $l['line_total'], 'sort_order' => $i,
                ]);
            }
            DB::update('sale_returns', ['transaction_id' => $tid], 'id = :id', ['id' => $id]);
        }
        return ['id' => $id, 'return_no' => $no, 'total' => $total, 'method' => $method, 'transaction_id' => $tid];
    }

    /** Yanlış girilen iadeyi geri alır: stok tekrar düşülür, hesaptaki iade kaydı silinir */
    public static function delete(array $r): void
    {
        DB::transaction(function () use ($r) {
            Stock::sync('sale_return', (int) $r['id'], [], 1, $r['return_no'] . ' silindi');
            DB::query("DELETE FROM customer_transactions WHERE reference_type = 'sale_return' AND reference_id = ?", [$r['id']]);
            DB::query('DELETE FROM sale_returns WHERE id = ?', [$r['id']]);
        });
    }

    /** Günün iade özeti */
    public static function daySummary(string $date, ?int $userId = null): array
    {
        $p = [$date, $date];
        if ($userId) {
            $p[] = $userId;
        }
        $row = DB::one("SELECT COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(vat_total),0) vat, COALESCE(SUM(cost_total),0) cost,
            COALESCE(SUM(CASE WHEN refund_method = 'cash' THEN total END),0) cash,
            COALESCE(SUM(CASE WHEN refund_method = 'card' THEN total END),0) card,
            COALESCE(SUM(CASE WHEN refund_method = 'transfer' THEN total END),0) transfer,
            COALESCE(SUM(CASE WHEN refund_method = 'credit' THEN total END),0) credit
            FROM sale_returns WHERE returned_at >= ? AND returned_at < ? + INTERVAL 1 DAY" . ($userId ? ' AND user_id = ?' : ''), $p);
        return array_map('floatval', $row);
    }
}
