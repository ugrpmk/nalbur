<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Backup;
use App\Core\DB;
use App\Core\Migrator;
use App\Core\Settings;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $data = ['title' => 'Ana Sayfa'];

        try {
            $data['rates'] = \App\Services\Rates::highlights();
            $data['ratesUpdated'] = \App\Services\Rates::lastUpdate();
            $data['yesterday'] = [];
            foreach (DB::all('SELECT h.code, h.sell FROM exchange_rate_history h
                    JOIN (SELECT code, MAX(day) d FROM exchange_rate_history WHERE day < CURDATE() GROUP BY code) x
                    ON x.code = h.code AND x.d = h.day') as $r) {
                $data['yesterday'][$r['code']] = (float) $r['sell'];
            }
            $data['productCount'] = (int) DB::value('SELECT COUNT(*) FROM products WHERE is_active = 1');
        } catch (\PDOException) {
            $data['rates'] = [];
        }

        if (Auth::can('sales.quick') && DB::tableExists('sales')) {
            $data['pos'] = \App\Services\Sales::daySummary(date('Y-m-d'), Auth::can('sales.history') ? null : Auth::id());
        }

        if (Auth::can('stock.view') && \App\Services\Stock::enabled()) {
            $low = \App\Services\Stock::lowCount();
            if ($low['out'] + $low['low'] > 0) {
                $data['stockLow'] = $low;
            }
        }

        if (Auth::can('customers.view') && DB::tableExists('customer_transactions')) {
            $aging = \App\Services\Ledger::agingAll();
            uasort($aging, fn ($a, $b) => $b['overdue'] <=> $a['overdue'] ?: $b['balance'] <=> $a['balance']);
            $data['credit'] = [
                'balance' => array_sum(array_column($aging, 'balance')),
                'overdue' => array_sum(array_column($aging, 'overdue')),
                'debtors' => count($aging),
                'late' => array_slice(array_filter($aging, fn ($a) => $a['overdue'] > 0), 0, 6, true),
                'recent' => DB::all("SELECT t.id, t.type, t.trans_date, t.debit, t.credit, t.payment_method, c.name, c.id AS customer_id
                    FROM customer_transactions t JOIN customers c ON c.id = t.customer_id ORDER BY t.id DESC LIMIT 6"),
            ];
            // Bugün ve bu ay: veresiye ve tahsilat toplamları (devir ve düzeltmeler hariç)
            $sum = fn (string $type, string $col, string $from) => (float) DB::value(
                "SELECT COALESCE(SUM($col), 0) FROM customer_transactions WHERE type = ? AND trans_date >= ? AND trans_date <= CURDATE()",
                [$type, $from]
            );
            $today = date('Y-m-d');
            $month = date('Y-m-01');
            $data['today'] = [
                'sale' => $sum('sale', 'debit', $today),
                'payment' => $sum('payment', 'credit', $today),
                'sale_month' => $sum('sale', 'debit', $month),
                'payment_month' => $sum('payment', 'credit', $month),
                'count' => (int) DB::value('SELECT COUNT(*) FROM customer_transactions WHERE trans_date = CURDATE() AND type IN (\'sale\', \'payment\')'),
            ];
        }

        if (Auth::can('suppliers.view') && DB::tableExists('supplier_transactions')) {
            $upcoming = \App\Services\SupplierLedger::upcoming(14);
            $data['supplierDue'] = [
                'list' => $upcoming,
                'total' => array_sum(array_column($upcoming, 'amount')),
                'overdue' => array_sum(array_map(fn ($u) => $u['days'] < 0 ? $u['amount'] : 0, $upcoming)),
            ];
        }

        if (Auth::can('cheques.view') && DB::tableExists('cheques')) {
            $list = \App\Services\Cheques::upcoming(14, 'received');
            $data['chequeDue'] = [
                'list' => $list,
                'total' => array_sum(array_column($list, 'amount')),
                'late' => count(array_filter($list, fn ($c) => $c['due_date'] < date('Y-m-d'))),
            ];
        }

        if (Auth::isAdmin()) {
            $backups = Backup::list();
            $data['system'] = [
                'last_backup' => $backups[0]['time'] ?? null,
                'pending_migrations' => count(Migrator::pending()),
                'last_cron' => Settings::get('cron.last_tick'),
                'mail' => Settings::get('mail.enabled') === '1',
                'telegram' => Settings::get('telegram.enabled') === '1',
                'company_ready' => Settings::get('company.phone') !== '' || Settings::get('company.address') !== '',
                'bank_count' => (int) DB::value('SELECT COUNT(*) FROM bank_accounts WHERE is_active = 1'),
            ];
        }
        $this->view('dashboard/index', $data);
    }
}
