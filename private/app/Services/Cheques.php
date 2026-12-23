<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use RuntimeException;

/**
 * Alınan ve verilen çek / senetler. Cari bağlantısı, durum geçişleri ve ciro.
 *
 * Alınan: portfolio → deposited / collected / endorsed / returned / bounced
 * Verilen: pending → paid / cancelled
 * Her geçiş cheque_events'e yazılır; son geçiş geri alınabilir.
 */
final class Cheques
{
    public const KINDS = ['cheque' => 'Çek', 'note' => 'Senet'];

    public const STATUSES = [
        'portfolio' => 'Portföyde',
        'deposited' => 'Tahsile verildi',
        'collected' => 'Tahsil edildi',
        'endorsed' => 'Ciro edildi',
        'returned' => 'İade edildi',
        'bounced' => 'Karşılıksız',
        'pending' => 'Ödenecek',
        'paid' => 'Ödendi',
        'cancelled' => 'Geri alındı',
    ];

    /** Durum rozet renkleri */
    public const BADGES = [
        'portfolio' => 'text-bg-light border', 'deposited' => 'text-bg-info', 'collected' => 'text-bg-success', 'endorsed' => 'text-bg-secondary',
        'returned' => 'text-bg-secondary', 'bounced' => 'text-bg-danger', 'pending' => 'text-bg-warning', 'paid' => 'text-bg-success', 'cancelled' => 'text-bg-secondary',
    ];

    /** Vadesi takip edilen (henüz sonuçlanmamış) durumlar */
    public const OPEN = ['portfolio', 'deposited', 'pending'];

    /** Durum geçişleri: [mevcut => [yeni => düğme yazısı]] */
    public const ACTIONS = [
        'received' => [
            'portfolio' => ['deposited' => 'Bankaya tahsile ver', 'collected' => 'Tahsil edildi', 'endorsed' => 'Toptancıya ciro et', 'returned' => 'Müşteriye iade et', 'bounced' => 'Karşılıksız çıktı'],
            'deposited' => ['collected' => 'Tahsil edildi', 'bounced' => 'Karşılıksız çıktı'],
            'endorsed' => ['bounced' => 'Karşılıksız çıktı (toptancı iade etti)'],
        ],
        'issued' => [
            'pending' => ['paid' => 'Ödendi', 'cancelled' => 'Geri alındı / iptal'],
        ],
    ];

    public static function initialStatus(string $direction): string
    {
        return $direction === 'received' ? 'portfolio' : 'pending';
    }

    public static function find(int $id): ?array
    {
        return DB::one(
            'SELECT c.*, cu.name AS customer_name, s.name AS supplier_name, es.name AS endorsed_name
             FROM cheques c
             LEFT JOIN customers cu ON cu.id = c.customer_id
             LEFT JOIN suppliers s ON s.id = c.supplier_id
             LEFT JOIN suppliers es ON es.id = c.endorsed_supplier_id
             WHERE c.id = ?',
            [$id]
        );
    }

    public static function label(array $c): string
    {
        return self::KINDS[$c['kind']] . ($c['number'] ? ' ' . $c['number'] : '') . ($c['bank_name'] ? ' · ' . $c['bank_name'] : '');
    }

    /** Cari hareket açıklaması */
    public static function describe(array $c): string
    {
        return trim(self::label($c) . ' · vade ' . date_tr($c['due_date']) . ($c['drawer'] ? ' · ' . $c['drawer'] : ''), ' ·');
    }

    /** İlk durumundan sonra işlem görmüş mü (tutar ve cari artık değiştirilemez) */
    public static function isLocked(array $c): bool
    {
        return $c['status'] !== self::initialStatus($c['direction'])
            || (int) DB::value('SELECT COUNT(*) FROM cheque_events WHERE cheque_id = ?', [$c['id']]) > 1;
    }

