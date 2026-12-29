<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Settings;

/**
 * Toptancı cari hesabı. Bakiye artı ise toptancıya borçluyuz.
 */
final class SupplierLedger
{
    public const TYPES = [
        'purchase' => 'Alış',
        'payment' => 'Ödeme',
        'return' => 'İade',
        'opening' => 'Devir bakiyesi',
        'adjust_debit' => 'Borç düzeltme',
        'adjust_credit' => 'Alacak düzeltme',
    ];

    public const METHODS = [
        'cash' => 'Nakit',
        'card' => 'Kredi kartı',
        'transfer' => 'Havale / EFT',
        'cheque' => 'Çek',
        'note' => 'Senet',
        'other' => 'Diğer',
    ];

    private const DOC_PREFIX = ['purchase' => 'A', 'payment' => 'O', 'return' => 'AI', 'opening' => 'AD', 'adjust_debit' => 'AZ', 'adjust_credit' => 'AZ'];

    public static function nextDocNo(string $type): string
    {
        $prefix = self::DOC_PREFIX[$type] ?? 'AX';
        $key = 'doc.next.' . $prefix;
        $n = max(1, (int) Settings::get($key, '1'));
        do {
            $no = sprintf('%s-%06d', $prefix, $n++);
        } while (DB::value('SELECT 1 FROM supplier_transactions WHERE doc_no = ?', [$no]));
        Settings::set($key, (string) $n);
        return $no;
    }

    public static function balance(int $supplierId): float
    {
        return (float) DB::value('SELECT COALESCE(SUM(debit - credit), 0) FROM supplier_transactions WHERE supplier_id = ?', [$supplierId]);
    }

