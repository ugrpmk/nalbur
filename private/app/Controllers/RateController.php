<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Logger;
use App\Services\Pricing;
use App\Services\Rates;

final class RateController extends Controller
{
    public function index(): void
    {
        $rates = DB::all("SELECT * FROM exchange_rates ORDER BY type, FIELD(code, 'USD','EUR','GBP','CHF','GA','C','Y','T') = 0, FIELD(code, 'USD','EUR','GBP','CHF','GA','C','Y','T'), name");
        $yesterday = [];
        foreach (DB::all('SELECT h.code, h.sell FROM exchange_rate_history h
                          JOIN (SELECT code, MAX(day) d FROM exchange_rate_history WHERE day < CURDATE() GROUP BY code) x
                          ON x.code = h.code AND x.d = h.day') as $r) {
            $yesterday[$r['code']] = (float) $r['sell'];
        }
        $this->view('rates/index', [
            'title' => 'Döviz ve Altın Kurları',
            'rates' => $rates,
            'yesterday' => $yesterday,
            'lastUpdate' => Rates::lastUpdate(),
        ]);
    }

    public function refresh(): void
    {
        try {
            $n = Rates::update();
            $changed = Pricing::recalculateAll();
            Logger::log('rates.refresh', "Kurlar elle güncellendi ($n kur, $changed ürün fiyatı)");
            flash('success', "Kurlar güncellendi. $changed ürünün satış fiyatı yeni kura göre değişti.");
        } catch (\Throwable $e) {
            flash('danger', 'Kurlar alınamadı: ' . $e->getMessage());
        }
        back();
    }
}
