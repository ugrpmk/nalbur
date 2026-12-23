<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Logger;
use App\Services\PriceWatch;
use RuntimeException;

/**
 * İnternet fiyat karşılaştırma: takip linkleri ve karşılaştırma listesi.
 */
final class PriceWatchController extends Controller
{
    public function index(): void
    {
        $filter = (string) input('durum', '');
        $all = PriceWatch::overview();
        $this->view('prices/index', [
            'title' => 'İnternet Fiyatları',
            'rows' => $filter === '' ? $all : PriceWatch::overview($filter),
            'filter' => $filter,
            'counts' => [
                'pahali' => count(array_filter($all, fn ($r) => $r['diff_pct'] !== null && $r['diff_pct'] > 0.5)),
                'ucuz' => count(array_filter($all, fn ($r) => $r['diff_pct'] !== null && $r['diff_pct'] < -0.5)),
                'hata' => count(array_filter($all, fn ($r) => (int) $r['error_count'] > 0)),
                'tumu' => count($all),
            ],
        ]);
    }

    /** En uzun süredir bakılmamış linkleri hemen kontrol eder */
    public function checkBatch(): void
    {
        set_time_limit(300);
        $rows = DB::all("SELECT l.* FROM price_watch_links l JOIN products p ON p.id = l.product_id
            WHERE l.is_active = 1 AND p.is_active = 1 AND (l.price_source IS NULL OR l.price_source = 'auto' OR l.last_error IS NOT NULL)
            ORDER BY l.last_checked_at IS NOT NULL, l.last_checked_at LIMIT 10");
        $ok = 0;
        foreach ($rows as $l) {
            $ok += PriceWatch::check($l)['ok'] ? 1 : 0;
        }
        flash($ok === count($rows) ? 'success' : 'warning', count($rows) . ' link kontrol edildi, ' . $ok . ' tanesinde fiyat okundu.');
        redirect('/fiyat-karsilastirma');
    }

    public function store(string $id): void
    {
        $p = DB::one('SELECT id, name FROM products WHERE id = ?', [(int) $id]) ?? abort(404, 'Ürün bulunamadı');
        $manual = trim((string) input('price', '')) !== '' ? parse_decimal(input('price')) : null;
        try {
            $linkId = PriceWatch::addLink((int) $p['id'], (string) input('url', ''), $manual);
        } catch (RuntimeException $e) {
            flash('danger', $e->getMessage());
            redirect('/urunler/' . $p['id'] . '#internet');
        }
        Logger::log('price_watch.add', 'Fiyat takip linki eklendi: ' . $p['name'], 'product', (int) $p['id']);
        if ($manual === null) {
            $r = PriceWatch::check($this->link($linkId));
            flash($r['ok'] ? 'success' : 'warning', $r['ok'] ? 'Link eklendi, fiyat okundu: ' . money($r['price']) : 'Link eklendi ama fiyat okunamadı: ' . $r['error']);
        } else {
            flash('success', 'Link ve fiyat kaydedildi.');
        }
        redirect('/urunler/' . $p['id'] . '#internet');
    }

    public function check(string $id): void
    {
        $l = $this->link((int) $id);
        $r = PriceWatch::check($l);
        flash($r['ok'] ? 'success' : 'warning', $r['ok'] ? $l['site'] . ': ' . money($r['price']) : $l['site'] . ': ' . $r['error']);
        $this->back($l);
    }

    public function manual(string $id): void
    {
        $l = $this->link((int) $id);
        $price = parse_decimal(input('price', ''));
        if ($price <= 0) {
            flash('danger', 'Geçerli bir fiyat girin.');
        } else {
            PriceWatch::setManualPrice($l, $price);
            flash('success', $l['site'] . ' fiyatı kaydedildi: ' . money($price));
        }
        $this->back($l);
    }

    public function delete(string $id): void
    {
        $l = $this->link((int) $id);
        DB::query('DELETE FROM price_watch_links WHERE id = ?', [$l['id']]);
        Logger::log('price_watch.delete', 'Fiyat takip linki silindi: ' . $l['site'], 'product', (int) $l['product_id']);
        flash('success', 'Takip linki silindi.');
        $this->back($l);
    }

    private function link(int $id): array
    {
        return DB::one('SELECT * FROM price_watch_links WHERE id = ?', [$id]) ?? abort(404, 'Link bulunamadı');
    }

    private function back(array $l): never
    {
        redirect(input('geri') === 'liste' ? '/fiyat-karsilastirma' : '/urunler/' . $l['product_id'] . '#internet');
    }
}
