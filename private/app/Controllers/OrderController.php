<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Services\Documents;
use App\Services\Notifier;
use App\Services\Orders;
use RuntimeException;

/**
 * Eksik listesi ve toptancı siparişleri.
 */
final class OrderController extends Controller
{
    // ---- Eksik listesi ----

    public function shortages(): void
    {
        $rows = Orders::openShortages();
        $groups = [];
        foreach ($rows as $r) {
            $groups[(int) $r['supplier_id']][] = $r;
        }
        $this->view('orders/shortages', [
            'title' => 'Eksik Listesi',
            'groups' => $groups,
            'count' => count($rows),
            'suppliers' => can('orders.manage') ? DB::all('SELECT id, name FROM suppliers WHERE is_active = 1 ORDER BY name') : [],
            'lowStock' => can('orders.manage') ? (int) DB::value("SELECT COUNT(*) FROM products p WHERE p.is_active = 1 AND p.track_stock = 1 AND p.min_stock IS NOT NULL
                AND p.stock_qty <= p.min_stock AND NOT EXISTS (SELECT 1 FROM shortages s WHERE s.product_id = p.id AND s.status = 'open')") : 0,
            'openOrders' => can('orders.manage') ? (int) DB::value("SELECT COUNT(*) FROM purchase_orders WHERE status IN ('draft','sent')") : 0,
        ]);
    }

    public function addShortage(): void
    {
        $qty = input('quantity', '') !== '' ? parse_decimal(input('quantity')) : null;
        $urgent = !empty($_POST['urgent']);
        try {
            $r = Orders::addShortage(
                (int) input('product_id', 0) ?: null,
                (string) input('name', ''),
                $qty && $qty > 0 ? $qty : null,
                trim((string) input('note', '')) ?: null,
                $urgent,
                'manual',
                can('orders.manage') ? ((int) input('supplier_id', 0) ?: null) : null
            );
        } catch (RuntimeException $e) {
            if (is_ajax()) {
                json_response(['error' => $e->getMessage()], 422);
            }
            flash('danger', $e->getMessage());
            redirect('/eksikler');
        }
        $s = DB::one('SELECT name FROM shortages WHERE id = ?', [$r['id']]);
        Logger::log('shortage.add', 'Eksik listesine eklendi: ' . $s['name'] . ($urgent ? ' (acil)' : ''), 'shortage', $r['id']);
        if ($urgent) {
            Notifier::notify('order', 'Acil eksik: ' . $s['name'], (string) (user()['name'] ?? '') . ' eksik listesine ekledi.', '/eksikler', 'orders.manage');
        }
        $msg = $r['merged'] ? $s['name'] . ' zaten listedeydi; miktar güncellendi.' : $s['name'] . ' eksik listesine eklendi.';
        if (is_ajax()) {
            json_response(['ok' => true, 'message' => $msg, 'merged' => $r['merged']]);
        }
        flash('success', $msg);
        $back = (string) input('geri', '');
        redirect(preg_match('#^/(?![/\\\\])#', $back) ? $back : '/eksikler');
    }

    public function updateShortage(string $id): void
    {
        $s = $this->shortage((int) $id);
        $data = [];
        if (isset($_POST['quantity'])) {
            $q = parse_decimal($_POST['quantity']);
            $data['quantity'] = $q > 0 ? $q : null;
        }
        if (isset($_POST['note'])) {
            $data['note'] = mb_substr(trim((string) $_POST['note']), 0, 300) ?: null;
        }
        if (isset($_POST['urgent'])) {
            $data['is_urgent'] = $_POST['urgent'] === '1' ? 1 : 0;
        }
        if (isset($_POST['supplier_id']) && can('orders.manage')) {
            $sid = (int) $_POST['supplier_id'];
            $data['supplier_id'] = $sid && DB::value('SELECT 1 FROM suppliers WHERE id = ?', [$sid]) ? $sid : null;
        }
        if ($data) {
            DB::update('shortages', $data, 'id = :id', ['id' => $s['id']]);
        }
        if (is_ajax()) {
            json_response(['ok' => true]);
        }
        redirect('/eksikler');
    }

    /** Eksik giderildi (siparişsiz: depodan bulundu, peşin alındı vb.) */
    public function doneShortage(string $id): void
    {
        $s = $this->shortage((int) $id);
        DB::update('shortages', ['status' => 'done', 'done_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $s['id']]);
        Logger::log('shortage.done', 'Eksik giderildi: ' . $s['name'], 'shortage', (int) $s['id']);
        is_ajax() ? json_response(['ok' => true]) : redirect('/eksikler');
    }

    public function deleteShortage(string $id): void
    {
        $s = $this->shortage((int) $id);
        DB::query('DELETE FROM shortages WHERE id = ?', [$s['id']]);
        Logger::log('shortage.delete', 'Eksik listeden silindi: ' . $s['name'], 'shortage', (int) $s['id']);
        is_ajax() ? json_response(['ok' => true]) : redirect('/eksikler');
    }

    public function addLowStock(): void
    {
        $n = Orders::addLowStock();
        flash($n ? 'success' : 'info', $n ? "Stoğu azalan $n ürün listeye eklendi." : 'Stoğu en az seviyenin altına inen ürün yok.');
        redirect('/eksikler');
    }

    private function shortage(int $id): array
    {
        $s = DB::one("SELECT * FROM shortages WHERE id = ? AND status = 'open'", [$id]) ?? abort(404, 'Eksik kaydı bulunamadı');
        // Yönetim yetkisi olmayan yalnız kendi eklediğini değiştirebilir
        if (!can('orders.manage') && (int) $s['created_by'] !== Auth::id()) {
            abort(403);
        }
        return $s;
    }

    // ---- Siparişler ----

    public function index(): void
    {
        $status = (string) input('durum', 'acik');
        $where = match ($status) {
            'teslim' => "o.status = 'received'",
            'iptal' => "o.status = 'cancelled'",
            'tumu' => '1=1',
            default => "o.status IN ('draft','sent')",
        };
        $rows = DB::all("SELECT o.*, s.name AS supplier_name, (SELECT COUNT(*) FROM purchase_order_items i WHERE i.order_id = o.id) AS item_count
            FROM purchase_orders o JOIN suppliers s ON s.id = o.supplier_id WHERE $where ORDER BY o.id DESC LIMIT 300");
        $this->view('orders/index', ['title' => 'Siparişler', 'rows' => $rows, 'status' => $status]);
    }

    public function store(): void
    {
        try {
            $id = Orders::createFromShortages((int) input('supplier_id', 0), (array) ($_POST['ids'] ?? []));
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/eksikler');
        }
        $o = Orders::find($id);
        Logger::log('order.create', sprintf('Sipariş %s hazırlandı: %s', $o['order_no'], $o['supplier_name']), 'purchase_order', $id);
        flash('success', 'Sipariş ' . $o['order_no'] . ' hazırlandı. Kontrol edip toptancıya gönderin.');
        redirect('/siparisler/' . $id);
    }

    public function show(string $id): void
    {
        $o = $this->find((int) $id);
        $items = Orders::items((int) $o['id']);
        $this->view('orders/show', [
            'title' => 'Sipariş ' . $o['order_no'],
            'o' => $o,
            'items' => $items,
            'waPhone' => phone_wa($o['supplier_phone']),
            'message' => Orders::messageText($o, $items),
            'units' => \App\Services\ProductRepo::units(),
        ]);
    }

    public function update(string $id): void
    {
        $o = $this->find((int) $id);
        if (!in_array($o['status'], ['draft', 'sent'], true)) {
            flash('danger', 'Teslim alınmış veya iptal edilmiş sipariş değiştirilemez.');
            redirect('/siparisler/' . $o['id']);
        }
        $exp = (string) input('expected_date', '');
        DB::update('purchase_orders', [
            'notes' => mb_substr(trim(str_replace("\r\n", "\n", (string) input('notes', ''))), 0, 1000) ?: null,
            'expected_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $exp) ? $exp : null,
        ], 'id = :id', ['id' => $o['id']]);
        Orders::saveItems((int) $o['id'], (array) ($_POST['items'] ?? []));
        Logger::log('order.update', 'Sipariş düzenlendi: ' . $o['order_no'], 'purchase_order', (int) $o['id']);
        flash('success', 'Sipariş kaydedildi.');
        redirect('/siparisler/' . $o['id']);
    }

    public function markSent(string $id): void
    {
        $o = $this->find((int) $id);
        if ($o['status'] === 'draft') {
            DB::update('purchase_orders', ['status' => 'sent', 'sent_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $o['id']]);
            Logger::log('order.sent', 'Sipariş gönderildi: ' . $o['order_no'] . ' — ' . $o['supplier_name'], 'purchase_order', (int) $o['id']);
        }
        is_ajax() ? json_response(['ok' => true]) : redirect('/siparisler/' . $o['id']);
    }

    public function pdf(string $id): void
    {
        $o = $this->find((int) $id);
        $pdf = Documents::pdf('pdf/order', ['o' => $o, 'items' => Orders::items((int) $o['id'])], 'Sipariş ' . $o['order_no']);
        Documents::sendPdf($pdf, 'siparis-' . $o['order_no'] . '-' . Documents::slug($o['supplier_name']) . '.pdf', input('indir') === '1');
    }

    public function cancel(string $id): void
    {
        $o = $this->find((int) $id);
        try {
            Orders::cancel($o);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/siparisler/' . $o['id']);
        }
        Logger::log('order.cancel', 'Sipariş iptal edildi: ' . $o['order_no'], 'purchase_order', (int) $o['id']);
        flash('success', 'Sipariş iptal edildi; kalemleri eksik listesine geri döndü.');
        redirect('/siparisler/' . $o['id']);
    }

    private function find(int $id): array
    {
        return Orders::find($id) ?? abort(404, 'Sipariş bulunamadı');
    }
}
