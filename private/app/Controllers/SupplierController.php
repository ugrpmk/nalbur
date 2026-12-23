<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Services\SupplierLedger;

final class SupplierController extends Controller
{
    public function index(): void
    {
        $q = (string) input('q', '');
        $filter = (string) input('filtre', 'aktif');
        $where = [$filter === 'pasif' ? 's.is_active = 0' : 's.is_active = 1'];
        $params = [];
        foreach (preg_split('/\s+/', $q) as $w) {
            if ($w === '') {
                continue;
            }
            $where[] = '(s.name LIKE ? OR s.contact_person LIKE ? OR s.phone LIKE ?)';
            array_push($params, "%$w%", "%$w%", "%$w%");
        }
        $having = $filter === 'borclu' ? 'HAVING balance > 0.004' : '';
        $rows = DB::all(
            "SELECT s.*, COALESCE(SUM(t.debit - t.credit), 0) AS balance, MAX(t.trans_date) AS last_trans,
                    MAX(CASE WHEN t.type = 'purchase' THEN t.trans_date END) AS last_purchase
             FROM suppliers s LEFT JOIN supplier_transactions t ON t.supplier_id = s.id
             WHERE " . implode(' AND ', $where) . " GROUP BY s.id $having ORDER BY balance DESC, s.name",
            $params
        );
        $aging = SupplierLedger::agingAll();
        $upcoming = SupplierLedger::upcoming(30);
        $this->view('suppliers/index', [
            'title' => 'Toptancılar',
            'suppliers' => $rows,
            'aging' => $aging,
            'upcoming' => $upcoming,
            'totalDebt' => array_sum(array_column($aging, 'balance')),
            'overdue' => array_sum(array_column($aging, 'overdue')),
            'week' => array_sum(array_map(fn ($u) => $u['days'] <= 7 ? $u['amount'] : 0, $upcoming)),
        ]);
    }

    public function show(string $id): void
    {
        $s = $this->find((int) $id);
        $from = (string) input('baslangic', '');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : null;
        $this->view('suppliers/show', [
            'title' => $s['name'],
            's' => $s,
            'statement' => SupplierLedger::statement((int) $s['id'], $from),
            'aging' => SupplierLedger::aging($s),
            'from' => $from,
            'pendingDocs' => DB::tableExists('cheques') ? array_values(array_filter(
                \App\Services\Cheques::search(['supplier_id' => (int) $s['id']]),
                fn ($c) => $c['status'] === 'pending' || ($c['status'] === 'endorsed' && $c['due_date'] >= date('Y-m-d'))
            )) : [],
        ]);
    }

    public function create(): void
    {
        $this->view('suppliers/form', ['title' => 'Yeni Toptancı', 's' => [
            'id' => 0, 'name' => (string) input('ad', ''), 'contact_person' => '', 'phone' => '', 'phone2' => '', 'email' => '', 'address' => '',
            'tax_office' => '', 'tax_number' => '', 'iban' => '', 'iban_holder' => '', 'payment_days' => '', 'notes' => '', 'is_active' => 1,
        ]]);
    }

    public function edit(string $id): void
    {
        $this->view('suppliers/form', ['title' => 'Toptancıyı Düzenle', 's' => $this->find((int) $id)]);
    }

    public function store(): void
    {
        [$data, $errors] = $this->validate();
        if ($errors) {
            $this->failWith($errors);
        }
        $id = $this->insert($data);
        flash('success', 'Toptancı eklendi.');
        redirect('/toptancilar/' . $id);
    }

    public function quickStore(): void
    {
        [$data, $errors] = $this->validate();
        if ($errors) {
            json_response(['error' => reset($errors)], 422);
        }
        $id = $this->insert($data);
        json_response(['customer' => ['id' => $id, 'name' => $data['name'], 'phone' => $data['phone'], 'balance' => 0]]);
    }

    private function insert(array $data): int
    {
        $opening = parse_decimal($_POST['opening_balance'] ?? '');
        return DB::transaction(function () use ($data, $opening) {
            $data['created_by'] = Auth::id();
            $id = DB::insert('suppliers', $data);
            if (abs($opening) > 0.004) {
                DB::insert('supplier_transactions', [
                    'supplier_id' => $id,
                    'type' => 'opening',
                    'doc_no' => SupplierLedger::nextDocNo('opening'),
                    'trans_date' => date('Y-m-d'),
                    'description' => 'Devir bakiyesi',
                    'debit' => max(0, $opening),
                    'credit' => max(0, -$opening),
                    'user_id' => Auth::id(),
                ]);
            }
            Logger::log('supplier.create', 'Toptancı eklendi: ' . $data['name'] . (abs($opening) > 0.004 ? ' (devir ' . money($opening) . ')' : ''), 'supplier', $id);
            return $id;
        });
    }

