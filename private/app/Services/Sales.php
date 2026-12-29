<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;
use RuntimeException;

/**
 * Hızlı (perakende) satış: sepet, ödeme, veresiye bağlantısı, stok düşümü, iptal.
 */
final class Sales
{
    public const METHODS = [
        'cash' => 'Nakit',
        'card' => 'Kredi kartı',
        'transfer' => 'Havale / EFT',
        'credit' => 'Veresiye',
        'mixed' => 'Parçalı',
    ];

    public static function nextNo(): string
    {
        $key = 'doc.next.S';
        $n = max(1, (int) Settings::get($key, '1'));
        do {
            $no = sprintf('S-%06d', $n++);
        } while (DB::value('SELECT 1 FROM sales WHERE sale_no = ?', [$no]));
        Settings::set($key, (string) $n);
        return $no;
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT s.*, u.name AS user_name, cu.name AS cancelled_by_name, c.name AS customer_name, c.phone AS customer_phone
            FROM sales s
            LEFT JOIN users u ON u.id = s.user_id
            LEFT JOIN users cu ON cu.id = s.cancelled_by
            LEFT JOIN customers c ON c.id = s.customer_id
            WHERE s.id = ?', [$id]);
    }

    public static function items(int $saleId): array
    {
        return DB::all('SELECT * FROM sale_items WHERE sale_id = ? ORDER BY sort_order, id', [$saleId]);
    }

    /**
     * Sepetin hesabı. Fiyatlar KDV dahildir. $target verilirse genel toplam ona indirilir
     * (yuvarlama / toplu indirim); fark satırlara oransal dağıtılır.
     */
    public static function compute(array $items, ?float $target = null): array
    {
        $calc = Ledger::computeLines($items, true);
        if ($target === null || $target <= 0 || abs($target - $calc['total']) < 0.005) {
            return $calc;
        }
        if ($target > $calc['total']) {
            throw new RuntimeException('İndirimli toplam, sepet toplamından büyük olamaz.');
        }
        $ratio = $target / $calc['total'];
        foreach ($items as &$it) {
            $d = min(100.0, max(0.0, (float) ($it['discount_rate'] ?? 0)));
            $it['discount_rate'] = round(100 - (100 - $d) * $ratio, 2);
        }
        unset($it);
        $calc = Ledger::computeLines($items, true);
        // Kuruş farkını en büyük satıra yansıt
        $diff = round($target - $calc['total'], 2);
        if (abs($diff) >= 0.01 && $calc['items']) {
            $k = 0;
            $max = 0;
            foreach ($calc['items'] as $i => $line) {
                if ($line['line_total'] > $max) {
                    $max = $line['line_total'];
                    $k = $i;
                }
            }
            $line = &$calc['items'][$k];
            $v = (float) $line['vat_rate'];
            $line['line_total'] = round($line['line_total'] + $diff, 2);
            $line['line_net'] = round($line['line_total'] / (1 + $v / 100), 2);
            $oldVat = $line['line_vat'];
            $line['line_vat'] = round($line['line_total'] - $line['line_net'], 2);
            unset($line);
            $calc['vat_total'] = round($calc['vat_total'] + $calc['items'][$k]['line_vat'] - $oldVat, 2);
            $calc['discount_total'] = round($calc['discount_total'] - $diff / (1 + $v / 100), 2);
            $calc['total'] = round($target, 2);
        }
        return $calc;
    }

