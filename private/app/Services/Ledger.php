<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Settings;

/**
 * Müşteri cari hesabı: bakiye, ekstre, FIFO ile gecikme hesabı, satır hesapları.
 */
final class Ledger
{
    public const TYPES = [
        'sale' => 'Veresiye',
        'payment' => 'Tahsilat',
        'opening' => 'Devir bakiyesi',
        'adjust_debit' => 'Borç düzeltme',
        'adjust_credit' => 'Alacak düzeltme',
        'return' => 'İade',
    ];

    public const METHODS = [
        'cash' => 'Nakit',
        'card' => 'Kredi kartı',
        'transfer' => 'Havale / EFT',
        'cheque' => 'Çek',
        'note' => 'Senet',
        'other' => 'Diğer',
    ];

    private const DOC_PREFIX = ['sale' => 'V', 'payment' => 'T', 'opening' => 'D', 'adjust_debit' => 'DZ', 'adjust_credit' => 'DZ', 'return' => 'IA'];

    public static function isDebit(string $type): bool
    {
        return in_array($type, ['sale', 'opening', 'adjust_debit'], true);
    }

    public static function nextDocNo(string $type): string
    {
        $prefix = self::DOC_PREFIX[$type] ?? 'X';
        $key = 'doc.next.' . $prefix;
        $n = max(1, (int) Settings::get($key, '1'));
        do {
            $no = sprintf('%s-%06d', $prefix, $n++);
        } while (DB::value('SELECT 1 FROM customer_transactions WHERE doc_no = ?', [$no]));
        Settings::set($key, (string) $n);
        return $no;
    }

    public static function balance(int $customerId): float
    {
        return (float) DB::value('SELECT COALESCE(SUM(debit - credit), 0) FROM customer_transactions WHERE customer_id = ?', [$customerId]);
    }

    /** Vadesi olmayan borçların kaç günde gecikmiş sayılacağı */
    public static function defaultTermDays(?array $customer = null): int
    {
        if ($customer && $customer['payment_days'] !== null && $customer['payment_days'] !== '') {
            return (int) $customer['payment_days'];
        }
        return max(1, (int) Settings::get('notify.credit_overdue_days'));
    }

    /**
     * Satır hesabı. Girdi: [{name, quantity, unit_price, vat_rate, discount_rate, product_id, unit}]
     * @return array{items: array, subtotal: float, discount_total: float, vat_total: float, total: float}
     */
    public static function computeLines(array $items, bool $includesVat): array
    {
        $out = [];
        $sub = $disc = $vatT = $tot = 0.0;
        foreach ($items as $i => $it) {
            $qty = (float) $it['quantity'];
            $price = (float) $it['unit_price'];
            $v = max(0.0, (float) $it['vat_rate']);
            $d = min(100.0, max(0.0, (float) ($it['discount_rate'] ?? 0)));
            $entered = $qty * $price;
            $netBefore = $includesVat ? $entered / (1 + $v / 100) : $entered;
            $discNet = $netBefore * $d / 100;
            $total = $includesVat ? round($entered * (1 - $d / 100), 2) : round(($netBefore - $discNet) * (1 + $v / 100), 2);
            $net = round($total / (1 + $v / 100), 2);
            $out[] = $it + [
                'line_net' => $net,
                'line_vat' => round($total - $net, 2),
                'line_total' => $total,
                'sort_order' => $i,
            ];
            $sub += $netBefore;
            $disc += $discNet;
            $vatT += $total - $net;
            $tot += $total;
        }
        return [
            'items' => $out,
            'subtotal' => round($sub, 2),
            'discount_total' => round($disc, 2),
            'vat_total' => round($vatT, 2),
            'total' => round($tot, 2),
        ];
    }

    /**
     * Ekstre: tarih aralığı öncesi devir + hareketler ve yürüyen bakiye
     */
    public static function statement(int $customerId, ?string $from = null, ?string $to = null): array
    {
        $opening = 0.0;
        $where = 'customer_id = ?';
        $params = [$customerId];
        if ($from) {
            $opening = (float) DB::value('SELECT COALESCE(SUM(debit - credit), 0) FROM customer_transactions WHERE customer_id = ? AND trans_date < ?', [$customerId, $from]);
            $where .= ' AND trans_date >= ?';
            $params[] = $from;
        }
        if ($to) {
            $where .= ' AND trans_date <= ?';
            $params[] = $to;
        }
        $rows = DB::all("SELECT * FROM customer_transactions WHERE $where ORDER BY trans_date, id", $params);
        $bal = $opening;
        $debit = $credit = 0.0;
        foreach ($rows as &$r) {
            $bal += (float) $r['debit'] - (float) $r['credit'];
            $debit += (float) $r['debit'];
            $credit += (float) $r['credit'];
            $r['balance'] = $bal;
        }
        return ['opening' => $opening, 'rows' => $rows, 'debit' => $debit, 'credit' => $credit, 'closing' => $bal];
    }

    /**
     * FIFO: tahsilatlar en eski borçtan düşülür.
     * @return array{balance: float, overdue: float, oldest_days: int, open: array}
     */
    public static function aging(array $customer, ?array $rows = null): array
    {
        $rows ??= DB::all('SELECT id, type, doc_no, trans_date, due_date, debit, credit, description FROM customer_transactions WHERE customer_id = ? ORDER BY trans_date, id', [$customer['id']]);
        $term = self::defaultTermDays($customer);
        $credits = 0.0;
        $debits = [];
        foreach ($rows as $r) {
            $credits += (float) $r['credit'];
            if ((float) $r['debit'] > 0) {
                $debits[] = $r;
            }
        }
        $today = strtotime(date('Y-m-d'));
        $open = [];
        $overdue = 0.0;
        $oldest = 0;
        $balance = 0.0;
        foreach ($debits as $d) {
            $amount = (float) $d['debit'];
            $applied = min($amount, $credits);
            $credits -= $applied;
            $remaining = round($amount - $applied, 2);
            if ($remaining <= 0.004) {
                continue;
            }
            $due = $d['due_date'] ?: date('Y-m-d', strtotime($d['trans_date'] . " +$term days"));
            $days = (int) floor(($today - strtotime($due)) / 86400);
            $open[] = $d + ['remaining' => $remaining, 'due' => $due, 'days_overdue' => $days];
            $balance += $remaining;
            if ($days > 0) {
                $overdue += $remaining;
                $oldest = max($oldest, $days);
            }
        }
        // Fazla ödeme varsa bakiye eksiye düşer
        $balance -= $credits;
        return ['balance' => round($balance, 2), 'overdue' => round($overdue, 2), 'oldest_days' => $oldest, 'open' => $open];
    }

    /** Tüm müşterilerin bakiye ve gecikme özeti [customer_id => aging] */
    public static function agingAll(bool $onlyPositive = true): array
    {
        $customers = [];
        foreach (DB::all('SELECT * FROM customers') as $c) {
            $customers[(int) $c['id']] = $c;
        }
        $byCustomer = [];
        $stmt = DB::query('SELECT id, customer_id, type, doc_no, trans_date, due_date, debit, credit, description FROM customer_transactions ORDER BY customer_id, trans_date, id');
        while ($r = $stmt->fetch()) {
            $byCustomer[(int) $r['customer_id']][] = $r;
        }
        $out = [];
        foreach ($byCustomer as $cid => $rows) {
            if (!isset($customers[$cid])) {
                continue;
            }
            $a = self::aging($customers[$cid], $rows);
            if (!$onlyPositive || $a['balance'] > 0.004) {
                $out[$cid] = $a + ['customer' => $customers[$cid]];
            }
        }
        return $out;
    }
}
