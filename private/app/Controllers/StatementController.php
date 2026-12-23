<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Logger;
use App\Core\View;
use App\Services\Documents;
use App\Services\Ledger;

/**
 * Müşteri hesap ekstresi: uygulama içi, PDF ve müşterinin karekodla açtığı online sayfa.
 */
final class StatementController extends Controller
{
    public function show(string $id): void
    {
        $c = $this->customer((int) $id);
        [$from, $to] = $this->range();
        $this->view('statements/show', [
            'title' => 'Hesap Ekstresi',
            'c' => $c,
            'statement' => Ledger::statement((int) $c['id'], $from, $to),
            'aging' => Ledger::aging($c),
            'from' => $from,
            'to' => $to,
            'banks' => Documents::banks(),
            'allBanks' => DB::all('SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY sort_order, bank_name'),
            'publicUrl' => base_url('hesap/' . $c['public_token']),
            'waPhone' => phone_wa($c['phone']),
        ]);
    }

    public function pdf(string $id): void
    {
        $c = $this->customer((int) $id);
        [$from, $to] = $this->range();
        // IBAN varsayılan olarak gösterilmez; "iban=1" ile seçilen (ya da varsayılan) hesaplar eklenir
        $bankIds = input('iban') === '1' ? (isset($_GET['banka']) ? (array) $_GET['banka'] : null) : [];
        if (input('banka_yok')) {
            $bankIds = [];
        }
        $pdf = $this->render($c, $from, $to, $bankIds, input('detay', '1') === '1', input('kdv') === '1');
        Logger::log('statement.pdf', 'Ekstre PDF oluşturuldu: ' . $c['name'], 'customer', (int) $c['id']);
        Documents::sendPdf($pdf, 'ekstre-' . Documents::slug($c['name']) . '-' . date('Ymd') . '.pdf', input('indir') === '1');
    }

    // ---- Müşterinin gördüğü online sayfa (giriş gerektirmez) ----

    public function publicShow(string $token): void
    {
        $c = $this->byToken($token);
        // Online sayfada son 12 ay gösterilir; öncesi devir olarak yazılır
        $from = date('Y-m-d', strtotime('-12 months'));
        $statement = Ledger::statement((int) $c['id'], $from);
        View::render('statements/public', [
            'title' => 'Hesap Ekstresi',
            'c' => $c,
            'statement' => $statement,
            'from' => $from,
            'banks' => Documents::banks(),
            'company' => Documents::company(),
            'token' => $token,
        ], null);
    }

    public function publicPdf(string $token): void
    {
        $c = $this->byToken($token);
        $pdf = $this->render($c, date('Y-m-d', strtotime('-12 months')), null, null, true);
        Documents::sendPdf($pdf, 'ekstre-' . date('Ymd') . '.pdf');
    }

    private function render(array $c, ?string $from, ?string $to, ?array $bankIds, bool $detail, bool $showVat = false): string
    {
        $statement = Ledger::statement((int) $c['id'], $from, $to);
        $items = [];
        if ($detail && $statement['rows']) {
            $ids = array_column(array_filter($statement['rows'], fn ($r) => in_array($r['type'], ['sale', 'return'], true)), 'id');
            if ($ids) {
                $in = implode(',', array_fill(0, count($ids), '?'));
                foreach (DB::all("SELECT i.*, t.prices_include_vat FROM customer_transaction_items i JOIN customer_transactions t ON t.id = i.transaction_id WHERE i.transaction_id IN ($in) ORDER BY i.sort_order, i.id", $ids) as $it) {
                    $items[(int) $it['transaction_id']][] = $it;
                }
            }
        }
        $url = base_url('hesap/' . $c['public_token']);
        return Documents::pdf('pdf/statement', [
            'c' => $c,
            'statement' => $statement,
            'items' => $items,
            'showVat' => $showVat,
            'from' => $from,
            'to' => $to,
            'banks' => Documents::banks($bankIds),
            'aging' => Ledger::aging($c),
            'qr' => Documents::qrDataUri($url, 4),
            'publicUrl' => $url,
        ], 'Hesap Ekstresi - ' . $c['name']);
    }

    private function customer(int $id): array
    {
        return DB::one('SELECT * FROM customers WHERE id = ?', [$id]) ?? abort(404, 'Müşteri bulunamadı');
    }

    private function byToken(string $token): array
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            abort(404);
        }
        $c = DB::one('SELECT * FROM customers WHERE public_token = ? AND is_active = 1', [$token]);
        if (!$c) {
            http_response_code(404);
            exit('Bu bağlantı geçerli değil.');
        }
        header('X-Robots-Tag: noindex, nofollow');
        return $c;
    }

    private function range(): array
    {
        $ok = fn ($v) => is_string($v) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
        return [$ok(input('baslangic')), $ok(input('bitis'))];
    }
}