    /**
     * Satışı kaydeder.
     * @param array $items [product_id, name, quantity, unit, unit_price, vat_rate, discount_rate]
     * @param array $pay ['cash' => alınan nakit, 'card' => , 'transfer' => ] ; kalan tutar veresiyeye yazılır
     * @param ?string $clientKey sepetin anahtarı; bağlantı kopup aynı sepet yeniden gönderilirse ikinci satış açılmaz
     */
    public static function create(array $items, array $pay, ?int $customerId, ?float $target = null, ?string $notes = null, ?string $clientKey = null): array
    {
        if ($clientKey !== null && !DB::columnExists('sales', 'client_key')) {
            $clientKey = null; // Güncelleme adımı henüz uygulanmamış
        }
        if (!$items) {
            throw new RuntimeException('Sepet boş.');
        }
        $calc = self::compute($items, $target);
        $total = $calc['total'];
        if ($total <= 0) {
            throw new RuntimeException('Satış tutarı sıfırdan büyük olmalı.');
        }
        $cash = round(max(0, (float) ($pay['cash'] ?? 0)), 2);
        $card = round(max(0, (float) ($pay['card'] ?? 0)), 2);
        $transfer = round(max(0, (float) ($pay['transfer'] ?? 0)), 2);
        if ($card + $transfer > $total + 0.004) {
            throw new RuntimeException('Kart ve havale tutarı satış toplamını aşamaz.');
        }
        // Fazla ödeme yalnız nakitte olur (para üstü); $pay['cash'] müşteriden alınan nakittir
        $received = $cash > 0 ? $cash : null;
        $change = 0.0;
        if ($cash + $card + $transfer > $total) {
            $change = round($cash + $card + $transfer - $total, 2);
            $cash = round($cash - $change, 2);
        }
        $credit = round($total - $cash - $card - $transfer, 2);
        $customer = $customerId ? DB::one('SELECT * FROM customers WHERE id = ?', [$customerId]) : null;
        if ($credit > 0.004 && !$customer) {
            throw new RuntimeException('Kalan ' . money($credit) . ' veresiyeye yazılacak; bunun için müşteri seçin.');
        }
        if ($credit > 0.004 && !Auth::can('credit.add')) {
            throw new RuntimeException('Veresiye satış yetkiniz yok.');
        }
        $parts = array_filter(['cash' => $cash, 'card' => $card, 'transfer' => $transfer, 'credit' => $credit], fn ($v) => $v > 0.004);
        $method = count($parts) === 1 ? array_key_first($parts) : (count($parts) ? 'mixed' : 'cash');

        // Maliyet (KDV hariç, TL) — kâr raporu için o anki değer saklanır
        $costTotal = 0.0;
        $products = [];
        foreach ($calc['items'] as $i => $it) {
            $p = $it['product_id'] ? ProductRepo::find((int) $it['product_id']) : null;
            $products[$i] = $p;
            $unitCost = $p ? round(Pricing::forProduct($p)['net_cost_tl'], 4) : null;
            $calc['items'][$i]['unit_cost'] = $unitCost;
            $costTotal += (float) $unitCost * (float) $it['quantity'];
        }

        return DB::transaction(function () use ($calc, $total, $cash, $card, $transfer, $credit, $received, $change, $customer, $method, $notes, $costTotal, $products, $clientKey) {
            if ($clientKey !== null && ($prev = DB::one('SELECT * FROM sales WHERE client_key = ?', [$clientKey]))) {
                $same = $prev['status'] === 'completed' && abs((float) $prev['total'] - $total) < 0.005
                    && (int) $prev['customer_id'] === (int) ($customer['id'] ?? 0) && $prev['payment_method'] === $method;
                return [
                    'id' => (int) $prev['id'], 'sale_no' => $prev['sale_no'], 'total' => (float) $prev['total'], 'change' => (float) $prev['change_given'],
                    'credit' => (float) $prev['paid_credit'], 'method' => $prev['payment_method'], 'duplicate' => true, 'same' => $same,
                ];
            }
            $now = date('Y-m-d H:i:s');
            $saleNo = self::nextNo();
            $id = DB::insert('sales', [
                'sale_no' => $saleNo, 'sold_at' => $now, 'customer_id' => $customer['id'] ?? null, 'payment_method' => $method,
                'subtotal' => $calc['subtotal'], 'discount_total' => $calc['discount_total'], 'vat_total' => $calc['vat_total'], 'total' => $total,
                'paid_cash' => $cash, 'paid_card' => $card, 'paid_transfer' => $transfer, 'paid_credit' => max(0, $credit),
                'cash_received' => $received, 'change_given' => $change, 'cost_total' => round($costTotal, 2),
                'notes' => $notes, 'user_id' => Auth::id(),
            ] + ($clientKey !== null ? ['client_key' => $clientKey] : []));
            foreach ($calc['items'] as $it) {
                DB::insert('sale_items', array_intersect_key($it, array_flip([
                    'product_id', 'name', 'quantity', 'unit', 'unit_price', 'vat_rate', 'discount_rate', 'line_net', 'line_vat', 'line_total', 'unit_cost', 'sort_order',
                ])) + ['sale_id' => $id]);
            }
            Stock::sync('sale', $id, $calc['items'], -1, $saleNo);

            // Veresiye: satış müşterinin hesabına borç, peşin ödenen kısım tahsilat olarak yazılır
            $tid = null;
            if ($credit > 0.004 && $customer) {
                $tid = DB::insert('customer_transactions', [
                    'customer_id' => $customer['id'], 'type' => 'sale', 'doc_no' => Ledger::nextDocNo('sale'), 'trans_date' => date('Y-m-d'),
                    'due_date' => self::dueDate($customer), 'description' => 'Satış fişi ' . $saleNo,
                    'entry_mode' => 'items', 'prices_include_vat' => 1,
                    'subtotal' => $calc['subtotal'], 'discount_total' => $calc['discount_total'], 'vat_total' => $calc['vat_total'],
                    'debit' => $total, 'credit' => 0, 'reference_type' => 'pos', 'reference_id' => $id, 'user_id' => Auth::id(),
                ]);
                foreach ($calc['items'] as $it) {
                    DB::insert('customer_transaction_items', array_intersect_key($it, array_flip([
                        'product_id', 'name', 'quantity', 'unit', 'unit_price', 'vat_rate', 'discount_rate', 'line_net', 'line_vat', 'line_total', 'sort_order',
                    ])) + ['transaction_id' => $tid]);
                }
                foreach (['cash' => $cash, 'card' => $card, 'transfer' => $transfer] as $m => $amt) {
                    if ($amt > 0.004) {
                        DB::insert('customer_transactions', [
                            'customer_id' => $customer['id'], 'type' => 'payment', 'doc_no' => Ledger::nextDocNo('payment'), 'trans_date' => date('Y-m-d'),
                            'description' => 'Satış fişi ' . $saleNo . ' peşin ödeme', 'payment_method' => $m,
                            'debit' => 0, 'credit' => $amt, 'reference_type' => 'pos_payment', 'reference_id' => $id, 'user_id' => Auth::id(),
                        ]);
                    }
                }
                DB::update('sales', ['transaction_id' => $tid], 'id = :id', ['id' => $id]);
            }
            return ['id' => $id, 'sale_no' => $saleNo, 'total' => $total, 'change' => $change, 'credit' => max(0, $credit), 'method' => $method];
        });
    }

