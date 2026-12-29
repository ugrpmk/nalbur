<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Services\Cheques;
use App\Services\Ledger;
use App\Services\ProductRepo;
use App\Services\Sales;
use RuntimeException;

final class TransactionController extends Controller
{
    // ---- Veresiye ----

    public function createSale(): void
    {
        $customer = null;
        if ($cid = (int) input('musteri', 0)) {
            $customer = DB::one('SELECT id, name, phone FROM customers WHERE id = ?', [$cid]);
            if ($customer) {
                $customer['balance'] = Ledger::balance($cid);
            }
        }
        $this->view('transactions/sale_form', [
            'title' => 'Veresiye Ekle',
            't' => [
                'id' => 0, 'customer_id' => $customer['id'] ?? null, 'trans_date' => date('Y-m-d'), 'due_date' => '',
                'description' => '', 'entry_mode' => 'items', 'prices_include_vat' => 1,
            ],
            'items' => [],
            'customer' => $customer,
            'vatRates' => ProductRepo::vatRates(),
            'units' => ProductRepo::units(),
        ]);
    }

    public function editSale(string $id): void
    {
        $t = $this->find((int) $id, ['sale']);
        if ($sale = Sales::forTransaction($t)) {
            $this->view('transactions/pos_edit', [
                'title' => 'Vade ve Açıklama', 't' => $t, 'sale' => $sale,
                'customer' => DB::one('SELECT id, name FROM customers WHERE id = ?', [$t['customer_id']]),
            ]);
            return;
        }
        $customer = DB::one('SELECT id, name, phone FROM customers WHERE id = ?', [$t['customer_id']]);
        $customer['balance'] = Ledger::balance((int) $customer['id']);
        $this->view('transactions/sale_form', [
            'title' => 'Veresiyeyi Düzenle',
            't' => $t,
            'items' => DB::all('SELECT * FROM customer_transaction_items WHERE transaction_id = ? ORDER BY sort_order, id', [$t['id']]),
            'customer' => $customer,
            'vatRates' => ProductRepo::vatRates(),
            'units' => ProductRepo::units(),
        ]);
    }

    public function storeSale(): void
    {
        $this->saveSale(null);
    }

    public function updateSale(string $id): void
    {
        $t = $this->find((int) $id, ['sale']);
        if (Sales::forTransaction($t)) {
            // Hızlı satıştan gelen kayıt: ürün ve tutar satış fişine bağlıdır
            DB::update('customer_transactions', [
                'due_date' => $this->date('due_date'),
                'description' => mb_substr(trim((string) input('description', '')), 0, 500) ?: null,
            ], 'id = :id', ['id' => $t['id']]);
            Logger::log('credit.update', 'Veresiye vadesi / açıklaması düzeltildi: ' . $t['doc_no'], 'transaction', (int) $t['id']);
            flash('success', 'Vade ve açıklama kaydedildi.');
            redirect('/hareket/' . $t['id']);
        }
        $this->saveSale($t);
    }

    /** Hızlı satışa bağlı kayıt müşteri hesabından silinemez / tutarı değiştirilemez */
    private function guardPos(array $t): void
    {
        if ($sale = Sales::forTransaction($t)) {
            flash('danger', 'Bu kayıt ' . $sale['sale_no'] . ' numaralı satış fişine bağlı. Satışlar sayfasından fişi açıp iptal edin ya da iade alın; müşterinin hesabı kendiliğinden düzelir.');
            redirect('/hareket/' . $t['id']);
        }
    }

    // ---- Veresiye hesabına iade (müşteri ürün geri getirdi, borcundan düşülür) ----

