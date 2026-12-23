<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Services\Ledger;

final class CustomerController extends Controller
{
    private const PER_PAGE = 50;

    public function index(): void
    {
        $q = (string) input('q', '');
        $filter = (string) input('filtre', 'borclu');
        $sort = (string) input('sira', 'bakiye');

        $where = ['c.is_active = 1'];
        $params = [];
        if ($filter === 'pasif') {
            $where = ['c.is_active = 0'];
        }
        foreach (preg_split('/\s+/', $q) as $w) {
            if ($w === '') {
                continue;
            }
            $where[] = '(c.name LIKE ? OR c.phone LIKE ? OR c.phone2 LIKE ?)';
            array_push($params, "%$w%", "%$w%", "%$w%");
        }
        $having = match ($filter) {
            'borclu' => 'HAVING balance > 0.004',
            'alacakli' => 'HAVING balance < -0.004',
            default => '',
        };
        $order = match ($sort) {
            'ad' => 'c.name ASC',
            'son' => 'last_trans DESC',
            default => 'balance DESC',
        };

        $rows = DB::all(
            "SELECT c.*, COALESCE(SUM(t.debit - t.credit), 0) AS balance, MAX(t.trans_date) AS last_trans,
                    MAX(CASE WHEN t.credit > 0 THEN t.trans_date END) AS last_payment
             FROM customers c LEFT JOIN customer_transactions t ON t.customer_id = c.id
             WHERE " . implode(' AND ', $where) . "
             GROUP BY c.id $having ORDER BY $order",
            $params
        );

        $aging = Ledger::agingAll();
        if ($filter === 'geciken') {
            $rows = array_values(array_filter($rows, fn ($r) => ($aging[(int) $r['id']]['overdue'] ?? 0) > 0));
        }
        $total = count($rows);
        $page = max(1, (int) input('sayfa', 1));
        $pageRows = array_slice($rows, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        $this->view('customers/index', [
            'title' => 'Müşteriler',
            'customers' => $pageRows,
            'aging' => $aging,
            'total' => $total,
            'page' => $page,
            'pages' => (int) ceil($total / self::PER_PAGE),
            'sumBalance' => array_sum(array_map(fn ($a) => $a['balance'], $aging)),
            'sumOverdue' => array_sum(array_map(fn ($a) => $a['overdue'], $aging)),
        ]);
    }

    public function show(string $id): void
    {
        $c = $this->find((int) $id);
        $from = (string) input('baslangic', '');
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : null;
        $statement = Ledger::statement((int) $c['id'], $from);
        $this->view('customers/show', [
            'title' => $c['name'],
            'c' => $c,
            'statement' => $statement,
            'aging' => Ledger::aging($c),
            'from' => $from,
        ]);
    }

    public function create(): void
    {
        $this->view('customers/form', ['title' => 'Yeni Müşteri', 'c' => [
            'id' => 0, 'name' => (string) input('ad', ''), 'phone' => '', 'phone2' => '', 'email' => '', 'address' => '',
            'tax_office' => '', 'tax_number' => '', 'credit_limit' => '', 'payment_days' => '', 'notes' => '', 'is_active' => 1,
        ]]);
    }

    public function edit(string $id): void
    {
        $this->view('customers/form', ['title' => 'Müşteriyi Düzenle', 'c' => $this->find((int) $id)]);
    }

    public function store(): void
    {
        [$data, $errors] = $this->validate(0);
        if ($errors) {
            $this->failWith($errors);
        }
        $id = $this->insert($data);
        flash('success', 'Müşteri eklendi.');
        redirect('/musteriler/' . $id);
    }

    public function quickStore(): void
    {
        [$data, $errors] = $this->validate(0);
        if ($errors) {
            json_response(['error' => reset($errors), 'errors' => $errors], 422);
        }
        $id = $this->insert($data);
        json_response(['customer' => ['id' => $id, 'name' => $data['name'], 'phone' => $data['phone'], 'balance' => Ledger::balance($id)]]);
    }

    private function insert(array $data): int
    {
        $opening = parse_decimal($_POST['opening_balance'] ?? '');
        return DB::transaction(function () use ($data, $opening) {
            $data['public_token'] = bin2hex(random_bytes(16));
            $data['created_by'] = Auth::id();
            $id = DB::insert('customers', $data);
            if (abs($opening) > 0.004) {
                DB::insert('customer_transactions', [
                    'customer_id' => $id,
                    'type' => 'opening',
                    'doc_no' => Ledger::nextDocNo('opening'),
                    'trans_date' => date('Y-m-d'),
                    'description' => 'Devir bakiyesi',
                    'debit' => max(0, $opening),
                    'credit' => max(0, -$opening),
                    'user_id' => Auth::id(),
                ]);
            }
            Logger::log('customer.create', 'Müşteri eklendi: ' . $data['name'] . (abs($opening) > 0.004 ? ' (devir ' . money($opening) . ')' : ''), 'customer', $id);
            return $id;
        });
    }

    public function update(string $id): void
    {
        $old = $this->find((int) $id);
        [$data, $errors] = $this->validate((int) $id);
        if ($errors) {
            $this->failWith($errors);
        }
        $data['is_active'] = !empty($_POST['is_active']) ? 1 : 0;
        DB::update('customers', $data, 'id = :id', ['id' => $old['id']]);
        $changes = [];
        foreach ($data as $k => $v) {
            if ((string) $old[$k] !== (string) $v) {
                $changes[$k] = ['önce' => $old[$k], 'sonra' => $v];
            }
        }
        if ($changes) {
            Logger::log('customer.update', 'Müşteri güncellendi: ' . $data['name'], 'customer', (int) $old['id'], $changes);
        }
        flash('success', 'Müşteri bilgileri kaydedildi.');
        redirect('/musteriler/' . $old['id']);
    }

    public function delete(string $id): void
    {
        $c = $this->find((int) $id);
        if (DB::value('SELECT 1 FROM customer_transactions WHERE customer_id = ? LIMIT 1', [$c['id']])) {
            flash('warning', 'Hareketi olan müşteri silinemez. Bunun yerine pasif yapabilirsiniz.');
            redirect('/musteriler/' . $c['id']);
        }
        DB::query('DELETE FROM customers WHERE id = ?', [$c['id']]);
        Logger::log('customer.delete', 'Müşteri silindi: ' . $c['name'], 'customer', (int) $c['id'], $c);
        flash('success', 'Müşteri silindi.');
        redirect('/musteriler');
    }

    public function newToken(string $id): void
    {
        $c = $this->find((int) $id);
        DB::update('customers', ['public_token' => bin2hex(random_bytes(16))], 'id = :id', ['id' => $c['id']]);
        Logger::log('customer.token', 'Müşteri online ekstre linki yenilendi: ' . $c['name'], 'customer', (int) $c['id']);
        flash('success', 'Yeni link oluşturuldu. Eski link artık çalışmaz.');
        redirect('/musteriler/' . $c['id'] . '/ekstre');
    }

    public function search(): void
    {
        $q = trim((string) input('q', ''));
        $params = [];
        $where = 'c.is_active = 1';
        foreach (preg_split('/\s+/', $q) as $w) {
            if ($w === '') {
                continue;
            }
            $where .= ' AND (c.name LIKE ? OR c.phone LIKE ?)';
            array_push($params, "%$w%", "%$w%");
        }
        $rows = DB::all(
            "SELECT c.id, c.name, c.phone, COALESCE(SUM(t.debit - t.credit), 0) AS balance
             FROM customers c LEFT JOIN customer_transactions t ON t.customer_id = c.id
             WHERE $where GROUP BY c.id ORDER BY c.name LIMIT 15",
            $params
        );
        json_response(['items' => array_map(fn ($r) => [
            'id' => (int) $r['id'], 'name' => $r['name'], 'phone' => $r['phone'], 'balance' => (float) $r['balance'],
        ], $rows)]);
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM customers WHERE id = ?', [$id]) ?? abort(404, 'Müşteri bulunamadı');
    }

    private function validate(int $id): array
    {
        $name = trim((string) input('name', ''));
        $email = trim((string) input('email', ''));
        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Müşteri adı zorunlu.';
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'E-posta adresi geçersiz.';
        }
        $phone = trim((string) input('phone', ''));
        if ($phone !== '' && $id === 0 && DB::value('SELECT id FROM customers WHERE phone = ?', [$phone]) && empty($_POST['force'])) {
            $errors['phone'] = 'Bu telefon numarasıyla kayıtlı bir müşteri var.';
        }
        $limit = trim((string) input('credit_limit', ''));
        $days = trim((string) input('payment_days', ''));
        $data = [
            'name' => mb_substr($name, 0, 150),
            'phone' => $phone ?: null,
            'phone2' => trim((string) input('phone2', '')) ?: null,
            'email' => $email ?: null,
            'address' => mb_substr(trim((string) input('address', '')), 0, 500) ?: null,
            'tax_office' => trim((string) input('tax_office', '')) ?: null,
            'tax_number' => trim((string) input('tax_number', '')) ?: null,
            'credit_limit' => $limit === '' ? null : parse_decimal($limit),
            'payment_days' => $days === '' ? null : max(0, (int) $days),
            'notes' => trim((string) input('notes', '')) ?: null,
        ];
        return [$data, $errors];
    }
}
