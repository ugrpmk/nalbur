<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;

/**
 * Fiyat teklifleri.
 */
final class Quotes
{
    public const STATUSES = [
        'draft' => ['Taslak', 'text-bg-light border'],
        'sent' => ['Gönderildi', 'text-bg-info'],
        'accepted' => ['Kabul edildi', 'text-bg-success'],
        'rejected' => ['Reddedildi', 'text-bg-secondary'],
        'expired' => ['Süresi doldu', 'text-bg-warning'],
    ];

    public static function nextNo(): string
    {
        $key = 'doc.next.TK';
        $n = max(1, (int) Settings::get($key, '1'));
        do {
            $no = sprintf('TK-%06d', $n++);
        } while (DB::value('SELECT 1 FROM quotes WHERE quote_no = ?', [$no]));
        Settings::set($key, (string) $n);
        return $no;
    }

    /** Görünen durum: geçerlilik tarihi geçmiş açık teklifler "süresi doldu" */
    public static function status(array $q): string
    {
        if (in_array($q['status'], ['draft', 'sent'], true) && $q['valid_until'] && $q['valid_until'] < date('Y-m-d')) {
            return 'expired';
        }
        return $q['status'];
    }

    public static function find(int $id): ?array
    {
        return DB::one('SELECT q.*, u.name AS user_name FROM quotes q LEFT JOIN users u ON u.id = q.user_id WHERE q.id = ?', [$id]);
    }

    public static function items(int $quoteId): array
    {
        return DB::all('SELECT * FROM quote_items WHERE quote_id = ? ORDER BY sort_order, id', [$quoteId]);
    }

    public static function publicUrl(array $q): string
    {
        return base_url('teklif/' . $q['public_token']);
    }

    /** Belgede gösterilecek banka hesapları */
    public static function banks(array $q): array
    {
        if (!$q['show_banks']) {
            return [];
        }
        return Documents::banks($q['bank_ids'] !== null && $q['bank_ids'] !== '' ? explode(',', $q['bank_ids']) : null);
    }

    /**
     * Satırın belgede gösterilecek birim fiyatı ve tutarı (KDV dahil/hariç görünüm).
     * @return array{price: float, amount: float}
     */
    public static function displayLine(array $q, array $it): array
    {
        $qty = (float) $it['quantity'] ?: 1;
        $incl = $q['display_vat'] === 'incl';
        $vat = (float) $it['vat_rate'];
        $unit = (float) $it['unit_price'];
        if ($q['prices_include_vat'] && !$incl) {
            $unit /= 1 + $vat / 100;
        } elseif (!$q['prices_include_vat'] && $incl) {
            $unit *= 1 + $vat / 100;
        }
        return ['price' => $unit, 'amount' => $incl ? (float) $it['line_total'] : (float) $it['line_net']];
    }

    /**
     * KDV ayrıca gösterilmeyen belgede alt toplam: KDV dahil liste tutarı ve iskonto (KDV dahil)
     * @return array{gross: float, discount: float}
     */
    public static function inclTotals(array $q, array $items): array
    {
        $gross = 0.0;
        foreach ($items as $it) {
            $gross += round(self::displayLine($q, $it)['price'] * (float) $it['quantity'], 2);
        }
        $disc = round($gross - (float) $q['total'], 2);
        return ['gross' => round($gross, 2), 'discount' => $disc >= 0.01 ? $disc : 0.0];
    }

    /** KDV oranına göre döküm [oran => [matrah, kdv]] */
    public static function vatBreakdown(array $items): array
    {
        $out = [];
        foreach ($items as $it) {
            $k = rtrim(rtrim(number_format((float) $it['vat_rate'], 2, '.', ''), '0'), '.');
            $out[$k][0] = ($out[$k][0] ?? 0) + (float) $it['line_net'];
            $out[$k][1] = ($out[$k][1] ?? 0) + (float) $it['line_vat'];
        }
        ksort($out, SORT_NUMERIC);
        return $out;
    }

    /** Kabul edilen teklifi müşterinin hesabına veresiye olarak işler */
    public static function toSale(array $q, ?string $dueDate = null): int
    {
        if (!$q['customer_id']) {
            throw new \RuntimeException('Veresiyeye aktarmak için teklifte kayıtlı bir müşteri seçili olmalı.');
        }
        if ($q['transaction_id'] && DB::value('SELECT 1 FROM customer_transactions WHERE id = ?', [$q['transaction_id']])) {
            throw new \RuntimeException('Bu teklif zaten veresiyeye aktarılmış.');
        }
        $items = self::items((int) $q['id']);
        return DB::transaction(function () use ($q, $items, $dueDate) {
            // Düğmeye iki kez basılırsa ikinci istek burada durur
            $tid = DB::value('SELECT transaction_id FROM quotes WHERE id = ?', [$q['id']]);
            if ($tid && DB::value('SELECT 1 FROM customer_transactions WHERE id = ?', [$tid])) {
                throw new \RuntimeException('Bu teklif zaten veresiyeye aktarılmış.');
            }
            $tid = DB::insert('customer_transactions', [
                'customer_id' => $q['customer_id'], 'type' => 'sale', 'doc_no' => Ledger::nextDocNo('sale'), 'trans_date' => date('Y-m-d'),
                'due_date' => $dueDate, 'description' => 'Teklif ' . $q['quote_no'] . ($q['subject'] ? ' — ' . $q['subject'] : ''),
                'entry_mode' => 'items', 'prices_include_vat' => $q['prices_include_vat'],
                'subtotal' => $q['subtotal'], 'discount_total' => $q['discount_total'], 'vat_total' => $q['vat_total'], 'debit' => $q['total'], 'credit' => 0,
                'reference_type' => 'quote', 'reference_id' => $q['id'], 'user_id' => Auth::id(),
            ]);
            foreach ($items as $it) {
                unset($it['id'], $it['quote_id']);
                DB::insert('customer_transaction_items', $it + ['transaction_id' => $tid]);
            }
            Stock::sync('credit', $tid, $items, -1, 'Teklif ' . $q['quote_no']);
            DB::update('quotes', ['transaction_id' => $tid, 'status' => 'accepted', 'status_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $q['id']]);
            return $tid;
        });
    }
}