    public static function addEvent(int $chequeId, string $status, string $date, ?string $note = null): void
    {
        DB::insert('cheque_events', [
            'cheque_id' => $chequeId, 'status' => $status, 'event_date' => $date,
            'note' => $note !== null ? mb_substr($note, 0, 500) : null, 'user_id' => Auth::id(),
        ]);
    }

    /** Ödeme hareketine bağlı çek (yoksa null) */
    public static function forTransaction(string $side, int $transactionId): ?array
    {
        $col = $side === 'customer' ? 'customer_transaction_id' : 'supplier_transaction_id';
        $id = DB::value("SELECT id FROM cheques WHERE $col = ?", [$transactionId]);
        return $id ? self::find((int) $id) : null;
    }

    /**
     * Müşteri tahsilatından (çek/senet) alınan çeki oluşturur veya günceller.
     * $doc: kind, number, bank_name, branch, drawer, due_date (+ isteğe bağlı photo, notes)
     */
    public static function syncCustomerPayment(int $transactionId, array $doc): int
    {
        $t = DB::one('SELECT * FROM customer_transactions WHERE id = ?', [$transactionId]) ?? throw new RuntimeException('Tahsilat bulunamadı.');
        $data = array_merge($doc, [
            'direction' => 'received',
            'amount' => $t['credit'],
            'issue_date' => $t['trans_date'],
            'customer_id' => $t['customer_id'],
            'customer_transaction_id' => $t['id'],
        ]);
        return self::upsert($data, self::forTransaction('customer', $transactionId), 'customer_transactions', $transactionId, 'Müşteriden alındı');
    }

    /** Toptancı ödemesinden (çek/senet) verilen çeki oluşturur veya günceller. Ciro hareketleri atlanır. */
    public static function syncSupplierPayment(int $transactionId, array $doc): ?int
    {
        $t = DB::one('SELECT * FROM supplier_transactions WHERE id = ?', [$transactionId]) ?? throw new RuntimeException('Ödeme bulunamadı.');
        if ($t['reference_type'] === 'cheque_endorse') {
            return null;
        }
        $data = array_merge($doc, [
            'direction' => 'issued',
            'amount' => $t['credit'],
            'issue_date' => $t['trans_date'],
            'supplier_id' => $t['supplier_id'],
            'supplier_transaction_id' => $t['id'],
            'bank_account_id' => $t['bank_account_id'],
        ]);
        return self::upsert($data, self::forTransaction('supplier', $transactionId), 'supplier_transactions', $transactionId, 'Toptancıya verildi');
    }

    private static function upsert(array $data, ?array $old, string $table, int $transactionId, string $note): int
    {
        if ($old) {
            if (self::isLocked($old) && abs((float) $old['amount'] - (float) $data['amount']) > 0.004) {
                throw new RuntimeException('Bu ' . mb_strtolower(self::KINDS[$old['kind']]) . ' işlem gördüğü için tutarı değiştirilemez.');
            }
            DB::update('cheques', $data, 'id = :id', ['id' => $old['id']]);
            $id = (int) $old['id'];
        } else {
            $data['status'] = self::initialStatus($data['direction']);
            $data['status_date'] = $data['issue_date'];
            $data['created_by'] = Auth::id();
            $id = DB::insert('cheques', $data);
            self::addEvent($id, $data['status'], $data['issue_date'], $note);
        }
        DB::update($table, ['reference_type' => 'cheque', 'reference_id' => $id], 'id = :id', ['id' => $transactionId]);
        return $id;
    }

    /**
     * Ödeme hareketi silinirken veya çek/senet dışı bir ödeme şekline çevrilirken bağlı çeki kaldırır.
     * İşlem görmüş çek varsa hata verir.
     */
    public static function detachTransaction(string $side, int $transactionId): void
    {
        $c = self::forTransaction($side, $transactionId);
        if (!$c) {
            return;
        }
        if (self::isLocked($c)) {
            throw new RuntimeException(self::label($c) . ' "' . self::STATUSES[$c['status']] . '" durumunda. Önce çek/senet kartından son işlemi geri alın.');
        }
        DB::query('DELETE FROM cheques WHERE id = ?', [$c['id']]);
        $table = $side === 'customer' ? 'customer_transactions' : 'supplier_transactions';
        DB::query("UPDATE $table SET reference_type = NULL, reference_id = NULL WHERE id = ?", [$transactionId]);
    }

