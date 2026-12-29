<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Services\Cheques;
use App\Services\Ledger;
use App\Services\ProductRepo;
use App\Services\SupplierLedger;
use RuntimeException;

/**
 * Toptancıdan alış ve toptancıya ödeme.
 */
final class SupplierTransactionController extends Controller
{
    // ---- Alış ----

    public function createPurchase(): void
    {
        $supplier = null;
        if ($sid = (int) input('toptanci', 0)) {
            $supplier = DB::one('SELECT id, name, phone, payment_days FROM suppliers WHERE id = ?', [$sid]);
            if ($supplier) {
                $supplier['balance'] = SupplierLedger::balance($sid);
            }
        }
        $isReturn = input('tur') === 'iade';
        $items = [];
        $order = null;
        // Siparişten teslim alma: toptancı ve kalemler siparişten gelir
        if (!$isReturn && ($oid = (int) input('siparis', 0)) && DB::tableExists('purchase_orders')) {
            $order = \App\Services\Orders::find($oid);
            if ($order && in_array($order['status'], ['draft', 'sent'], true)) {
                $supplier = DB::one('SELECT id, name, phone, payment_days FROM suppliers WHERE id = ?', [$order['supplier_id']]);
                $supplier['balance'] = SupplierLedger::balance((int) $supplier['id']);
                foreach (\App\Services\Orders::items($oid) as $it) {
                    $p = $it['product_id'] ? ProductRepo::find((int) $it['product_id']) : null;
                    $cost = $p && can('products.cost') ? round(\App\Services\Pricing::forProduct($p)['net_cost_tl'], 4) : 0;
                    $items[] = [
                        'product_id' => $it['product_id'], 'name' => $it['name'], 'quantity' => $it['quantity'], 'unit' => $it['unit'],
                        'unit_price' => $cost, 'vat_rate' => $p['vat_rate'] ?? 20, 'discount_rate' => 0,
                    ];
                }
            } else {
                $order = null;
            }
        }
        $this->purchaseForm($isReturn ? 'Toptancıya İade' : ($order ? 'Sipariş Teslim Al · ' . $order['order_no'] : 'Alış Ekle'), [
            'id' => 0, 'type' => $isReturn ? 'return' : 'purchase', 'supplier_id' => $supplier['id'] ?? null, 'trans_date' => date('Y-m-d'), 'due_date' => '', 'invoice_no' => '',
            'description' => $order ? 'Sipariş ' . $order['order_no'] : '', 'entry_mode' => 'items', 'prices_include_vat' => 0,
            'order_id' => $order['id'] ?? null,
        ], $items, $supplier);
    }

    public function editPurchase(string $id): void
    {
        $t = $this->find((int) $id, ['purchase', 'return']);
        $supplier = DB::one('SELECT id, name, phone, payment_days FROM suppliers WHERE id = ?', [$t['supplier_id']]);
        $supplier['balance'] = SupplierLedger::balance((int) $supplier['id']);
        $items = DB::all('SELECT * FROM supplier_transaction_items WHERE transaction_id = ? ORDER BY sort_order, id', [$t['id']]);
        $this->purchaseForm($t['type'] === 'return' ? 'İadeyi Düzenle' : 'Alışı Düzenle', $t, $items, $supplier);
    }

    private function purchaseForm(string $title, array $t, array $items, ?array $supplier): void
    {
        $this->view('supplier_transactions/purchase_form', [
            'title' => $title,
            't' => $t,
            'items' => $items,
            'supplier' => $supplier,
            'vatRates' => ProductRepo::vatRates(),
            'units' => ProductRepo::units(),
        ]);
    }

    public function storePurchase(): void
    {
        $this->savePurchase(null);
    }

    public function updatePurchase(string $id): void
    {
        $this->savePurchase($this->find((int) $id, ['purchase', 'return']));
    }