    private static function dueDate(array $customer): ?string
    {
        $days = (int) ($customer['payment_days'] ?? 0);
        return $days > 0 ? date('Y-m-d', strtotime("+$days days")) : null;
    }

    /** Satışı iptal eder: stok geri alınır, veresiye kayıtları silinir */
    public static function cancel(array $sale, string $reason): void
    {
        if ($sale['status'] !== 'completed') {
            throw new RuntimeException('Bu satış zaten iptal edilmiş.');
        }
        DB::transaction(function () use ($sale, $reason) {
            if (DB::value('SELECT status FROM sales WHERE id = ?', [$sale['id']]) !== 'completed') {
                throw new RuntimeException('Bu satış zaten iptal edilmiş.');
            }
            if (DB::value('SELECT 1 FROM sale_returns WHERE sale_id = ? LIMIT 1', [$sale['id']])) {
                throw new RuntimeException('Bu satıştan iade alınmış; iptal yerine kalan ürünlerin iadesini alın ya da önce iadeyi silin.');
            }
            Stock::sync('sale', (int) $sale['id'], [], -1, $sale['sale_no'] . ' iptal');
            DB::query("DELETE FROM customer_transactions WHERE reference_type IN ('pos', 'pos_payment') AND reference_id = ?", [$sale['id']]);
            DB::update('sales', [
                'status' => 'cancelled', 'cancelled_at' => date('Y-m-d H:i:s'), 'cancelled_by' => Auth::id(), 'cancel_reason' => $reason ?: null, 'transaction_id' => null,
            ], 'id = :id', ['id' => $sale['id']]);
        });
    }

    /**
     * Müşteri hesabındaki hareketin bağlı olduğu geçerli satış. Bu kayıtlar satıştan ayrı silinir ya da
     * tutarı değişirse müşteri bakiyesi ile fiş birbirini tutmaz; değişiklik satış üzerinden yapılır.
     */
    public static function forTransaction(array $t): ?array
    {
        if (!in_array($t['reference_type'], ['pos', 'pos_payment'], true)) {
            return null;
        }
        return DB::one("SELECT s.* FROM sales s JOIN customer_transactions ct ON ct.id = s.transaction_id
            WHERE s.id = ? AND s.status = 'completed'", [$t['reference_id']]);
    }

    /** Günün kasa özeti (iptaller hariç) */
    public static function daySummary(string $date, ?int $userId = null): array
    {
        $where = "status = 'completed' AND sold_at >= ? AND sold_at < ? + INTERVAL 1 DAY";
        $p = [$date, $date];
        if ($userId) {
            $where .= ' AND user_id = ?';
            $p[] = $userId;
        }
        $row = DB::one("SELECT COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(paid_cash),0) cash, COALESCE(SUM(paid_card),0) card,
            COALESCE(SUM(paid_transfer),0) transfer, COALESCE(SUM(paid_credit),0) credit, COALESCE(SUM(discount_total),0) discount,
            COALESCE(SUM(vat_total),0) vat, COALESCE(SUM(cost_total),0) cost, COALESCE(SUM(total - vat_total),0) net
            FROM sales WHERE $where", $p);
        $cancel = DB::one("SELECT COUNT(*) n, COALESCE(SUM(total),0) total FROM sales WHERE status = 'cancelled' AND sold_at >= ? AND sold_at < ? + INTERVAL 1 DAY" . ($userId ? ' AND user_id = ?' : ''), $p);
        $row['cancelled_n'] = (int) $cancel['n'];
        $row['cancelled_total'] = (float) $cancel['total'];
        // İadeler o günün kasasından düşer (satış hangi gün yapılmış olursa olsun)
        $ret = Returns::daySummary($date, $userId);
        $row['returns'] = $ret;
        $row['cash_net'] = (float) $row['cash'] - $ret['cash'];
        $row['profit'] = (float) $row['net'] - (float) $row['cost'] - ($ret['total'] - $ret['vat'] - $ret['cost']);
        return $row;
    }
}