    public function createReturn(string $id): void
    {
        $customer = DB::one('SELECT id, name, phone FROM customers WHERE id = ?', [(int) $id]) ?? abort(404, 'Müşteri bulunamadı');
        $customer['balance'] = Ledger::balance((int) $customer['id']);
        $this->view('transactions/sale_form', [
            'title' => 'İade Al',
            't' => [
                'id' => 0, 'type' => 'return', 'customer_id' => $customer['id'], 'trans_date' => date('Y-m-d'), 'due_date' => '',
                'description' => '', 'entry_mode' => 'items', 'prices_include_vat' => 1,
            ],
            'items' => [],
            'customer' => $customer,
            'vatRates' => ProductRepo::vatRates(),
            'units' => ProductRepo::units(),
        ]);
    }

    public function editReturn(string $id): void
    {
        $t = $this->find((int) $id, ['return']);
        if ($t['reference_type']) {
            abort(404, 'Bu iade satış fişinden alındı; satış sayfasından yönetilir.');
        }
        $customer = DB::one('SELECT id, name, phone FROM customers WHERE id = ?', [$t['customer_id']]);
        $customer['balance'] = Ledger::balance((int) $customer['id']);
        $this->view('transactions/sale_form', [
            'title' => 'İadeyi Düzenle',
            't' => $t,
            'items' => DB::all('SELECT * FROM customer_transaction_items WHERE transaction_id = ? ORDER BY sort_order, id', [$t['id']]),
            'customer' => $customer,
            'vatRates' => ProductRepo::vatRates(),
            'units' => ProductRepo::units(),
        ]);
    }

    public function storeReturn(): void
    {
        $this->saveSale(null, 'return');
    }

    public function updateReturn(string $id): void
    {
        $t = $this->find((int) $id, ['return']);
        if ($t['reference_type']) {
            abort(404);
        }
        $this->saveSale($t, 'return');
    }