    private function savePurchase(?array $old): void
    {
        $supplierId = (int) input('customer_id', 0);
        $supplier = DB::one('SELECT * FROM suppliers WHERE id = ?', [$supplierId]);
        $mode = input('entry_mode') === 'amount' ? 'amount' : 'items';
        $type = $old['type'] ?? (input('type') === 'return' ? 'return' : 'purchase');
        $includesVat = !empty($_POST['prices_include_vat']);
        $date = $this->date('trans_date') ?? date('Y-m-d');
        $errors = [];
        if (!$supplier) {
            $errors['customer_id'] = 'Toptancı seçin.';
        }

        $items = [];
        if ($mode === 'items') {
            foreach ((array) ($_POST['items'] ?? []) as $it) {
                $name = trim((string) ($it['name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $qty = parse_decimal($it['quantity'] ?? '1');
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
            $calc = ['items' => [], 'subtotal' => $amount, 'discount_total' => 0, 'vat_total' => 0, 'total' => round($amount, 2)];
        }
        if ($errors) {
            $this->failWith($errors);
        }

        $due = $this->date('due_date');
        if (!$due && $type === 'purchase' && $supplier['payment_days'] !== null && !$old) {
            $due = date('Y-m-d', strtotime($date . ' +' . (int) $supplier['payment_days'] . ' days'));
        }
        $isReturn = $type === 'return';
        $data = [
            'supplier_id' => $supplierId,
            'type' => $type,
            'invoice_no' => mb_substr(trim((string) input('invoice_no', '')), 0, 50) ?: null,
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

        $id = DB::transaction(function () use ($data, $calc, $old, $supplierId, $date, $isReturn) {
            if ($old) {
                DB::update('supplier_transactions', $data, 'id = :id', ['id' => $old['id']]);
                DB::query('DELETE FROM supplier_transaction_items WHERE transaction_id = ?', [$old['id']]);
                $id = (int) $old['id'];
            } else {
                $data['doc_no'] = SupplierLedger::nextDocNo($data['type']);
                $data['user_id'] = Auth::id();
                $id = DB::insert('supplier_transactions', $data);
            }
            foreach ($calc['items'] as $it) {
                DB::insert('supplier_transaction_items', array_merge($it, ['transaction_id' => $id]));
                if ($it['product_id'] && !$isReturn) {
                    DB::query('UPDATE products SET last_supplier_id = ?, last_purchase_at = ? WHERE id = ? AND (last_purchase_at IS NULL OR last_purchase_at <= ?)',
                        [$supplierId, $date, $it['product_id'], $date]);
                }
            }
            \App\Services\Stock::sync($isReturn ? 'return' : 'purchase', $id, $calc['items'], $isReturn ? -1 : 1, $data['doc_no'] ?? $old['doc_no']);
            return $id;
        });

        $total = $calc['total'];
        $label = $isReturn ? 'İade' : 'Alış';
        if ($old) {
            Logger::log('supplier.purchase.update', sprintf('%s düzeltildi: %s — %s → %s', $label, $supplier['name'], money((float) $old['debit'] + (float) $old['credit']), money($total)), 'supplier_transaction', $id);
        } else {
            Logger::log('supplier.purchase', sprintf('%s: %s — %s%s', $label, $supplier['name'], money($total), $data['invoice_no'] ? ' (fatura ' . $data['invoice_no'] . ')' : ''), 'supplier_transaction', $id);
        }

        $msg = $label . ' kaydedildi: ' . money($total);
        if (!$old && !$isReturn && ($oid = (int) input('order_id', 0)) && DB::tableExists('purchase_orders')) {
            $order = \App\Services\Orders::find($oid);
            if ($order && (int) $order['supplier_id'] === $supplierId && in_array($order['status'], ['draft', 'sent'], true)) {
                \App\Services\Orders::markReceived($oid, $id);
                Logger::log('order.received', 'Sipariş teslim alındı: ' . $order['order_no'] . ' — ' . $supplier['name'], 'purchase_order', $oid);
                $msg .= '. Sipariş ' . $order['order_no'] . ' teslim alındı olarak işaretlendi';
            }
        }
        if (!$isReturn && !empty($_POST['update_costs']) && can('products.cost') && $calc['items']) {
            $r = SupplierLedger::updateCosts($calc['items'], $includesVat, Auth::id());
            if ($r['updated']) {
                $msg .= '. ' . $r['updated'] . ' ürünün maliyeti güncellendi';
                Logger::log('product.cost_from_purchase', $r['updated'] . ' ürün maliyeti alıştan güncellendi (' . $supplier['name'] . ')', 'supplier_transaction', $id);
            }
            if ($r['skipped']) {
                $msg .= '. Dövizli olduğu için güncellenmeyen: ' . implode(', ', array_slice($r['skipped'], 0, 3));
            }
        }
        flash('success', $msg . '.');
        redirect('/toptancilar/' . $supplierId);
    }

    // ---- Ödeme ----

    public function createPayment(string $id): void
    {
        $s = DB::one('SELECT * FROM suppliers WHERE id = ?', [(int) $id]) ?? abort(404, 'Toptancı bulunamadı');
        $this->paymentForm('Ödeme Yap', $s, [
            'id' => 0, 'trans_date' => date('Y-m-d'), 'credit' => '', 'payment_method' => 'transfer', 'description' => '',
            'bank_account_id' => null, 'card_name' => '', 'doc_number' => '', 'doc_bank' => '', 'doc_due_date' => '',
        ]);
    }

    public function editPayment(string $id): void
    {
        $t = $this->find((int) $id, ['payment']);
        if ($t['reference_type'] === 'cheque_endorse') {
            flash('info', 'Bu ödeme ciro edilen bir çek/senetten oluştu. Değişiklik için çek/senet kartını kullanın.');
            redirect('/cekler/' . (int) $t['reference_id']);
        }
        $s = DB::one('SELECT * FROM suppliers WHERE id = ?', [$t['supplier_id']]);
        $this->paymentForm('Ödemeyi Düzenle', $s, $t);
    }

    private function paymentForm(string $title, array $s, array $t): void
    {
        $cheque = !empty($t['id']) ? Cheques::forTransaction('supplier', (int) $t['id']) : null;
        $this->view('supplier_transactions/payment_form', [
            'title' => $title,
            's' => $s,
            't' => $t,
            'cheque' => $cheque,
            'chequeLocked' => $cheque && Cheques::isLocked($cheque),
            'portfolio' => (int) DB::value("SELECT COUNT(*) FROM cheques WHERE direction = 'received' AND status = 'portfolio'"),
            'balance' => SupplierLedger::balance((int) $s['id']),
            'aging' => SupplierLedger::aging($s),
            'banks' => DB::all('SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY is_default DESC, sort_order, bank_name'),
            'cards' => DB::all("SELECT DISTINCT card_name FROM supplier_transactions WHERE card_name IS NOT NULL AND card_name <> '' ORDER BY card_name"),
        ]);
    }

    public function storePayment(string $id): void
    {
        $s = DB::one('SELECT * FROM suppliers WHERE id = ?', [(int) $id]) ?? abort(404);
        $data = $this->paymentData();
        $data += ['supplier_id' => $s['id'], 'type' => 'payment', 'user_id' => Auth::id()];
        try {
            $tid = DB::transaction(function () use ($data) {
                $data['doc_no'] = SupplierLedger::nextDocNo('payment');
                $tid = DB::insert('supplier_transactions', $data);
                if (in_array($data['payment_method'], ['cheque', 'note'], true)) {
                    Cheques::syncSupplierPayment($tid, Cheques::docFromInput($data['payment_method']));
                }
                return $tid;
            });
        } catch (RuntimeException $e) {
            $this->failWith(['cheque' => $e->getMessage()]);
        }
        Logger::log('supplier.payment', sprintf('Toptancıya ödeme: %s — %s (%s)', $s['name'], money($data['credit']), $this->methodText($data)), 'supplier_transaction', $tid);
        flash('success', 'Ödeme kaydedildi: ' . money($data['credit']) . '. Kalan borç: ' . money(SupplierLedger::balance((int) $s['id'])));
        redirect('/toptancilar/' . $s['id']);
    }

    public function updatePayment(string $id): void
    {
        $old = $this->find((int) $id, ['payment']);
        if ($old['reference_type'] === 'cheque_endorse') {
            redirect('/cekler/' . (int) $old['reference_id']);
        }
        $data = $this->paymentData();
        try {
            DB::transaction(function () use ($data, $old) {
                DB::update('supplier_transactions', $data, 'id = :id', ['id' => $old['id']]);
                if (in_array($data['payment_method'], ['cheque', 'note'], true)) {
                    Cheques::syncSupplierPayment((int) $old['id'], Cheques::docFromInput($data['payment_method']));
                } else {
                    Cheques::detachTransaction('supplier', (int) $old['id']);
                }
            });
        } catch (RuntimeException $e) {
            $this->failWith(['cheque' => $e->getMessage()]);
        }
        $s = DB::one('SELECT name FROM suppliers WHERE id = ?', [$old['supplier_id']]);
        Logger::log('supplier.payment.update', sprintf('Toptancı ödemesi düzeltildi: %s — %s → %s', $s['name'], money($old['credit']), money($data['credit'])), 'supplier_transaction', (int) $old['id'],
            ['önce' => (float) $old['credit'], 'sonra' => $data['credit']]);
        flash('success', 'Ödeme güncellendi.');
        redirect('/toptancilar/' . $old['supplier_id']);
    }

    private function paymentData(): array
    {
        $amount = parse_decimal(input('amount', '0'));
        $method = (string) input('payment_method', 'cash');
        $errors = [];
        if ($amount <= 0) {
            $errors['amount'] = 'Ödenen tutarı girin.';
        }
        if (!array_key_exists($method, SupplierLedger::METHODS)) {
            $errors['payment_method'] = 'Ödeme şeklini seçin.';
        }
        $bankId = (int) input('bank_account_id', 0) ?: null;
        if ($bankId && !DB::value('SELECT 1 FROM bank_accounts WHERE id = ?', [$bankId])) {
            $bankId = null;
        }
        $docDue = $this->date('doc_due_date');
        if (in_array($method, ['cheque', 'note'], true) && !$docDue) {
            $errors['doc_due_date'] = ($method === 'cheque' ? 'Çekin' : 'Senedin') . ' vade tarihini girin.';
        }
        if ($errors) {
            $this->failWith($errors);
        }
        $isDoc = in_array($method, ['cheque', 'note'], true);
        return [
            'trans_date' => $this->date('trans_date') ?? date('Y-m-d'),
            'debit' => 0,
            'credit' => round($amount, 2),
            'payment_method' => $method,
            'bank_account_id' => in_array($method, ['transfer', 'cheque'], true) ? $bankId : null,
            'card_name' => $method === 'card' ? (mb_substr(trim((string) input('card_name', '')), 0, 100) ?: null) : null,
            'doc_number' => $isDoc ? (mb_substr(trim((string) input('doc_number', '')), 0, 50) ?: null) : null,
            'doc_bank' => $method === 'cheque' ? (mb_substr(trim((string) input('doc_bank', '')), 0, 100) ?: null) : null,
            'doc_due_date' => $isDoc ? $docDue : null,
            'description' => mb_substr(trim((string) input('description', '')), 0, 500) ?: null,
        ];
    }

    private function methodText(array $d): string
    {
        $t = SupplierLedger::METHODS[$d['payment_method']];
        if ($d['card_name']) {
            $t .= ' ' . $d['card_name'];
        }
        if ($d['doc_due_date']) {
            $t .= ', vade ' . date_tr($d['doc_due_date']);
        }
        return $t;
    }

    // ---- Ortak ----

    public function show(string $id): void
    {
        $t = $this->find((int) $id);
        $this->view('supplier_transactions/show', [
            'title' => SupplierLedger::TYPES[$t['type']] . ' ' . $t['doc_no'],
            't' => $t,
            's' => DB::one('SELECT * FROM suppliers WHERE id = ?', [$t['supplier_id']]),
            'items' => DB::all('SELECT * FROM supplier_transaction_items WHERE transaction_id = ? ORDER BY sort_order, id', [$t['id']]),
            'user' => DB::value('SELECT name FROM users WHERE id = ?', [$t['user_id']]),
            'bank' => $t['bank_account_id'] ? DB::one('SELECT * FROM bank_accounts WHERE id = ?', [$t['bank_account_id']]) : null,
            'cheque' => $t['reference_type'] && str_starts_with($t['reference_type'], 'cheque') && $t['reference_id'] ? Cheques::find((int) $t['reference_id']) : null,
        ]);
    }

    public function delete(string $id): void
    {
        $t = $this->find((int) $id);
        if ($t['reference_type'] && str_starts_with($t['reference_type'], 'cheque_')) {
            flash('danger', 'Bu kayıt çek/senet işleminden oluştu. Çek/senet kartından geri alın.');
            redirect('/cekler/' . (int) $t['reference_id']);
        }
        $s = DB::one('SELECT name FROM suppliers WHERE id = ?', [$t['supplier_id']]);
        $items = DB::all('SELECT name, quantity, unit_price, line_total FROM supplier_transaction_items WHERE transaction_id = ?', [$t['id']]);
        try {
            DB::transaction(function () use ($t) {
                Cheques::detachTransaction('supplier', (int) $t['id']);
                if (in_array($t['type'], ['purchase', 'return'], true)) {
                    \App\Services\Stock::sync($t['type'], (int) $t['id'], [], $t['type'] === 'return' ? -1 : 1, $t['doc_no'] . ' silindi');
                }
                DB::query('DELETE FROM supplier_transactions WHERE id = ?', [$t['id']]);
            });
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            back();
        }
        Logger::log('supplier.delete_transaction', sprintf('%s silindi: %s — %s (%s)', SupplierLedger::TYPES[$t['type']], $s['name'], money((float) $t['debit'] + (float) $t['credit']), $t['doc_no']),
            'supplier_transaction', (int) $t['id'], ['kayıt' => $t, 'satırlar' => $items]);
        flash('success', 'Kayıt silindi.');
        redirect('/toptancilar/' . $t['supplier_id']);
    }

    private function find(int $id, array $types = []): array
    {
        $t = DB::one('SELECT * FROM supplier_transactions WHERE id = ?', [$id]) ?? abort(404, 'Kayıt bulunamadı');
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