    /** Ciro hareketine (toptancı ödemesi) bağlı alınan çek */
    public static function forEndorsement(int $supplierTransactionId): ?array
    {
        $id = DB::value('SELECT id FROM cheques WHERE endorse_transaction_id = ?', [$supplierTransactionId]);
        return $id ? self::find((int) $id) : null;
    }

    /**
     * Durumu değiştirir ve cari etkilerini yazar.
     * @param array{supplier_id?: int, note?: string} $opt
     */
    public static function changeStatus(array $c, string $to, string $date, array $opt = []): void
    {
        $allowed = self::ACTIONS[$c['direction']][$c['status']] ?? [];
        if (!isset($allowed[$to])) {
            throw new RuntimeException('Bu durumdan "' . self::STATUSES[$to] . '" durumuna geçilemez.');
        }
        $note = trim((string) ($opt['note'] ?? '')) ?: null;
        $desc = self::describe($c);
        $userId = Auth::id();

        DB::transaction(function () use ($c, $to, $date, $opt, $note, $desc, $userId) {
            $update = ['status' => $to, 'status_date' => $date];
            $eventNote = $note;

            if ($to === 'endorsed') {
                $sid = (int) ($opt['supplier_id'] ?? 0);
                $s = DB::one('SELECT id, name FROM suppliers WHERE id = ?', [$sid]) ?? throw new RuntimeException('Ciro edilecek toptancıyı seçin.');
                $tid = DB::insert('supplier_transactions', [
                    'supplier_id' => $s['id'], 'type' => 'payment', 'doc_no' => SupplierLedger::nextDocNo('payment'), 'trans_date' => $date,
                    'debit' => 0, 'credit' => $c['amount'], 'payment_method' => $c['kind'],
                    'doc_number' => $c['number'], 'doc_bank' => $c['bank_name'], 'doc_due_date' => $c['due_date'],
                    'description' => 'Ciro: ' . $desc, 'reference_type' => 'cheque_endorse', 'reference_id' => $c['id'], 'user_id' => $userId,
                ]);
                $update += ['endorsed_supplier_id' => $s['id'], 'endorse_transaction_id' => $tid];
                $eventNote = trim($s['name'] . ($note ? ' — ' . $note : ''));
            }

            if ($to === 'bounced' || $to === 'returned') {
                // Müşterinin ödemesi geçersiz: borç geri yazılır
                if ($c['customer_id']) {
                    DB::insert('customer_transactions', [
                        'customer_id' => $c['customer_id'], 'type' => 'adjust_debit', 'doc_no' => Ledger::nextDocNo('adjust_debit'), 'trans_date' => $date,
                        'debit' => $c['amount'], 'credit' => 0,
                        'description' => ($to === 'bounced' ? 'Karşılıksız: ' : 'İade: ') . $desc,
                        'reference_type' => 'cheque_' . $to, 'reference_id' => $c['id'], 'user_id' => $userId,
                    ]);
                }
                // Ciro edilen karşılıksız çıktıysa toptancıya borcumuz geri gelir
                if ($to === 'bounced' && $c['status'] === 'endorsed' && $c['endorsed_supplier_id']) {
                    DB::insert('supplier_transactions', [
                        'supplier_id' => $c['endorsed_supplier_id'], 'type' => 'adjust_debit', 'doc_no' => SupplierLedger::nextDocNo('adjust_debit'), 'trans_date' => $date,
                        'debit' => $c['amount'], 'credit' => 0, 'description' => 'Ciro edilen karşılıksız: ' . $desc,
                        'reference_type' => 'cheque_bounced', 'reference_id' => $c['id'], 'user_id' => $userId,
                    ]);
                }
            }

            if ($to === 'cancelled' && $c['supplier_id']) {
                // Verdiğimiz çek geri alındı: ödeme geçersiz, borç geri yazılır
                DB::insert('supplier_transactions', [
                    'supplier_id' => $c['supplier_id'], 'type' => 'adjust_debit', 'doc_no' => SupplierLedger::nextDocNo('adjust_debit'), 'trans_date' => $date,
                    'debit' => $c['amount'], 'credit' => 0, 'description' => 'Geri alındı: ' . $desc,
                    'reference_type' => 'cheque_cancelled', 'reference_id' => $c['id'], 'user_id' => $userId,
                ]);
            }

            DB::update('cheques', $update, 'id = :id', ['id' => $c['id']]);
            self::addEvent((int) $c['id'], $to, $date, $eventNote);
        });
    }