    private function saveSale(?array $old, string $type = 'sale'): void
    {
        $isReturn = $type === 'return';
        $customerId = (int) input('customer_id', 0);
        $customer = DB::one('SELECT * FROM customers WHERE id = ?', [$customerId]);
        $mode = input('entry_mode') === 'amount' ? 'amount' : 'items';
        $includesVat = !empty($_POST['prices_include_vat']);
        $date = $this->date('trans_date') ?? date('Y-m-d');
        $due = $this->date('due_date');
        $errors = [];

        if (!$customer) {
            $errors['customer_id'] = 'Müşteri seçin.';
        }

        $items = [];
        if ($mode === 'items') {
            $raw = $_POST['items'] ?? [];
            foreach ((array) $raw as $it) {
                $name = trim((string) ($it['name'] ?? ''));
                $qty = parse_decimal($it['quantity'] ?? '1');
                if ($name === '') {
                    continue;
                }
                if ($qty <= 0) {
                    $errors['items'] = '"' . $name . '" için miktar sıfırdan büyük olmalı.';
                }
                $pid = (int) ($it['product_id'] ?? 0);
                $items[] = [
                    'product_id' => $pid && DB::value('SELECT 1 FROM products WHERE id = ?', [$pid]) ? $pid : null,
                    'name' => mb_substr($name, 0, 200),
                    'quantity' => $qty,
                    'unit' => mb_substr(trim((string) ($it['unit'] ?? '')), 0, 10) ?: null,
                    'unit_price' => parse_decimal($it['unit_price'] ?? '0'),
                    'vat_rate' => parse_decimal($it['vat_rate'] ?? '0'),
                    'discount_rate' => parse_decimal($it['discount_rate'] ?? '0'),
                ];
            }
            if (!$items) {
                $errors['items'] = 'En az bir ürün satırı ekleyin.';
            }
            $calc = Ledger::computeLines($items, $includesVat);
        } else {
            $amount = parse_decimal(input('amount', '0'));
            if ($amount <= 0) {
                $errors['amount'] = 'Tutar girin.';
            }
            if (trim((string) input('description', '')) === '') {
                $errors['description'] = $isReturn ? 'Ne iade edildiğini kısaca yazın.' : 'Ne verildiğini kısaca yazın.';
            }
            $calc = ['items' => [], 'subtotal' => $amount, 'discount_total' => 0, 'vat_total' => 0, 'total' => round($amount, 2)];
        }

        if ($errors) {
            if (is_ajax()) {
                json_response(['error' => reset($errors)], 422);
            }
            $this->failWith($errors);
        }

        $data = [
            'customer_id' => $customerId,
            'type' => $type,
            'trans_date' => $date,
            'due_date' => $isReturn ? null : $due,
            'description' => mb_substr(trim((string) input('description', '')), 0, 500) ?: null,
            'entry_mode' => $mode,
            'prices_include_vat' => $includesVat ? 1 : 0,
            'subtotal' => $calc['subtotal'],
            'discount_total' => $calc['discount_total'],
            'vat_total' => $calc['vat_total'],
            'debit' => $isReturn ? 0 : $calc['total'],
            'credit' => $isReturn ? $calc['total'] : 0,
        ];
        $amountCol = $isReturn ? 'credit' : 'debit';

        $id = DB::transaction(function () use ($data, $calc, $old, $type, $isReturn) {
            if ($old) {
                DB::update('customer_transactions', $data, 'id = :id', ['id' => $old['id']]);
                DB::query('DELETE FROM customer_transaction_items WHERE transaction_id = ?', [$old['id']]);
                $id = (int) $old['id'];
            } else {
                $data['doc_no'] = Ledger::nextDocNo($type);
                $data['user_id'] = Auth::id();
                $id = DB::insert('customer_transactions', $data);
            }
            foreach ($calc['items'] as $it) {
                DB::insert('customer_transaction_items', array_merge($it, ['transaction_id' => $id]));
            }
            if ($isReturn) {
                \App\Services\Stock::sync('credit_return', $id, $calc['items'], 1, $data['doc_no'] ?? $old['doc_no']);
            } elseif (($old['reference_type'] ?? null) !== 'pos') {
                // Hızlı satıştan gelen veresiyenin stoğu satışta düşülür
                \App\Services\Stock::sync('credit', $id, $calc['items'], -1, $data['doc_no'] ?? $old['doc_no']);
            }
            return $id;
        });

        $summary = $mode === 'items'
            ? implode(', ', array_map(fn ($i) => qty_format($i['quantity']) . ' ' . ($i['unit'] ?? '') . ' ' . $i['name'], array_slice($calc['items'], 0, 5))) . (count($calc['items']) > 5 ? '…' : '')
            : (string) $data['description'];
        $label = $isReturn ? 'İade' : 'Veresiye';
        if ($old) {
            Logger::log('credit.update', sprintf('%s düzeltildi: %s — %s → %s', $label, $customer['name'], money($old[$amountCol]), money($data[$amountCol])), 'transaction', $id,
                ['önce' => (float) $old[$amountCol], 'sonra' => $data[$amountCol]]);
        } else {
            Logger::log($isReturn ? 'credit.return' : 'credit.add', sprintf('%s: %s — %s (%s)', $label, $customer['name'], money($data[$amountCol]), $summary), 'transaction', $id);
        }

        flash('success', $isReturn
            ? 'İade kaydedildi: ' . money($data['credit']) . ' müşterinin hesabından düşüldü. Kalan bakiye: ' . money(Ledger::balance($customerId))
            : 'Veresiye kaydedildi: ' . money($data['debit']));
        redirect('/musteriler/' . $customerId);
    }

    // ---- Tahsilat ----

    public function createPayment(string $id): void
    {
        $c = DB::one('SELECT * FROM customers WHERE id = ?', [(int) $id]) ?? abort(404, 'Müşteri bulunamadı');
        $this->view('transactions/payment_form', [
            'title' => 'Tahsilat Al',
            'c' => $c,
            'balance' => Ledger::balance((int) $c['id']),
            't' => ['id' => 0, 'trans_date' => date('Y-m-d'), 'credit' => '', 'payment_method' => 'cash', 'description' => ''],
            'cheque' => null,
        ]);
    }

