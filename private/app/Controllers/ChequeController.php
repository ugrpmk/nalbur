<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Core\Upload;
use App\Services\Cheques;
use App\Services\Ledger;
use App\Services\SupplierLedger;
use RuntimeException;

/**
 * Alınan ve verilen çek / senetler: takvim, liste, kart, durum işlemleri.
 */
final class ChequeController extends Controller
{
    private const DIR_PARAM = ['alinan' => 'received', 'verilen' => 'issued'];

    public function index(): void
    {
        $dir = self::DIR_PARAM[(string) input('yon', '')] ?? '';
        $status = (string) input('durum', '');
        $status = isset(Cheques::STATUSES[$status]) ? $status : '';
        $q = trim((string) input('q', ''));

        $month = (string) input('ay', date('Y-m'));
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            $month = date('Y-m');
        }
        $first = $month . '-01';
        $last = date('Y-m-t', strtotime($first));

        // Arama veya durum seçiliyse tarih süzgeci yok, düz liste
        $listMode = $q !== '' || $status !== '';
        $rows = $listMode
            ? Cheques::search(['direction' => $dir, 'status' => $status, 'q' => $q])
            : Cheques::search(['direction' => $dir, 'from' => $first, 'to' => $last]);

        // Bu aydan önce vadesi geçmiş ama sonuçlanmamış olanlar üstte gösterilir
        $overdue = $listMode ? [] : Cheques::search([
            'direction' => $dir, 'open' => true,
            'to' => min(date('Y-m-d', strtotime('-1 day')), date('Y-m-d', strtotime($first . ' -1 day'))),
        ]);

        // Takvim: gün başına alınan / verilen açık toplamlar
        $days = [];
        if (!$listMode) {
            foreach ($rows as $c) {
                $d = (int) substr($c['due_date'], 8, 2);
                $k = $c['direction'] === 'received' ? 'in' : 'out';
                $days[$d][$k] = ($days[$d][$k] ?? 0) + (float) $c['amount'];
                $days[$d]['n'] = ($days[$d]['n'] ?? 0) + 1;
                if (in_array($c['status'], Cheques::OPEN, true)) {
                    $days[$d]['open'] = true;
                }
            }
        }