    /** Son durum değişikliğini ve cari etkilerini geri alır */
    public static function undo(array $c): string
    {
        $events = DB::all('SELECT * FROM cheque_events WHERE cheque_id = ? ORDER BY id DESC LIMIT 2', [$c['id']]);
        if (count($events) < 2) {
            throw new RuntimeException('Geri alınacak işlem yok.');
        }
        [$last, $prev] = $events;
        $from = $c['status'];

        DB::transaction(function () use ($c, $last, $prev, $from) {
            $update = ['status' => $prev['status'], 'status_date' => $prev['event_date']];
            if ($from === 'endorsed') {
                if ($c['endorse_transaction_id']) {
                    DB::query('DELETE FROM supplier_transactions WHERE id = ?', [$c['endorse_transaction_id']]);
                }
                $update += ['endorsed_supplier_id' => null, 'endorse_transaction_id' => null];
            }
            if (in_array($from, ['bounced', 'returned', 'cancelled'], true)) {
                DB::query('DELETE FROM customer_transactions WHERE reference_type = ? AND reference_id = ?', ['cheque_' . $from, $c['id']]);
                DB::query('DELETE FROM supplier_transactions WHERE reference_type = ? AND reference_id = ?', ['cheque_' . $from, $c['id']]);
            }
            DB::update('cheques', $update, 'id = :id', ['id' => $c['id']]);
            DB::query('DELETE FROM cheque_events WHERE id = ?', [$last['id']]);
        });
        return $prev['status'];
    }

    /** Silinebilir mi: işlem görmemiş olmalı */
    public static function delete(array $c): void
    {
        if (self::isLocked($c)) {
            throw new RuntimeException('İşlem görmüş ' . mb_strtolower(self::KINDS[$c['kind']]) . ' silinemez. Önce son işlemi geri alın.');
        }
        DB::transaction(function () use ($c) {
            if ($c['customer_transaction_id']) {
                DB::query('DELETE FROM customer_transactions WHERE id = ?', [$c['customer_transaction_id']]);
            }
            if ($c['supplier_transaction_id']) {
                DB::query('DELETE FROM supplier_transactions WHERE id = ?', [$c['supplier_transaction_id']]);
            }
            DB::query('DELETE FROM cheques WHERE id = ?', [$c['id']]);
        });
    }