    public function editPayment(string $id): void
    {
        $t = $this->find((int) $id, ['payment']);
        $this->guardPos($t);
        $c = DB::one('SELECT * FROM customers WHERE id = ?', [$t['customer_id']]);
        $cheque = Cheques::forTransaction('customer', (int) $t['id']);
        $this->view('transactions/payment_form', [
            'title' => 'Tahsilatı Düzenle', 'c' => $c, 'balance' => Ledger::balance((int) $c['id']), 't' => $t,
            'cheque' => $cheque, 'chequeLocked' => $cheque && Cheques::isLocked($cheque),
        ]);
    }

    public function storePayment(string $id): void
    {
        $c = DB::one('SELECT * FROM customers WHERE id = ?', [(int) $id]) ?? abort(404);
        $data = $this->paymentData();
        $data += ['customer_id' => $c['id'], 'type' => 'payment', 'user_id' => Auth::id()];
        try {
            $id = DB::transaction(function () use ($data) {
                $data['doc_no'] = Ledger::nextDocNo('payment');
                $id = DB::insert('customer_transactions', $data);
                if (in_array($data['payment_method'], ['cheque', 'note'], true)) {
                    Cheques::syncCustomerPayment($id, Cheques::docFromInput($data['payment_method']));
                }
                return $id;
            });
        } catch (RuntimeException $e) {
            $this->failWith(['cheque' => $e->getMessage()]);
        }
        Logger::log('credit.collect', sprintf('Tahsilat: %s — %s (%s)', $c['name'], money($data['credit']), Ledger::METHODS[$data['payment_method']]), 'transaction', $id);
        flash('success', 'Tahsilat kaydedildi: ' . money($data['credit']) . '. Kalan bakiye: ' . money(Ledger::balance((int) $c['id'])));
        redirect('/musteriler/' . $c['id']);
    }

    public function updatePayment(string $id): void
    {
        $old = $this->find((int) $id, ['payment']);
        $this->guardPos($old);
        $data = $this->paymentData();
        try {
            DB::transaction(function () use ($data, $old) {
                DB::update('customer_transactions', $data, 'id = :id', ['id' => $old['id']]);
                if (in_array($data['payment_method'], ['cheque', 'note'], true)) {
                    Cheques::syncCustomerPayment((int) $old['id'], Cheques::docFromInput($data['payment_method']));
                } else {
                    Cheques::detachTransaction('customer', (int) $old['id']);
                }
            });
        } catch (RuntimeException $e) {
            $this->failWith(['cheque' => $e->getMessage()]);
        }
        $c = DB::one('SELECT name FROM customers WHERE id = ?', [$old['customer_id']]);
        Logger::log('credit.update', sprintf('Tahsilat düzeltildi: %s — %s → %s', $c['name'], money($old['credit']), money($data['credit'])), 'transaction', (int) $old['id'],
            ['önce' => (float) $old['credit'], 'sonra' => $data['credit']]);
        flash('success', 'Tahsilat güncellendi.');
        redirect('/musteriler/' . $old['customer_id']);
    }

    private function paymentData(): array
    {
        $amount = parse_decimal(input('amount', '0'));
        $method = (string) input('payment_method', 'cash');
        $errors = [];
        if ($amount <= 0) {
            $errors['amount'] = 'Tahsil edilen tutarı girin.';
        }
        if (!array_key_exists($method, Ledger::METHODS)) {
            $errors['payment_method'] = 'Ödeme şeklini seçin.';
        }
        if (in_array($method, ['cheque', 'note'], true) && !$this->date('doc_due_date')) {
            $errors['doc_due_date'] = ($method === 'cheque' ? 'Çekin' : 'Senedin') . ' vade tarihini girin.';
        }
        if ($errors) {
            $this->failWith($errors);
        }
        return [
            'trans_date' => $this->date('trans_date') ?? date('Y-m-d'),
            'debit' => 0,
            'credit' => round($amount, 2),
            'payment_method' => $method,
            'description' => mb_substr(trim((string) input('description', '')), 0, 500) ?: null,
        ];
    }

