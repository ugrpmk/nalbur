<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Services\Ledger;

final class ReportController extends Controller
{
    public function credit(): void
    {
        $aging = Ledger::agingAll();
        $buckets = ['current' => 0.0, '1-30' => 0.0, '31-60' => 0.0, '61-90' => 0.0, '90+' => 0.0];
        foreach ($aging as $a) {
            foreach ($a['open'] as $o) {
                $d = $o['days_overdue'];
                $key = $d <= 0 ? 'current' : ($d <= 30 ? '1-30' : ($d <= 60 ? '31-60' : ($d <= 90 ? '61-90' : '90+')));
                $buckets[$key] += $o['remaining'];
            }
        }
        uasort($aging, fn ($a, $b) => $b['overdue'] <=> $a['overdue'] ?: $b['balance'] <=> $a['balance']);

        $monthStart = date('Y-m-01');
        $period = DB::one(
            "SELECT COALESCE(SUM(CASE WHEN type = 'sale' THEN debit WHEN type = 'return' THEN -credit END), 0) AS sales,
                    COALESCE(SUM(CASE WHEN type = 'payment' THEN credit END), 0) AS payments
             FROM customer_transactions WHERE trans_date >= ?",
            [$monthStart]
        );
        $byMethod = DB::all(
            "SELECT payment_method, SUM(credit) AS total, COUNT(*) AS cnt FROM customer_transactions
             WHERE type = 'payment' AND trans_date >= ? GROUP BY payment_method ORDER BY total DESC",
            [$monthStart]
        );
        $monthly = DB::all(
            "SELECT DATE_FORMAT(trans_date, '%Y-%m') AS ym,
                    SUM(CASE WHEN type = 'sale' THEN debit WHEN type = 'return' THEN -credit ELSE 0 END) AS sales,
                    SUM(CASE WHEN type = 'payment' THEN credit ELSE 0 END) AS payments
             FROM customer_transactions WHERE trans_date >= ? GROUP BY ym ORDER BY ym",
            [date('Y-m-01', strtotime('-5 months'))]
        );

        $this->view('reports/credit', [
            'title' => 'Veresiye Raporu',
            'aging' => $aging,
            'buckets' => $buckets,
            'totalBalance' => array_sum(array_column($aging, 'balance')),
            'totalOverdue' => array_sum(array_column($aging, 'overdue')),
            'period' => $period,
            'byMethod' => $byMethod,
            'monthly' => $monthly,
        ]);
    }
}