    public function update(string $id): void
    {
        $old = $this->find((int) $id);
        [$data, $errors] = $this->validate();
        if ($errors) {
            $this->failWith($errors);
        }
        $data['is_active'] = !empty($_POST['is_active']) ? 1 : 0;
        DB::update('suppliers', $data, 'id = :id', ['id' => $old['id']]);
        $changes = [];
        foreach ($data as $k => $v) {
            if ((string) $old[$k] !== (string) $v) {
                $changes[$k] = ['önce' => $old[$k], 'sonra' => $v];
            }
        }
        if ($changes) {
            Logger::log('supplier.update', 'Toptancı güncellendi: ' . $data['name'], 'supplier', (int) $old['id'], $changes);
        }
        flash('success', 'Toptancı bilgileri kaydedildi.');
        redirect('/toptancilar/' . $old['id']);
    }

    public function delete(string $id): void
    {
        $s = $this->find((int) $id);
        if (DB::value('SELECT 1 FROM supplier_transactions WHERE supplier_id = ? LIMIT 1', [$s['id']])) {
            flash('warning', 'Hareketi olan toptancı silinemez. Bunun yerine pasif yapabilirsiniz.');
            redirect('/toptancilar/' . $s['id']);
        }
        DB::query('UPDATE products SET last_supplier_id = NULL WHERE last_supplier_id = ?', [$s['id']]);
        DB::query('DELETE FROM suppliers WHERE id = ?', [$s['id']]);
        Logger::log('supplier.delete', 'Toptancı silindi: ' . $s['name'], 'supplier', (int) $s['id'], $s);
        flash('success', 'Toptancı silindi.');
        redirect('/toptancilar');
    }

    public function search(): void
    {
        $q = trim((string) input('q', ''));
        $params = [];
        $where = 's.is_active = 1';
        foreach (preg_split('/\s+/', $q) as $w) {
            if ($w === '') {
                continue;
            }
            $where .= ' AND (s.name LIKE ? OR s.contact_person LIKE ? OR s.phone LIKE ?)';
            array_push($params, "%$w%", "%$w%", "%$w%");
        }
        $rows = DB::all(
            "SELECT s.id, s.name, s.phone, COALESCE(SUM(t.debit - t.credit), 0) AS balance
             FROM suppliers s LEFT JOIN supplier_transactions t ON t.supplier_id = s.id
             WHERE $where GROUP BY s.id ORDER BY s.name LIMIT 15",
            $params
        );
        json_response(['items' => array_map(fn ($r) => [
            'id' => (int) $r['id'], 'name' => $r['name'], 'phone' => $r['phone'], 'balance' => (float) $r['balance'],
        ], $rows)]);
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM suppliers WHERE id = ?', [$id]) ?? abort(404, 'Toptancı bulunamadı');
    }

    private function validate(): array
    {
        $name = trim((string) input('name', ''));
        $email = trim((string) input('email', ''));
        $iban = normalize_iban((string) input('iban', ''));
        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Toptancı adı zorunlu.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-posta adresi geçersiz.';
        }
        if ($iban !== '' && !valid_iban($iban)) {
            $errors['iban'] = 'IBAN geçersiz, kontrol edin.';
        }
        $days = trim((string) input('payment_days', ''));
        return [[
            'name' => mb_substr($name, 0, 150),
            'contact_person' => mb_substr(trim((string) input('contact_person', '')), 0, 100) ?: null,
            'phone' => trim((string) input('phone', '')) ?: null,
            'phone2' => trim((string) input('phone2', '')) ?: null,
            'email' => $email ?: null,
            'address' => mb_substr(trim((string) input('address', '')), 0, 500) ?: null,
            'tax_office' => trim((string) input('tax_office', '')) ?: null,
            'tax_number' => trim((string) input('tax_number', '')) ?: null,
            'iban' => $iban ?: null,
            'iban_holder' => mb_substr(trim((string) input('iban_holder', '')), 0, 150) ?: null,
            'payment_days' => $days === '' ? null : max(0, (int) $days),
            'notes' => trim((string) input('notes', '')) ?: null,
        ], $errors];
    }
}
