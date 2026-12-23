<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Core\Settings;
use App\Core\View;
use App\Services\Documents;
use App\Services\Ledger;
use App\Services\ProductRepo;
use App\Services\Quotes;
use RuntimeException;

/**
 * Fiyat teklifleri: hazırlama, PDF, WhatsApp, online bağlantı, veresiyeye aktarma.
 */
final class QuoteController extends Controller
{
    public function index(): void
    {
        $status = (string) input('durum', '');
        $q = trim((string) input('q', ''));
        $where = ['1=1'];
        $p = [];
        if ($q !== '') {
            $where[] = '(q.quote_no LIKE ? OR q.customer_name LIKE ? OR q.subject LIKE ? OR q.customer_phone LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%", "%$q%");
        }
        if (in_array($status, ['draft', 'sent', 'accepted', 'rejected'], true)) {
            $where[] = 'q.status = ?';
            $p[] = $status;
            if (in_array($status, ['draft', 'sent'], true)) {
                $where[] = '(q.valid_until IS NULL OR q.valid_until >= CURDATE())';
            }
        } elseif ($status === 'expired') {
            $where[] = "q.status IN ('draft','sent') AND q.valid_until < CURDATE()";
        }
        $rows = DB::all('SELECT q.*, (SELECT COUNT(*) FROM quote_items i WHERE i.quote_id = q.id) AS item_count FROM quotes q WHERE ' . implode(' AND ', $where) . ' ORDER BY q.id DESC LIMIT 300', $p);
        $stats = DB::one("SELECT
            SUM(status IN ('draft','sent') AND (valid_until IS NULL OR valid_until >= CURDATE())) open_n,
            SUM(IF(status IN ('draft','sent') AND (valid_until IS NULL OR valid_until >= CURDATE()), total, 0)) open_total,
            SUM(status = 'accepted' AND quote_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) acc_n,
            SUM(IF(status = 'accepted' AND quote_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01'), total, 0)) acc_total,
            SUM(quote_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) month_n
            FROM quotes");
        $this->view('quotes/index', ['title' => 'Fiyat Teklifleri', 'rows' => $rows, 'status' => $status, 'q' => $q, 'stats' => $stats]);
    }

    public function create(): void
    {
        $days = (int) Settings::get('quote.valid_days');
        $q = [
            'id' => 0, 'customer_id' => null, 'customer_name' => '', 'customer_phone' => '', 'customer_email' => '', 'customer_address' => '',
            'subject' => '', 'quote_date' => date('Y-m-d'), 'valid_until' => $days > 0 ? date('Y-m-d', strtotime("+$days days")) : '',
            'prices_include_vat' => 1, 'display_vat' => 'incl', 'show_vat' => 0, 'notes' => (string) Settings::get('quote.terms'),
            'show_banks' => Settings::get('quote.show_banks') === '1' ? 1 : 0, 'bank_ids' => null,
        ];
        $customer = null;
        if ($cid = (int) input('musteri', 0)) {
            $customer = $this->customer($cid);
            if ($customer) {
                $q = array_merge($q, $this->snapshot($customer));
            }
        }
        $this->form('Yeni Teklif', $q, [], $customer);
    }

    public function edit(string $id): void
    {
        $q = $this->find((int) $id);
        $this->form('Teklifi Düzenle', $q, Quotes::items((int) $q['id']), $q['customer_id'] ? $this->customer((int) $q['customer_id']) : null);
    }

    /** Var olan teklifin kopyasıyla yeni teklif */
    public function copy(string $id): void
    {
        $src = $this->find((int) $id);
        $days = (int) Settings::get('quote.valid_days');
        $q = array_merge($src, ['id' => 0, 'quote_date' => date('Y-m-d'), 'valid_until' => $days > 0 ? date('Y-m-d', strtotime("+$days days")) : '']);
        $this->form('Yeni Teklif (kopya)', $q, Quotes::items((int) $src['id']), $src['customer_id'] ? $this->customer((int) $src['customer_id']) : null);
    }

    private function form(string $title, array $q, array $items, ?array $customer): void
    {
        $this->view('quotes/form', [
            'title' => $title,
            'q' => $q,
            'items' => $items,
            'customer' => $customer,
            'vatRates' => ProductRepo::vatRates(),
            'units' => ProductRepo::units(),
            'banks' => DB::all('SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY is_default DESC, sort_order, bank_name'),
        ]);
    }

    public function store(): void
    {
        $id = $this->save(null);
        redirect('/teklifler/' . $id);
    }

    public function update(string $id): void
    {
        $this->save($this->find((int) $id));
        redirect('/teklifler/' . (int) $id);
    }

    private function save(?array $old): int
    {
        $includesVat = !empty($_POST['prices_include_vat']);
        $errors = [];
        $customerId = (int) input('customer_id', 0) ?: null;
        $customer = $customerId ? $this->customer($customerId) : null;
        $name = mb_substr(trim((string) input('customer_name', '')), 0, 150);
        if ($name === '' && $customer) {
            $name = $customer['name'];
        }
        if ($name === '') {
            $errors['customer_name'] = 'Teklif verilen kişi veya firmayı yazın ya da müşteri seçin.';
        }
        $items = [];
        foreach ((array) ($_POST['items'] ?? []) as $it) {
            $n = trim((string) ($it['name'] ?? ''));
            if ($n === '') {
                continue;
            }
            $qty = parse_decimal($it['quantity'] ?? '1');
            if ($qty <= 0) {
                $errors['items'] = '"' . $n . '" için miktar sıfırdan büyük olmalı.';
            }
            $pid = (int) ($it['product_id'] ?? 0);
            $items[] = [
                'product_id' => $pid && DB::value('SELECT 1 FROM products WHERE id = ?', [$pid]) ? $pid : null,
                'name' => mb_substr($n, 0, 200),
                'quantity' => $qty,
                'unit' => mb_substr(trim((string) ($it['unit'] ?? '')), 0, 10) ?: null,
                'unit_price' => parse_decimal($it['unit_price'] ?? '0'),
                'vat_rate' => parse_decimal($it['vat_rate'] ?? '0'),
                'discount_rate' => parse_decimal($it['discount_rate'] ?? '0'),
            ];
        }
        if (!$items) {
            $errors['items'] = 'En az bir kalem ekleyin.';
        }
        $date = $this->date('quote_date') ?? date('Y-m-d');
        $valid = $this->date('valid_until');
        if ($valid && $valid < $date) {
            $errors['valid_until'] = 'Geçerlilik tarihi teklif tarihinden önce olamaz.';
        }
        if ($errors) {
            $this->failWith($errors);
        }
        $calc = Ledger::computeLines($items, $includesVat);
        $bankIds = array_values(array_filter(array_map('intval', (array) ($_POST['bank_ids'] ?? []))));
        $s = fn (string $k, int $len) => mb_substr(trim((string) input($k, '')), 0, $len) ?: null;
        $data = [
            'customer_id' => $customer['id'] ?? null,
            'customer_name' => $name,
            'customer_phone' => $s('customer_phone', 30),
            'customer_email' => $s('customer_email', 150),
            'customer_address' => $s('customer_address', 300),
            'subject' => $s('subject', 200),
            'quote_date' => $date,
            'valid_until' => $valid,
            'prices_include_vat' => $includesVat ? 1 : 0,
            'show_vat' => !empty($_POST['show_vat']) ? 1 : 0,
            'display_vat' => !empty($_POST['show_vat']) && input('display_vat') === 'excl' ? 'excl' : 'incl',
            'subtotal' => $calc['subtotal'],
            'discount_total' => $calc['discount_total'],
            'vat_total' => $calc['vat_total'],
            'total' => $calc['total'],
            'notes' => mb_substr(trim(str_replace("\r\n", "\n", (string) input('notes', ''))), 0, 3000) ?: null,
            'show_banks' => !empty($_POST['show_banks']) ? 1 : 0,
            'bank_ids' => $bankIds ? implode(',', $bankIds) : null,
        ];
        $id = DB::transaction(function () use ($data, $calc, $old) {
            if ($old) {
                DB::update('quotes', $data, 'id = :id', ['id' => $old['id']]);
                DB::query('DELETE FROM quote_items WHERE quote_id = ?', [$old['id']]);
                $id = (int) $old['id'];
            } else {
                $data += ['quote_no' => Quotes::nextNo(), 'public_token' => bin2hex(random_bytes(16)), 'status' => 'draft', 'user_id' => Auth::id()];
                $id = DB::insert('quotes', $data);
            }
            foreach ($calc['items'] as $it) {
                DB::insert('quote_items', $it + ['quote_id' => $id]);
            }
            return $id;
        });
        $no = $old['quote_no'] ?? DB::value('SELECT quote_no FROM quotes WHERE id = ?', [$id]);
        Logger::log($old ? 'quote.update' : 'quote.create', sprintf('Teklif %s %s: %s — %s', $no, $old ? 'düzenlendi' : 'hazırlandı', $name, money($calc['total'])), 'quote', $id);
        flash('success', 'Teklif ' . $no . ' kaydedildi: ' . money($calc['total']));
        return $id;
    }

    public function show(string $id): void
    {
        $q = $this->find((int) $id);
        $this->view('quotes/show', [
            'title' => 'Teklif ' . $q['quote_no'],
            'q' => $q,
            'items' => Quotes::items((int) $q['id']),
            'status' => Quotes::status($q),
            'publicUrl' => Quotes::publicUrl($q),
            'waPhone' => phone_wa($q['customer_phone']),
            'banks' => Quotes::banks($q),
            'customer' => $q['customer_id'] ? $this->customer((int) $q['customer_id']) : null,
        ]);
    }

    public function pdf(string $id): void
    {
        $q = $this->find((int) $id);
        Documents::sendPdf($this->render($q), 'teklif-' . $q['quote_no'] . '-' . Documents::slug($q['customer_name']) . '.pdf', input('indir') === '1');
    }

    /** Yazdırma için sade HTML (telefonda ve bilgisayarda tarayıcıdan yazdırılır) */
    public function printView(string $id): void
    {
        $q = $this->find((int) $id);
        echo View::partial('quotes/print', $this->docData($q) + ['company' => Documents::company(), 'autoPrint' => true]);
    }

    private function render(array $q): string
    {
        return Documents::pdf('pdf/quote', $this->docData($q), 'Fiyat Teklifi ' . $q['quote_no']);
    }

    private function docData(array $q): array
    {
        $items = Quotes::items((int) $q['id']);
        $url = Quotes::publicUrl($q);
        return [
            'q' => $q,
            'items' => $items,
            'vat' => Quotes::vatBreakdown($items),
            'banks' => Quotes::banks($q),
            'qr' => Documents::qrDataUri($url, 4),
            'publicUrl' => $url,
        ];
    }

    /** Teklif sayfasından çıktı seçenekleri: KDV ayrıca gösterilsin mi, banka hesapları yer alsın mı */
    public function setOutput(string $id): void
    {
        $q = $this->find((int) $id);
        $showVat = !empty($_POST['show_vat']);
        DB::update('quotes', [
            'show_vat' => $showVat ? 1 : 0,
            'display_vat' => $showVat ? $q['display_vat'] : 'incl',
            'show_banks' => !empty($_POST['show_banks']) ? 1 : 0,
        ], 'id = :id', ['id' => $q['id']]);
        if (is_ajax()) {
            json_response(['ok' => true]);
        }
        redirect('/teklifler/' . $q['id']);
    }

    public function setStatus(string $id): void
    {
        $q = $this->find((int) $id);
        $st = (string) input('status', '');
        if (!in_array($st, ['draft', 'sent', 'accepted', 'rejected'], true)) {
            abort(422, 'Geçersiz durum');
        }
        DB::update('quotes', ['status' => $st, 'status_at' => date('Y-m-d H:i:s')], 'id = :id', ['id' => $q['id']]);
        Logger::log('quote.status', sprintf('Teklif %s: %s', $q['quote_no'], Quotes::STATUSES[$st][0]), 'quote', (int) $q['id']);
        if (is_ajax()) {
            json_response(['ok' => true]);
        }
        flash('success', 'Teklif durumu: ' . Quotes::STATUSES[$st][0] . '.');
        redirect('/teklifler/' . $q['id']);
    }

    public function toSale(string $id): void
    {
        if (!can('quotes.manage')) {
            abort(403);
        }
        $q = $this->find((int) $id);
        $due = $this->date('due_date');
        try {
            $tid = Quotes::toSale($q, $due);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/teklifler/' . $q['id']);
        }
        Logger::log('quote.to_sale', sprintf('Teklif %s veresiyeye aktarıldı: %s — %s', $q['quote_no'], $q['customer_name'], money($q['total'])), 'transaction', $tid);
        flash('success', 'Teklif veresiye olarak müşterinin hesabına işlendi: ' . money($q['total']) . '.');
        redirect('/musteriler/' . $q['customer_id']);
    }

    public function delete(string $id): void
    {
        $q = $this->find((int) $id);
        DB::query('DELETE FROM quotes WHERE id = ?', [$q['id']]);
        Logger::log('quote.delete', sprintf('Teklif %s silindi: %s — %s', $q['quote_no'], $q['customer_name'], money($q['total'])), 'quote', (int) $q['id'], ['kayıt' => $q]);
        flash('success', 'Teklif silindi.');
        redirect('/teklifler');
    }

    public function newLink(string $id): void
    {
        $q = $this->find((int) $id);
        DB::update('quotes', ['public_token' => bin2hex(random_bytes(16))], 'id = :id', ['id' => $q['id']]);
        Logger::log('quote.new_link', 'Teklif bağlantısı yenilendi: ' . $q['quote_no'], 'quote', (int) $q['id']);
        flash('success', 'Yeni bağlantı oluşturuldu; eski bağlantı artık açılmaz.');
        redirect('/teklifler/' . $q['id']);
    }

    // ---- Müşterinin açtığı online teklif (giriş gerektirmez) ----

    public function publicShow(string $token): void
    {
        $q = $this->byToken($token);
        // Uygulamaya giriş yapmış kullanıcının açması sayılmaz
        if (!Auth::check()) {
            DB::query('UPDATE quotes SET view_count = view_count + 1, last_viewed_at = NOW() WHERE id = ?', [$q['id']]);
        }
        View::render('quotes/public', $this->docData($q) + ['title' => 'Fiyat Teklifi ' . $q['quote_no'], 'company' => Documents::company(), 'token' => $token, 'status' => Quotes::status($q)], null);
    }

    public function publicPdf(string $token): void
    {
        $q = $this->byToken($token);
        Documents::sendPdf($this->render($q), 'teklif-' . $q['quote_no'] . '.pdf');
    }

    private function byToken(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            abort(404);
        }
        $q = DB::one('SELECT * FROM quotes WHERE public_token = ?', [$token]);
        if (!$q) {
            http_response_code(404);
            exit('Bu bağlantı geçerli değil.');
        }
        header('X-Robots-Tag: noindex, nofollow');
        return $q;
    }

    private function find(int $id): array
    {
        return Quotes::find($id) ?? abort(404, 'Teklif bulunamadı');
    }

    private function customer(int $id): ?array
    {
        $c = DB::one('SELECT * FROM customers WHERE id = ?', [$id]);
        if ($c) {
            $c['balance'] = Ledger::balance($id);
        }
        return $c;
    }

    private function snapshot(array $c): array
    {
        return [
            'customer_id' => $c['id'], 'customer_name' => $c['name'], 'customer_phone' => $c['phone'] ?? '',
            'customer_email' => $c['email'] ?? '', 'customer_address' => $c['address'] ?? '',
        ];
    }

    private function date(string $key): ?string
    {
        $v = (string) input($key, '');
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && strtotime($v) ? $v : null;
    }
}