    public static function statement(int $supplierId, ?string $from = null, ?string $to = null): array
    {
        $opening = 0.0;
        $where = 'supplier_id = ?';
        $params = [$supplierId];
        if ($from) {
            $opening = (float) DB::value('SELECT COALESCE(SUM(debit - credit), 0) FROM supplier_transactions WHERE supplier_id = ? AND trans_date < ?', [$supplierId, $from]);
            $where .= ' AND trans_date >= ?';
            $params[] = $from;
        }
        if ($to) {
            $where .= ' AND trans_date <= ?';
            $params[] = $to;
        }
        $rows = DB::all("SELECT * FROM supplier_transactions WHERE $where ORDER BY trans_date, id", $params);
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

    /** Ödenmemiş alışlar (ödemeler en eski alıştan düşülür) */
    public static function aging(array $supplier): array
    {
        $rows = DB::all('SELECT id, type, doc_no, invoice_no, trans_date, due_date, debit, credit, description FROM supplier_transactions WHERE supplier_id = ? ORDER BY trans_date, id', [$supplier['id']]);
        return Ledger::aging($supplier, $rows);
    }

    /** Tüm toptancıların borç özeti [supplier_id => aging + supplier] */
    public static function agingAll(): array
    {
        $suppliers = [];
        foreach (DB::all('SELECT * FROM suppliers') as $s) {
            $suppliers[(int) $s['id']] = $s;
        }
        $by = [];
        $stmt = DB::query('SELECT id, supplier_id, type, doc_no, invoice_no, trans_date, due_date, debit, credit, description FROM supplier_transactions ORDER BY supplier_id, trans_date, id');
        while ($r = $stmt->fetch()) {
            $by[(int) $r['supplier_id']][] = $r;
        }
        $out = [];
        foreach ($by as $sid => $rows) {
            if (isset($suppliers[$sid])) {
                $a = Ledger::aging($suppliers[$sid], $rows);
                if ($a['balance'] > 0.004) {
                    $out[$sid] = $a + ['supplier' => $suppliers[$sid]];
                }
            }
        }
        return $out;
    }

    /**
     * Önümüzdeki günlerde yapılacak ödemeler: vadesi gelen alışlar ve verdiğimiz çek/senetlerin vadesi.
     * @return array<int, array{date: string, kind: string, supplier_id: int, supplier: string, amount: float, label: string, id: int, days: int}>
     */
    public static function upcoming(int $days = 30): array
    {
        $until = date('Y-m-d', strtotime("+$days days"));
        $today = strtotime(date('Y-m-d'));
        $list = [];
        foreach (self::agingAll() as $sid => $a) {
            foreach ($a['open'] as $o) {
                if ($o['due'] <= $until) {
                    $list[] = [
                        'date' => $o['due'], 'kind' => 'purchase', 'supplier_id' => $sid, 'supplier' => $a['supplier']['name'],
                        'amount' => $o['remaining'], 'label' => 'Alış ' . ($o['invoice_no'] ?: $o['doc_no']), 'id' => (int) $o['id'],
                        'days' => (int) floor((strtotime($o['due']) - $today) / 86400),
                    ];
                }
            }
        }
        foreach (DB::tableExists('cheques') ? Cheques::upcoming($days, 'issued') : [] as $c) {
            $list[] = [
                'date' => $c['due_date'], 'kind' => $c['kind'], 'supplier_id' => (int) $c['supplier_id'], 'supplier' => Cheques::party($c),
                'amount' => (float) $c['amount'], 'label' => Cheques::label($c), 'id' => (int) $c['id'],
                'days' => (int) floor((strtotime($c['due_date']) - $today) / 86400),
            ];
        }
        usort($list, fn ($a, $b) => strcmp($a['date'], $b['date']));
        return $list;
    }

    /**
     * Alıştaki birim fiyatlarla ürün maliyetlerini günceller (yalnız TL maliyetli ürünler).
     * @return array{updated: int, skipped: array<string>}
     */
    public static function updateCosts(array $items, bool $includesVat, ?int $userId): array
    {
        $updated = 0;
        $skipped = [];
        foreach ($items as $it) {
            if (empty($it['product_id']) || (float) $it['quantity'] <= 0) {
                continue;
            }
            $p = ProductRepo::find((int) $it['product_id']);
            if (!$p) {
                continue;
            }
            if ($p['cost_currency'] !== 'TRY') {
                $skipped[] = $p['name'] . ' (' . $p['cost_currency'] . ' maliyetli)';
                continue;
            }
            // İskonto düşülmüş birim fiyat, KDV hariç. Kuruşa yuvarlanan satır tutarından değil birim fiyattan
            // hesaplanır; yoksa 0,085 TL'lik ürünün maliyeti kayar
            $net = (float) $it['unit_price'] * (1 - min(100.0, max(0.0, (float) ($it['discount_rate'] ?? 0))) / 100);
            if ($includesVat) {
                $net /= 1 + max(0.0, (float) $it['vat_rate']) / 100;
            }
            if ($net <= 0) {
                continue;
            }
            $vat = (float) $p['vat_rate'];
            $newCost = $p['cost_includes_vat'] ? round($net * (1 + $vat / 100), 4) : round($net, 4);
            if (abs($newCost - (float) $p['cost_price']) < 0.0001) {
                continue;
            }
            $data = ['cost_price' => $newCost];
            if ($p['price_mode'] === 'auto') {
                $data['sale_price'] = Pricing::salePrice($net, (float) $p['profit_rate'], $vat);
            } else {
                $data['profit_rate'] = max(-99.99, min(99999, Pricing::profitFromSale($net, (float) $p['sale_price'], $vat)));
            }
            if (($data['sale_price'] ?? null) !== null && abs($data['sale_price'] - (float) $p['sale_price']) > 0.001) {
                $data['price_updated_at'] = date('Y-m-d H:i:s');
            }
            DB::update('products', $data, 'id = :id', ['id' => $p['id']]);
            ProductRepo::addHistory(array_merge($p, $data), 'purchase', $userId);
            $updated++;
        }
        return ['updated' => $updated, 'skipped' => $skipped];
    }
}
