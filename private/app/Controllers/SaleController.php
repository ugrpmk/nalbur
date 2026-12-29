<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Core\View;
use App\Services\Documents;
use App\Services\ProductRepo;
use App\Services\Returns;
use App\Services\Sales;
use RuntimeException;

/**
 * Hızlı satış ekranı, satış listesi, fiş ve gün sonu.
 */
final class SaleController extends Controller
{
    public function pos(): void
    {
        $favorites = DB::all(ProductRepo::SELECT . ' WHERE p.is_active = 1 AND p.is_favorite = 1 ORDER BY p.favorite_order, p.name LIMIT 30');
        $this->view('sales/pos', [
            'title' => 'Hızlı Satış',
            'favorites' => array_map([ProductController::class, 'apiProduct'], $favorites),
            'today' => Sales::daySummary(date('Y-m-d'), can('sales.history') ? null : Auth::id()),
        ]);
    }

    /** Sepeti kaydeder (fetch ile JSON döner) */
    public function store(): void
    {
        $raw = (array) ($_POST['items'] ?? []);
        $canDiscount = can('sales.discount');
        $items = [];
        $newPrices = [];
        foreach ($raw as $it) {
            $qty = parse_decimal($it['quantity'] ?? '1');
            if ($qty <= 0) {
                continue;
            }
            $pid = (int) ($it['product_id'] ?? 0);
            $p = $pid ? ProductRepo::find($pid) : null;
            $name = trim((string) ($it['name'] ?? ''));
            if ($p) {
                $price = $canDiscount ? parse_decimal($it['unit_price'] ?? $p['sale_price']) : (float) $p['sale_price'];
                // Sepet beklerken fiyat değiştiyse eski fiyatla satılmaz; elle verilen fiyata dokunulmaz
                $list = ($it['list_price'] ?? '') !== '' ? parse_decimal($it['list_price']) : null;
                $shown = parse_decimal($it['unit_price'] ?? $p['sale_price']);
                if (abs($shown - (float) $p['sale_price']) > 0.004 && (!$canDiscount || ($list !== null && abs($shown - $list) < 0.005))) {
                    $newPrices[(int) $p['id']] = ['name' => $p['name'], 'old' => $shown, 'price' => (float) $p['sale_price']];
                }
                $items[] = [
                    'product_id' => (int) $p['id'], 'name' => mb_substr($p['name'], 0, 200), 'quantity' => $qty, 'unit' => $p['unit_short'] ?: null,
                    'unit_price' => $price, 'vat_rate' => (float) $p['vat_rate'], 'discount_rate' => $canDiscount ? parse_decimal($it['discount_rate'] ?? '0') : 0,
                ];
            } elseif ($name !== '') {
                $items[] = [
                    'product_id' => null, 'name' => mb_substr($name, 0, 200), 'quantity' => $qty, 'unit' => mb_substr(trim((string) ($it['unit'] ?? '')), 0, 10) ?: null,
                    'unit_price' => parse_decimal($it['unit_price'] ?? '0'), 'vat_rate' => parse_decimal($it['vat_rate'] ?? '20'),
                    'discount_rate' => $canDiscount ? parse_decimal($it['discount_rate'] ?? '0') : 0,
                ];
            }
        }
        $key = (string) input('client_key', '');
        $key = preg_match('/^[A-Za-z0-9-]{12,40}$/', $key) ? $key : null;
        // Daha önce kaydedilmiş sepet yeniden gönderildiyse fiyat denetimi değil, kayıtlı satış döner
        if ($newPrices && !($key && DB::columnExists('sales', 'client_key') && DB::value('SELECT 1 FROM sales WHERE client_key = ?', [$key]))) {
            json_response(['error' => 'Fiyatı değişen ürün var.', 'prices' => $newPrices], 409);
        }
        $target = $canDiscount && input('target', '') !== '' ? parse_decimal(input('target')) : null;
        $customerId = (int) input('customer_id', 0) ?: null;
        $pay = [
            'cash' => parse_decimal(input('cash', '0')),
            'card' => parse_decimal(input('card', '0')),
            'transfer' => parse_decimal(input('transfer', '0')),
        ];
        try {
            $r = Sales::create($items, $pay, $customerId, $target, mb_substr(trim((string) input('notes', '')), 0, 500) ?: null, $key);
        } catch (RuntimeException $e) {
            json_response(['error' => $e->getMessage()], 422);
        }
        if (empty($r['duplicate'])) {
            Logger::log('sale.create', sprintf('Satış %s: %s (%s)', $r['sale_no'], money($r['total']), Sales::METHODS[$r['method']]), 'sale', $r['id']);
        }
        json_response($r + [
            'ok' => true,
            'receipt_url' => '/satislar/' . $r['id'] . '/fis',
            'url' => '/satislar/' . $r['id'],
            'auto_print' => setting('receipt.auto_print') === '1',
        ]);
    }