        $this->view('cheques/index', [
            'title' => 'Çek ve Senetler',
            'rows' => $rows,
            'overdue' => $overdue,
            'summary' => Cheques::summary(),
            'days' => $days,
            'month' => $month,
            'listMode' => $listMode,
            'dir' => $dir,
            'status' => $status,
            'q' => $q,
        ]);
    }

    public function show(string $id): void
    {
        $c = Cheques::find((int) $id) ?? abort(404, 'Çek/senet bulunamadı');
        $this->view('cheques/show', [
            'title' => Cheques::KINDS[$c['kind']] . ($c['number'] ? ' ' . $c['number'] : ''),
            'c' => $c,
            'events' => DB::all('SELECT e.*, u.name AS user_name FROM cheque_events e LEFT JOIN users u ON u.id = e.user_id WHERE e.cheque_id = ? ORDER BY e.id', [$c['id']]),
            'locked' => Cheques::isLocked($c),
            'suppliers' => DB::all('SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name'),
            'bank' => $c['bank_account_id'] ? DB::one('SELECT bank_name, iban FROM bank_accounts WHERE id = ?', [$c['bank_account_id']]) : null,
            'creator' => DB::value('SELECT name FROM users WHERE id = ?', [$c['created_by']]),
        ]);
    }

    public function create(): void
    {
        $dir = self::DIR_PARAM[(string) input('yon', 'alinan')] ?? 'received';
        $c = [
            'id' => 0, 'direction' => $dir, 'kind' => input('tur') === 'senet' ? 'note' : 'cheque', 'number' => '', 'bank_name' => '', 'branch' => '', 'drawer' => '',
            'amount' => '', 'issue_date' => date('Y-m-d'), 'due_date' => '', 'customer_id' => null, 'supplier_id' => null, 'bank_account_id' => null,
            'photo' => null, 'notes' => '', 'customer_name' => null, 'supplier_name' => null,
        ];
        if ($cid = (int) input('musteri', 0)) {
            $cu = DB::one('SELECT id, name FROM customers WHERE id = ?', [$cid]);
            if ($cu) {
                $c = array_merge($c, ['direction' => 'received', 'customer_id' => $cu['id'], 'customer_name' => $cu['name'], 'drawer' => $cu['name']]);
            }
        }
        if ($sid = (int) input('toptanci', 0)) {
            $s = DB::one('SELECT id, name FROM suppliers WHERE id = ?', [$sid]);
            if ($s) {
                $c = array_merge($c, ['direction' => 'issued', 'supplier_id' => $s['id'], 'supplier_name' => $s['name']]);
            }
        }
        $this->form($c['direction'] === 'received' ? 'Çek / Senet Al' : 'Çek / Senet Ver', $c);
    }

    public function edit(string $id): void
    {
        $c = Cheques::find((int) $id) ?? abort(404, 'Çek/senet bulunamadı');
        $this->form('Çek / Senet Düzenle', $c);
    }

    private function form(string $title, array $c): void
    {
        $this->view('cheques/form', [
            'title' => $title,
            'c' => $c,
            'locked' => !empty($c['id']) && Cheques::isLocked($c),
            'suppliers' => DB::all('SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name'),
            'banks' => DB::all('SELECT id, bank_name, iban FROM bank_accounts WHERE is_active = 1 ORDER BY is_default DESC, sort_order, bank_name'),
            'bankNames' => DB::all("SELECT DISTINCT bank_name FROM cheques WHERE bank_name IS NOT NULL AND bank_name <> '' ORDER BY bank_name"),
        ]);
    }

    public function store(): void
    {
        $d = $this->formData(null);
        try {
            $id = DB::transaction(fn () => $this->insert($d));
        } catch (RuntimeException $e) {
            $this->failWith(['amount' => $e->getMessage()]);
        }
        $this->handlePhoto($id, null);
        $c = Cheques::find($id);
        Logger::log('cheque.create', sprintf('%s %s: %s — %s, vade %s', $c['direction'] === 'received' ? 'Alınan' : 'Verilen', Cheques::label($c), Cheques::party($c), money($c['amount']), date_tr($c['due_date'])), 'cheque', $id);
        flash('success', Cheques::KINDS[$c['kind']] . ' kaydedildi.' . ($c['customer_id'] ? ' Müşterinin hesabına tahsilat olarak işlendi.' : '') . ($c['supplier_id'] ? ' Toptancının hesabına ödeme olarak işlendi.' : ''));
        redirect('/cekler/' . $id);
    }

    private function insert(array $d): int
    {
        $doc = array_intersect_key($d, array_flip(['kind', 'number', 'bank_name', 'branch', 'drawer', 'due_date', 'notes']));
        $desc = Cheques::describe($d);
        if ($d['direction'] === 'received' && $d['customer_id']) {
            $tid = DB::insert('customer_transactions', [
                'customer_id' => $d['customer_id'], 'type' => 'payment', 'doc_no' => Ledger::nextDocNo('payment'), 'trans_date' => $d['issue_date'],
                'debit' => 0, 'credit' => $d['amount'], 'payment_method' => $d['kind'], 'description' => $desc, 'user_id' => Auth::id(),
            ]);
            return Cheques::syncCustomerPayment($tid, $doc);
        }
        if ($d['direction'] === 'issued' && $d['supplier_id']) {
            $tid = DB::insert('supplier_transactions', [
                'supplier_id' => $d['supplier_id'], 'type' => 'payment', 'doc_no' => SupplierLedger::nextDocNo('payment'), 'trans_date' => $d['issue_date'],
                'debit' => 0, 'credit' => $d['amount'], 'payment_method' => $d['kind'], 'bank_account_id' => $d['bank_account_id'],
                'doc_number' => $d['number'], 'doc_bank' => $d['bank_name'], 'doc_due_date' => $d['due_date'], 'description' => $desc, 'user_id' => Auth::id(),
            ]);
            return (int) Cheques::syncSupplierPayment($tid, $doc);
        }
        // Cariye bağlı olmayan çek/senet
        $status = Cheques::initialStatus($d['direction']);
        $id = DB::insert('cheques', array_merge($d, ['status' => $status, 'status_date' => $d['issue_date'], 'created_by' => Auth::id()]));
        Cheques::addEvent($id, $status, $d['issue_date'], $d['direction'] === 'received' ? 'Alındı' : 'Verildi');
        return $id;
    }

    public function update(string $id): void
    {
        $old = Cheques::find((int) $id) ?? abort(404);
        $d = $this->formData($old);
        $locked = Cheques::isLocked($old);
        if ($locked && abs((float) $old['amount'] - $d['amount']) > 0.004) {
            $this->failWith(['amount' => 'İşlem görmüş çek/senedin tutarı değiştirilemez. Önce son işlemi geri alın.']);
        }
        try {
            DB::transaction(function () use ($old, $d) {
                $desc = Cheques::describe($d);
                if ($old['customer_transaction_id']) {
                    DB::update('customer_transactions', ['credit' => $d['amount'], 'trans_date' => $d['issue_date'], 'payment_method' => $d['kind'], 'description' => $desc],
                        'id = :id', ['id' => $old['customer_transaction_id']]);
                }
                if ($old['supplier_transaction_id']) {
                    DB::update('supplier_transactions', [
                        'credit' => $d['amount'], 'trans_date' => $d['issue_date'], 'payment_method' => $d['kind'], 'bank_account_id' => $d['bank_account_id'],
                        'doc_number' => $d['number'], 'doc_bank' => $d['bank_name'], 'doc_due_date' => $d['due_date'], 'description' => $desc,
                    ], 'id = :id', ['id' => $old['supplier_transaction_id']]);
                }
                if ($old['endorse_transaction_id']) {
                    DB::update('supplier_transactions', ['doc_number' => $d['number'], 'doc_bank' => $d['bank_name'], 'doc_due_date' => $d['due_date'], 'description' => 'Ciro: ' . $desc],
                        'id = :id', ['id' => $old['endorse_transaction_id']]);
                }
                // Taraf değiştirilemez; yalnız belge bilgileri
                unset($d['direction'], $d['customer_id'], $d['supplier_id']);
                DB::update('cheques', $d, 'id = :id', ['id' => $old['id']]);
            });
        } catch (RuntimeException $e) {
            $this->failWith(['amount' => $e->getMessage()]);
        }
        $this->handlePhoto((int) $old['id'], $old['photo']);
        if (!empty($_POST['remove_photo']) && $old['photo'] && empty($_FILES['photo']['name'])) {
            Upload::delete($old['photo']);
            DB::update('cheques', ['photo' => null], 'id = :id', ['id' => $old['id']]);
        }
        Logger::log('cheque.update', sprintf('%s düzenlendi: %s → %s', Cheques::label($old), money($old['amount']), money($d['amount'])), 'cheque', (int) $old['id']);
        flash('success', 'Kaydedildi.');
        redirect('/cekler/' . $old['id']);
    }

    private function formData(?array $old): array
    {
        $dir = $old['direction'] ?? (input('direction') === 'issued' ? 'issued' : 'received');
        $kind = input('kind') === 'note' ? 'note' : 'cheque';
        $amount = round(parse_decimal(input('amount', '0')), 2);
        $due = $this->date('due_date');
        $errors = [];
        if ($amount <= 0) {
            $errors['amount'] = 'Tutarı girin.';
        }
        if (!$due) {
            $errors['due_date'] = 'Vade tarihini girin.';
        }
        $customerId = null;
        $supplierId = null;
        if (!$old) {
            if ($dir === 'received' && ($cid = (int) input('customer_id', 0))) {
                $customerId = DB::value('SELECT id FROM customers WHERE id = ?', [$cid]) ? $cid : null;
            }
            if ($dir === 'issued' && ($sid = (int) input('supplier_id', 0))) {
                $supplierId = DB::value('SELECT id FROM suppliers WHERE id = ?', [$sid]) ? $sid : null;
            }
        }
        $drawer = mb_substr(trim((string) input('drawer', '')), 0, 150) ?: null;
        if ($dir === 'received' && !$customerId && !$drawer && !$old) {
            $errors['drawer'] = 'Müşteri seçin ya da keşideciyi/borçluyu yazın.';
        }
        if ($errors) {
            $this->failWith($errors);
        }
        $bankId = (int) input('bank_account_id', 0) ?: null;
        if ($bankId && !DB::value('SELECT 1 FROM bank_accounts WHERE id = ?', [$bankId])) {
            $bankId = null;
        }
        $s = fn (string $k, int $len) => mb_substr(trim((string) input($k, '')), 0, $len) ?: null;
        return [
            'direction' => $dir,
            'kind' => $kind,
            'number' => $s('number', 50),
            'bank_name' => $kind === 'cheque' ? $s('bank_name', 100) : null,
            'branch' => $kind === 'cheque' ? $s('branch', 100) : null,
            'drawer' => $drawer,
            'amount' => $amount,
            'issue_date' => $this->date('issue_date') ?? date('Y-m-d'),
            'due_date' => $due,
            'customer_id' => $customerId,
            'supplier_id' => $supplierId,
            'bank_account_id' => $dir === 'issued' && $kind === 'cheque' ? $bankId : null,
            'notes' => $s('notes', 500),
        ];
    }

    private function handlePhoto(int $id, ?string $old): void
    {
        if (empty($_FILES['photo']['name'])) {
            return;
        }
        try {
            $path = Upload::image($_FILES['photo'], 'cekler', 'cek-' . $id, 1600);
        } catch (RuntimeException $e) {
            flash('warning', 'Fotoğraf yüklenemedi: ' . $e->getMessage());
            return;
        }
        if ($old) {
            Upload::delete($old);
        }
        DB::update('cheques', ['photo' => $path], 'id = :id', ['id' => $id]);
    }

    public function changeStatus(string $id): void
    {
        $c = Cheques::find((int) $id) ?? abort(404);
        $to = (string) input('status', '');
        $date = $this->date('event_date') ?? date('Y-m-d');
        try {
            Cheques::changeStatus($c, $to, $date, ['supplier_id' => (int) input('supplier_id', 0), 'note' => mb_substr(trim((string) input('note', '')), 0, 500)]);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/cekler/' . $c['id']);
        }
        $c2 = Cheques::find((int) $c['id']);
        Logger::log('cheque.status', sprintf('%s — %s: %s → %s%s', Cheques::label($c), money($c['amount']), Cheques::STATUSES[$c['status']], Cheques::STATUSES[$to],
            $to === 'endorsed' ? ' (' . $c2['endorsed_name'] . ')' : ''), 'cheque', (int) $c['id']);
        $msg = Cheques::KINDS[$c['kind']] . ': ' . Cheques::STATUSES[$to] . '.';
        $msg .= match ($to) {
            'endorsed' => ' ' . $c2['endorsed_name'] . ' hesabına ödeme olarak işlendi.',
            'bounced' => ($c['customer_id'] ? ' Tutar müşterinin borcuna geri eklendi.' : '') . ($c['status'] === 'endorsed' ? ' Toptancıya borcumuz geri yazıldı.' : ''),
            'returned' => $c['customer_id'] ? ' Tutar müşterinin borcuna geri eklendi.' : '',
            'cancelled' => $c['supplier_id'] ? ' Toptancıya borcumuz geri yazıldı.' : '',
            default => '',
        };
        flash('success', $msg);
        redirect('/cekler/' . $c['id']);
    }

    public function undo(string $id): void
    {
        $c = Cheques::find((int) $id) ?? abort(404);
        try {
            $prev = Cheques::undo($c);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/cekler/' . $c['id']);
        }
        Logger::log('cheque.undo', sprintf('%s — işlem geri alındı: %s → %s', Cheques::label($c), Cheques::STATUSES[$c['status']], Cheques::STATUSES[$prev]), 'cheque', (int) $c['id']);
        flash('success', 'Son işlem geri alındı. Durum: ' . Cheques::STATUSES[$prev] . '.');
        redirect('/cekler/' . $c['id']);
    }

    public function delete(string $id): void
    {
        $c = Cheques::find((int) $id) ?? abort(404);
        try {
            Cheques::delete($c);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/cekler/' . $c['id']);
        }
        if ($c['photo']) {
            Upload::delete($c['photo']);
        }
        Logger::log('cheque.delete', sprintf('%s silindi: %s — %s', Cheques::label($c), Cheques::party($c), money($c['amount'])), 'cheque', (int) $c['id'], ['kayıt' => $c]);
        flash('success', Cheques::KINDS[$c['kind']] . ' ve bağlı cari hareket silindi.');
        redirect('/cekler');
    }

    private function date(string $key): ?string
    {
        $v = (string) input($key, '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
    }
}