    // ---- Ortak ----

    public function show(string $id): void
    {
        $t = $this->find((int) $id);
        $c = DB::one('SELECT * FROM customers WHERE id = ?', [$t['customer_id']]);
        $this->view('transactions/show', [
            'title' => Ledger::TYPES[$t['type']] . ' ' . $t['doc_no'],
            't' => $t,
            'c' => $c,
            'items' => DB::all('SELECT * FROM customer_transaction_items WHERE transaction_id = ? ORDER BY sort_order, id', [$t['id']]),
            'user' => DB::value('SELECT name FROM users WHERE id = ?', [$t['user_id']]),
            'cheque' => $this->linkedCheque($t),
            'posSale' => Sales::forTransaction($t),
        ]);
    }

    /** Harekete bağlı çek/senet (tahsilat ya da karşılıksız/iade kaydı) */
    private function linkedCheque(array $t): ?array
    {
        if ($t['reference_type'] && str_starts_with($t['reference_type'], 'cheque') && $t['reference_id']) {
            return Cheques::find((int) $t['reference_id']);
        }
        return null;
    }

    public function delete(string $id): void
    {
        $t = $this->find((int) $id);
        if ($t['reference_type'] && str_starts_with($t['reference_type'], 'cheque_')) {
            flash('danger', 'Bu kayıt çek/senet işleminden oluştu. Çek/senet kartından geri alın.');
            redirect('/cekler/' . (int) $t['reference_id']);
        }
        $this->guardPos($t);
        if ($t['reference_type'] === 'sale_return') {
            flash('danger', 'Bu iade satış fişinden alındı. Satış sayfasındaki "İadeler" bölümünden silin.');
            redirect('/satislar/' . (int) DB::value('SELECT sale_id FROM sale_returns WHERE id = ?', [$t['reference_id']]));
        }
        if ($t['type'] === 'return' && !can('sales.return')) {
            abort(403);
        }
        $c = DB::one('SELECT name FROM customers WHERE id = ?', [$t['customer_id']]);
        $items = DB::all('SELECT name, quantity, unit_price, line_total FROM customer_transaction_items WHERE transaction_id = ?', [$t['id']]);
        try {
            DB::transaction(function () use ($t) {
                Cheques::detachTransaction('customer', (int) $t['id']);
                if ($t['type'] === 'sale' && $t['reference_type'] !== 'pos') {
                    \App\Services\Stock::sync('credit', (int) $t['id'], [], -1, $t['doc_no'] . ' silindi');
                }
                if ($t['type'] === 'return') {
                    \App\Services\Stock::sync('credit_return', (int) $t['id'], [], 1, $t['doc_no'] . ' silindi');
                }
                DB::query('DELETE FROM customer_transactions WHERE id = ?', [$t['id']]);
            });
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            back();
        }
        Logger::log('credit.delete', sprintf('%s silindi: %s — %s (%s)', Ledger::TYPES[$t['type']], $c['name'], money((float) $t['debit'] + (float) $t['credit']), $t['doc_no']),
            'transaction', (int) $t['id'], ['kayıt' => $t, 'satırlar' => $items]);
        flash('success', 'Kayıt silindi.');
        redirect('/musteriler/' . $t['customer_id']);
    }

    private function find(int $id, array $types = []): array
    {
        $t = DB::one('SELECT * FROM customer_transactions WHERE id = ?', [$id]) ?? abort(404, 'Kayıt bulunamadı');
        if ($types && !in_array($t['type'], $types, true)) {
            abort(404, 'Kayıt bulunamadı');
        }
        return $t;
    }

    private function date(string $key): ?string
    {
        $v = (string) input($key, '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
    }
}