    public function index(): void
    {
        // Fiş numarasıyla bul (iade için müşterinin getirdiği fiş)
        if (($no = trim((string) input('fis', ''))) !== '' && (can('sales.history') || can('sales.return'))) {
            $digits = preg_replace('/\D/', '', $no);
            $id = DB::value('SELECT id FROM sales WHERE sale_no = ? OR sale_no = ?', [mb_strtoupper($no), $digits !== '' ? sprintf('S-%06d', (int) $digits) : '']);
            if ($id) {
                redirect('/satislar/' . $id);
            }
            flash('warning', '"' . $no . '" numaralı fiş bulunamadı.');
            redirect('/satislar');
        }
        $history = can('sales.history');
        $date = (string) input('tarih', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date) || !$history) {
            $date = date('Y-m-d');
        }
        $userId = $history ? null : Auth::id();
        $rows = DB::all('SELECT s.*, c.name AS customer_name, u.name AS user_name,
                (SELECT COUNT(*) FROM sale_items i WHERE i.sale_id = s.id) AS item_count,
                (SELECT COALESCE(SUM(rt.total), 0) FROM sale_returns rt WHERE rt.sale_id = s.id) AS returned_total
            FROM sales s LEFT JOIN customers c ON c.id = s.customer_id LEFT JOIN users u ON u.id = s.user_id
            WHERE s.sold_at >= ? AND s.sold_at < ? + INTERVAL 1 DAY' . ($userId ? ' AND s.user_id = ?' : '') . ' ORDER BY s.id DESC',
            $userId ? [$date, $date, $userId] : [$date, $date]);
        $this->view('sales/index', [
            'title' => 'Satışlar',
            'date' => $date,
            'rows' => $rows,
            'summary' => Sales::daySummary($date, $userId),
            'history' => $history,
        ]);
    }

    public function show(string $id): void
    {
        $s = $this->find((int) $id);
        $this->view('sales/show', [
            'title' => 'Satış ' . $s['sale_no'], 's' => $s, 'items' => Returns::saleLines((int) $s['id']),
            'returns' => Returns::forSale((int) $s['id']), 'newReturn' => (int) input('iade', 0),
        ]);
    }

    /** 80 / 58 mm fiş */
    public function receipt(string $id): void
    {
        $s = $this->find((int) $id);
        echo View::partial('sales/receipt', [
            's' => $s,
            'items' => Sales::items((int) $s['id']),
            'company' => Documents::company(),
            'autoPrint' => input('yazdir') === '1',
        ]);
    }

    /** Gün sonu (kasa) raporu, fiş yazıcısına */
    public function dayEnd(): void
    {
        $date = (string) input('tarih', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !strtotime($date)) {
            $date = date('Y-m-d');
        }
        $users = DB::all("SELECT u.name, COUNT(*) n, SUM(s.total) total FROM sales s JOIN users u ON u.id = s.user_id
            WHERE s.status = 'completed' AND s.sold_at >= ? AND s.sold_at < ? + INTERVAL 1 DAY GROUP BY u.id, u.name ORDER BY total DESC", [$date, $date]);
        echo View::partial('sales/day_end', [
            'date' => $date,
            'sum' => Sales::daySummary($date),
            'users' => $users,
            'company' => Documents::company(),
            'showProfit' => can('products.cost'),
        ]);
    }

    public function cancel(string $id): void
    {
        $s = $this->find((int) $id);
        $reason = mb_substr(trim((string) input('reason', '')), 0, 300);
        try {
            Sales::cancel($s, $reason);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/satislar/' . $s['id']);
        }
        Logger::log('sale.cancel', sprintf('Satış %s iptal edildi: %s%s', $s['sale_no'], money($s['total']), $reason ? ' — ' . $reason : ''), 'sale', (int) $s['id']);
        flash('success', 'Satış iptal edildi' . ($s['transaction_id'] ? '; müşterinin hesabındaki kayıt da silindi.' : '.') . ' Stok takibi olan ürünler geri eklendi.');
        redirect('/satislar/' . $s['id']);
    }

    // ---- Müşteri iadesi ----

    public function returnForm(string $id): void
    {
        $s = $this->find((int) $id);
        if ($s['status'] !== 'completed') {
            flash('danger', 'İptal edilmiş satıştan iade alınamaz.');
            redirect('/satislar/' . $s['id']);
        }
        $lines = Returns::saleLines((int) $s['id']);
        if (!array_filter($lines, fn ($l) => (float) $l['quantity'] - (float) $l['returned_qty'] > 0.0005)) {
            flash('info', 'Bu satıştaki ürünlerin tamamı iade alınmış.');
            redirect('/satislar/' . $s['id']);
        }
        $this->view('sales/return_form', ['title' => 'İade · ' . $s['sale_no'], 's' => $s, 'lines' => $lines]);
    }

    public function storeReturn(string $id): void
    {
        $s = $this->find((int) $id);
        $qtys = [];
        foreach ((array) ($_POST['qty'] ?? []) as $itemId => $q) {
            $qtys[(int) $itemId] = parse_decimal((string) $q);
        }
        $reason = mb_substr(trim((string) input('reason', '')), 0, 300);
        try {
            $r = Returns::create($s, $qtys, (string) input('refund_method', ''), $reason);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/satislar/' . $s['id'] . '/iade');
        }
        Logger::log('sale.return', sprintf('İade %s (satış %s): %s — %s', $r['return_no'], $s['sale_no'], money($r['total']), Returns::METHODS[$r['method']]), 'sale', (int) $s['id']);
        $msg = match ($r['method']) {
            'credit' => 'İade alındı: ' . money($r['total']) . ' müşterinin veresiye hesabından düşüldü.',
            'cash' => 'İade alındı. Müşteriye kasadan ' . money($r['total']) . ' nakit verin.',
            default => 'İade alındı: ' . money($r['total']) . ' (' . Returns::METHODS[$r['method']] . ').',
        };
        flash('success', $msg . ' Stok takibi olan ürünler stoğa eklendi.');
        redirect('/satislar/' . $s['id'] . '?iade=' . $r['id']);
    }

    /** İade fişi */
    public function returnReceipt(string $id): void
    {
        $r = Returns::find((int) $id) ?? abort(404, 'İade bulunamadı');
        $this->find((int) $r['sale_id']);
        echo View::partial('sales/return_receipt', [
            'r' => $r,
            'items' => Returns::items((int) $r['id']),
            'company' => Documents::company(),
            'autoPrint' => input('yazdir') === '1',
        ]);
    }

    public function deleteReturn(string $id): void
    {
        $r = Returns::find((int) $id) ?? abort(404, 'İade bulunamadı');
        Returns::delete($r);
        Logger::log('sale.return_delete', sprintf('İade %s silindi (satış %s): %s', $r['return_no'], $r['sale_no'], money($r['total'])), 'sale', (int) $r['sale_id'],
            ['iade' => $r, 'satırlar' => Returns::items((int) $r['id'])]);
        flash('success', 'İade kaydı silindi; ürünler tekrar stoktan düşüldü.');
        redirect('/satislar/' . $r['sale_id']);
    }

    private function find(int $id): array
    {
        $s = Sales::find($id) ?? abort(404, 'Satış bulunamadı');
        // Geçmiş yetkisi olmayan personel yalnız kendi bugünkü satışlarını görür (iade yetkisi olan fiş numarasıyla açabilir)
        if (!can('sales.history') && !can('sales.return') && ((int) $s['user_id'] !== Auth::id() || substr($s['sold_at'], 0, 10) !== date('Y-m-d'))) {
            abort(403);
        }
        return $s;
    }
}