    /**
     * Liste sorgusu.
     * @param array{direction?: string, status?: string, from?: string, to?: string, q?: string, open?: bool, customer_id?: int, supplier_id?: int} $f
     */
    public static function search(array $f, int $limit = 500): array
    {
        $where = ['1=1'];
        $p = [];
        if (!empty($f['direction'])) {
            $where[] = 'c.direction = ?';
            $p[] = $f['direction'];
        }
        if (!empty($f['status'])) {
            $where[] = 'c.status = ?';
            $p[] = $f['status'];
        }
        if (!empty($f['open'])) {
            $where[] = "c.status IN ('portfolio','deposited','pending')";
        }
        if (!empty($f['from'])) {
            $where[] = 'c.due_date >= ?';
            $p[] = $f['from'];
        }
        if (!empty($f['to'])) {
            $where[] = 'c.due_date <= ?';
            $p[] = $f['to'];
        }
        if (!empty($f['customer_id'])) {
            $where[] = 'c.customer_id = ?';
            $p[] = $f['customer_id'];
        }
        if (!empty($f['supplier_id'])) {
            $where[] = '(c.supplier_id = ? OR c.endorsed_supplier_id = ?)';
            $p[] = $f['supplier_id'];
            $p[] = $f['supplier_id'];
        }
        if (!empty($f['q'])) {
            $where[] = '(c.number LIKE ? OR c.bank_name LIKE ? OR c.drawer LIKE ? OR cu.name LIKE ? OR s.name LIKE ? OR es.name LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, $like, $like, $like, $like, $like);
        }
        return DB::all(
            'SELECT c.*, cu.name AS customer_name, s.name AS supplier_name, es.name AS endorsed_name
             FROM cheques c
             LEFT JOIN customers cu ON cu.id = c.customer_id
             LEFT JOIN suppliers s ON s.id = c.supplier_id
             LEFT JOIN suppliers es ON es.id = c.endorsed_supplier_id
             WHERE ' . implode(' AND ', $where) . '
             ORDER BY c.due_date, c.id
             LIMIT ' . $limit,
            $p
        );
    }

    /** Karşı taraf adı (liste için) */
    public static function party(array $c): string
    {
        if ($c['direction'] === 'received') {
            $name = $c['customer_name'] ?: ($c['drawer'] ?: '—');
            return $c['status'] === 'endorsed' && $c['endorsed_name'] ? $name . ' → ' . $c['endorsed_name'] : $name;
        }
        return $c['supplier_name'] ?: ($c['drawer'] ?: '—');
    }

    /** Özet: portföy, tahsilde, ödenecek, vadesi geçenler */
    public static function summary(): array
    {
        $rows = DB::all("SELECT direction, status, COUNT(*) n, SUM(amount) total, SUM(due_date < CURDATE()) late_n, SUM(IF(due_date < CURDATE(), amount, 0)) late_total
                         FROM cheques WHERE status IN ('portfolio','deposited','pending') GROUP BY direction, status");
        $out = ['portfolio' => [0, 0.0], 'deposited' => [0, 0.0], 'pending' => [0, 0.0], 'late_in' => [0, 0.0], 'late_out' => [0, 0.0]];
        foreach ($rows as $r) {
            $out[$r['status']] = [(int) $r['n'], (float) $r['total']];
            $k = $r['direction'] === 'received' ? 'late_in' : 'late_out';
            $out[$k][0] += (int) $r['late_n'];
            $out[$k][1] += (float) $r['late_total'];
        }
        return $out;
    }

    /** Önümüzdeki günlerde vadesi gelen (ve geçmiş) açık çek/senetler */
    public static function upcoming(int $days, ?string $direction = null): array
    {
        return self::search(['open' => true, 'to' => date('Y-m-d', strtotime("+$days days")), 'direction' => $direction], 100);
    }

    /** Toptancı ödeme formundaki ödeme için doküman alanlarını okur */
    public static function docFromInput(string $kind): array
    {
        $s = fn (string $k, int $len) => mb_substr(trim((string) input($k, '')), 0, $len) ?: null;
        return [
            'kind' => $kind,
            'number' => $s('doc_number', 50),
            'bank_name' => $kind === 'cheque' ? $s('doc_bank', 100) : null,
            'branch' => $kind === 'cheque' ? $s('doc_branch', 100) : null,
            'drawer' => $s('doc_drawer', 150),
            'due_date' => (string) input('doc_due_date', ''),
        ];
    }
}
