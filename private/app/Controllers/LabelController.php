<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Services\Labels;
use App\Services\ProductRepo;

/**
 * Raf fiyat etiketi ve ürün barkod etiketi yazdırma.
 */
final class LabelController extends Controller
{
    public function index(): void
    {
        $ids = array_filter(array_map('intval', explode(',', (string) input('urun', ''))));
        $initial = [];
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $rows = DB::all(ProductRepo::SELECT . " WHERE p.id IN ($in) ORDER BY p.name", array_values($ids));
            $initial = array_map([ProductController::class, 'apiProduct'], $rows);
        }
        $this->view('labels/index', [
            'title' => 'Etiket Yazdır',
            'initial' => $initial,
            'papers' => Labels::PAPERS,
            'templates' => Labels::TEMPLATES,
        ]);
    }

    /** Fiyatı belirli tarihten sonra değişen ürünler (raf etiketlerini yenilemek için) */
    public function changed(): void
    {
        $date = (string) input('tarih', '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            json_response(['error' => 'Tarih seçin.'], 422);
        }
        $rows = DB::all(ProductRepo::SELECT . ' WHERE p.is_active = 1 AND p.price_updated_at >= ? ORDER BY p.name LIMIT 500', [$date]);
        json_response(['items' => array_map([ProductController::class, 'apiProduct'], $rows)]);
    }

    public function print(): void
    {
        $paperKey = (string) input('paper', 'a4-24');
        $paper = Labels::PAPERS[$paperKey] ?? Labels::PAPERS['a4-24'];
        $template = array_key_exists((string) input('template'), Labels::TEMPLATES) ? (string) input('template') : 'shelf';
        $qty = [];
        foreach ((array) ($_POST['items'] ?? []) as $it) {
            $id = (int) ($it['id'] ?? 0);
            $n = max(0, min(500, (int) ($it['qty'] ?? 1)));
            if ($id && $n) {
                $qty[$id] = ($qty[$id] ?? 0) + $n;
            }
        }
        $products = [];
        if ($qty) {
            $in = implode(',', array_fill(0, count($qty), '?'));
            foreach (DB::all(ProductRepo::SELECT . " WHERE p.id IN ($in)", array_keys($qty)) as $p) {
                $products[(int) $p['id']] = $p;
            }
        }
        // Etiketler seçim sırasıyla, adet kadar tekrarlanır
        $labels = [];
        foreach ($qty as $id => $n) {
            if (isset($products[$id])) {
                for ($i = 0; $i < $n; $i++) {
                    $labels[] = $products[$id];
                }
            }
        }
        $labels = array_slice($labels, 0, 2000);
        $roll = Labels::isRoll($paperKey);
        $perPage = $paper['cols'] * $paper['rows'];
        $skip = $roll ? 0 : max(0, min($perPage - 1, (int) input('skip', 0)));

        echo \App\Core\View::partial('labels/print', [
            'paper' => $paper,
            'roll' => $roll,
            'template' => $template,
            'labels' => $labels,
            'skip' => $skip,
            'opts' => [
                'barcode' => !empty($_POST['show_barcode']),
                'code' => !empty($_POST['show_code']),
                'date' => !empty($_POST['show_date']),
                'price' => !empty($_POST['show_price']),
                'offsetX' => max(-10, min(10, parse_decimal((string) input('offset_x', '0')))),
                'offsetY' => max(-10, min(10, parse_decimal((string) input('offset_y', '0')))),
            ],
        ]);
    }
}
