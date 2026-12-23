<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Logger;
use App\Services\Pricing;
use App\Services\ProductRepo;
use App\Services\Stock;
use RuntimeException;

/**
 * Stok durumu, sayım ve hareketler.
 */
final class StockController extends Controller
{
    private function requireEnabled(): void
    {
        if (!Stock::enabled()) {
            flash('warning', 'Stok takibi kapalı. Ayarlar › Fiyat ve Ürün bölümünden açabilirsiniz.');
            redirect(can('settings.manage') ? '/ayarlar/fiyat' : '/');
        }
    }

    public function index(): void
    {
        $this->requireEnabled();
        $where = ['p.is_active = 1', 'p.track_stock = 1'];
        $params = [];
        foreach (preg_split('/\s+/', (string) input('q', '')) as $word) {
            if ($word !== '') {
                $where[] = '(p.name LIKE ? OR p.barcode LIKE ? OR p.stock_code LIKE ? OR p.brand LIKE ?)';
                array_push($params, "%$word%", "$word%", "$word%", "%$word%");
            }
        }
        $filter = (string) input('durum', '');
        $where[] = match ($filter) {
            'azalan' => '(p.stock_qty <= 0 OR (p.min_stock IS NOT NULL AND p.stock_qty <= p.min_stock))',
            'biten' => 'p.stock_qty <= 0',
            'eksi' => 'p.stock_qty < 0',
            default => '1=1',
        };
        if ($cat = (int) input('kategori', 0)) {
            $where[] = 'p.category_id = ?';
            $params[] = $cat;
        }
        $select = str_replace('SELECT p.*', "SELECT p.*, (SELECT MAX(m.created_at) FROM stock_movements m WHERE m.product_id = p.id AND m.reference_type = 'count') AS last_count", ProductRepo::SELECT);
        $rows = DB::all($select . ' WHERE ' . implode(' AND ', $where) . ' ORDER BY (p.stock_qty <= 0) DESC, (p.min_stock IS NOT NULL AND p.stock_qty <= p.min_stock) DESC, p.name LIMIT 500', $params);

        $value = null;
        if (can('products.cost')) {
            $value = 0.0;
            foreach (DB::all(ProductRepo::SELECT . ' WHERE p.is_active = 1 AND p.track_stock = 1 AND p.stock_qty > 0') as $p) {
                $value += Pricing::forProduct($p)['net_cost_tl'] * (float) $p['stock_qty'];
            }
        }
        $this->view('stock/index', [
            'title' => 'Stok Durumu',
            'rows' => $rows,
            'filter' => $filter,
            'low' => Stock::lowCount(),
            'tracked' => (int) DB::value('SELECT COUNT(*) FROM products WHERE is_active = 1 AND track_stock = 1'),
            'value' => $value,
            'categories' => ProductRepo::categories(false),
        ]);
    }

    public function countPage(): void
    {
        $this->requireEnabled();
        $this->view('stock/count', [
            'title' => 'Stok Sayımı',
            'recent' => DB::all("SELECT m.*, p.name AS product_name, p.stock_qty, un.short_name AS unit_short FROM stock_movements m
                JOIN products p ON p.id = m.product_id LEFT JOIN units un ON un.id = p.unit_id
                WHERE m.reference_type = 'count' AND m.created_at >= CURDATE() ORDER BY m.id DESC LIMIT 100"),
        ]);
    }

    /** Sayım kaydı (JSON) */
    public function storeCount(): void
    {
        $this->requireEnabled();
        $pid = (int) input('product_id', 0);
        $raw = trim((string) input('quantity', ''));
        if (!$pid || $raw === '') {
            json_response(['error' => 'Ürün ve sayılan miktarı girin.'], 422);
        }
        $p = DB::one('SELECT id, name, stock_qty FROM products WHERE id = ?', [$pid]) ?? json_response(['error' => 'Ürün bulunamadı'], 404);
        $qty = parse_decimal($raw);
        if ($qty < 0) {
            json_response(['error' => 'Sayılan miktar eksi olamaz.'], 422);
        }
        $note = mb_substr(trim((string) input('note', '')), 0, 200) ?: null;
        $diff = Stock::count($pid, $qty, $note);
        Logger::log('stock.count', sprintf('Sayım: %s — %s → %s', $p['name'], qty_format($p['stock_qty']), qty_format($qty)), 'product', $pid);
        json_response(['ok' => true, 'name' => $p['name'], 'before' => (float) $p['stock_qty'], 'after' => $qty, 'diff' => $diff]);
    }

    /** Ürün kartından elle giriş / çıkış */
    public function manual(string $id): void
    {
        $this->requireEnabled();
        $p = DB::one('SELECT id, name FROM products WHERE id = ?', [(int) $id]) ?? abort(404, 'Ürün bulunamadı');
        $qty = parse_decimal(input('quantity', ''));
        $dir = input('yon') === 'cikis' ? -1 : 1;
        $note = mb_substr(trim((string) input('note', '')), 0, 200);
        try {
            if ($qty <= 0) {
                throw new RuntimeException('Miktarı girin.');
            }
            if ($note === '') {
                throw new RuntimeException('Açıklama yazın (ör. fire, depodan geldi, kırıldı).');
            }
            Stock::manual((int) $p['id'], $dir * $qty, $note);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/urunler/' . $p['id'] . '#stok');
        }
        Logger::log('stock.manual', sprintf('Stok %s: %s — %s (%s)', $dir > 0 ? 'girişi' : 'çıkışı', $p['name'], qty_format($qty), $note), 'product', (int) $p['id']);
        flash('success', 'Stok ' . ($dir > 0 ? 'girişi' : 'çıkışı') . ' kaydedildi.');
        redirect('/urunler/' . $p['id'] . '#stok');
    }

    public function movements(): void
    {
        $this->requireEnabled();
        $from = (string) input('bas', date('Y-m-d', strtotime('-30 days')));
        $to = (string) input('bit', date('Y-m-d'));
        $valid = fn ($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) ? $d : null;
        $filters = ['from' => $valid($from), 'to' => $valid($to), 'ref' => (string) input('tur', ''), 'product_id' => (int) input('urun', 0)];
        $this->view('stock/movements', [
            'title' => 'Stok Hareketleri',
            'rows' => Stock::movements($filters, 500),
            'filters' => $filters,
            'product' => $filters['product_id'] ? DB::one('SELECT id, name FROM products WHERE id = ?', [$filters['product_id']]) : null,
        ]);
    }
}
