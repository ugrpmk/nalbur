<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Settings;
use RuntimeException;

/**
 * İnternet fiyat karşılaştırması: arama düğmeleri ve takip linklerinden fiyat okuma.
 */
final class PriceWatch
{
    public const MAX_LINKS = 3;
    private const MAX_BYTES = 3_000_000;

    /** Ayardaki "Ad|https://...{q}" satırlarından arama bağlantıları ({q} ürün adı, {barkod} barkod) */
    public static function searchLinks(array $p): array
    {
        $out = [];
        $barcode = trim((string) ($p['barcode'] ?? ''));
        foreach (preg_split('/\R/', (string) Settings::get('price_watch.search_sites')) as $line) {
            $parts = array_map('trim', explode('|', $line, 2));
            if (count($parts) !== 2 || $parts[0] === '' || !preg_match('#^https://#i', $parts[1])) {
                continue;
            }
            $hasBarcode = str_contains($parts[1], '{barkod}');
            if ((!$hasBarcode && !str_contains($parts[1], '{q}')) || ($hasBarcode && $barcode === '')) {
                continue;
            }
            $url = str_replace(['{q}', '{barkod}'], [rawurlencode((string) $p['name']), rawurlencode($barcode)], $parts[1]);
            $out[] = ['label' => $parts[0], 'url' => $url];
        }
        return $out;
    }

    public static function links(int $productId): array
    {
        return DB::all('SELECT * FROM price_watch_links WHERE product_id = ? ORDER BY id', [$productId]);
    }

    public static function addLink(int $productId, string $url, ?float $manualPrice = null): int
    {
        $url = trim($url);
        $host = self::validateUrl($url);
        if ((int) DB::value('SELECT COUNT(*) FROM price_watch_links WHERE product_id = ?', [$productId]) >= self::MAX_LINKS) {
            throw new RuntimeException('Bir ürüne en çok ' . self::MAX_LINKS . ' takip linki eklenebilir.');
        }
        if (DB::value('SELECT 1 FROM price_watch_links WHERE product_id = ? AND url = ?', [$productId, $url])) {
            throw new RuntimeException('Bu link zaten ekli.');
        }
        $data = ['product_id' => $productId, 'url' => mb_substr($url, 0, 1000), 'site' => mb_substr(preg_replace('/^www\./', '', $host), 0, 100), 'created_by' => Auth::id()];
        if ($manualPrice && $manualPrice > 0) {
            $data += ['last_price' => $manualPrice, 'price_source' => 'manual', 'last_ok_at' => date('Y-m-d H:i:s'), 'last_checked_at' => date('Y-m-d H:i:s')];
        }
        $id = DB::insert('price_watch_links', $data);
        if ($manualPrice && $manualPrice > 0) {
            self::history($id, $manualPrice, $productId);
        }
        return $id;
    }

    public static function setManualPrice(array $link, float $price): void
    {
        DB::update('price_watch_links', [
            'last_price' => $price, 'price_source' => 'manual', 'last_ok_at' => date('Y-m-d H:i:s'), 'last_checked_at' => date('Y-m-d H:i:s'), 'last_error' => null, 'fail_count' => 0,
        ], 'id = :id', ['id' => $link['id']]);
        self::history((int) $link['id'], $price, (int) $link['product_id']);
    }

    private static function history(int $linkId, float $price, int $productId): void
    {
        DB::insert('price_watch_history', [
            'link_id' => $linkId, 'price' => $price,
            'our_price' => DB::value('SELECT sale_price FROM products WHERE id = ?', [$productId]),
        ]);
    }

    /** Yalnız dışarıdaki http(s) adreslerine izin verilir (iç ağ ve sunucunun kendisi yasak) */
    public static function validateUrl(string $url): string
    {
        return self::resolve($url)['host'];
    }

    /** @return array{host:string, port:int, ip:string} */
    private static function resolve(string $url): array
    {
        $u = parse_url($url);
        if (!$u || !in_array(strtolower($u['scheme'] ?? ''), ['http', 'https'], true) || empty($u['host'])) {
            throw new RuntimeException('Geçerli bir internet adresi girin (https:// ile başlayan).');
        }
        if (isset($u['user']) || isset($u['pass'])) {
            throw new RuntimeException('Adreste kullanıcı adı veya şifre olamaz.');
        }
        if (isset($u['port']) && !in_array((int) $u['port'], [80, 443], true)) {
            throw new RuntimeException('Bu adres desteklenmiyor.');
        }
        $host = strtolower($u['host']);
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (!$ips) {
            throw new RuntimeException('Site adresi bulunamadı: ' . $host);
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new RuntimeException('Bu adres desteklenmiyor.');
            }
        }
        $port = (int) ($u['port'] ?? (strtolower($u['scheme']) === 'https' ? 443 : 80));
        return ['host' => $host, 'port' => $port, 'ip' => $ips[0]];
    }

    /** Sayfayı indirip fiyatı okur; sonucu kaydeder */
    public static function check(array $link): array
    {
        $now = date('Y-m-d H:i:s');
        try {
            $html = self::fetch($link['url']);
            $price = self::extractPrice($html);
            if ($price === null) {
                throw new RuntimeException('Sayfada fiyat bulunamadı');
            }
        } catch (RuntimeException $e) {
            DB::update('price_watch_links', [
                'last_checked_at' => $now, 'last_error' => mb_substr($e->getMessage(), 0, 300), 'fail_count' => (int) $link['fail_count'] + 1,
            ], 'id = :id', ['id' => $link['id']]);
            return ['ok' => false, 'error' => $e->getMessage()];
        }
        $changed = $link['last_price'] === null || abs((float) $link['last_price'] - $price) >= 0.01;
        DB::update('price_watch_links', [
            'last_price' => $price, 'price_source' => 'auto', 'last_checked_at' => $now, 'last_ok_at' => $now, 'last_error' => null, 'fail_count' => 0,
        ], 'id = :id', ['id' => $link['id']]);
        if ($changed) {
            self::history((int) $link['id'], $price, (int) $link['product_id']);
            self::alertIfCheaper($link, $price);
        }
        return ['ok' => true, 'price' => $price, 'changed' => $changed];
    }

    private static function alertIfCheaper(array $link, float $price): void
    {
        $pct = (float) Settings::get('price_watch.alert_percent');
        if ($pct <= 0 || !DB::tableExists('notifications')) {
            return;
        }
        $p = DB::one('SELECT id, name, sale_price FROM products WHERE id = ?', [$link['product_id']]);
        $ours = (float) $p['sale_price'];
        // Ürün kartındaki gibi: bizim fiyatımız rakibe göre yüzde kaç pahalı
        $diff = $ours > 0 ? ($ours - $price) / $price * 100 : 0;
        if ($diff > $pct) {
            Notifier::notify(
                'price',
                $p['name'] . ': ' . $link['site'] . ' daha ucuz (biz %' . number_format($diff, 1, ',', '.') . ' pahalıyız)',
                $link['site'] . ' ' . money($price) . ' · bizim fiyat ' . money($ours),
                '/urunler/' . $p['id'],
                'prices.compare',
                'price:' . $link['id'] . ':' . number_format($price, 2, '.', '')
            );
        }
    }

    /** Zamanı gelen linkleri kontrol eder (zamanlanmış görev) */
    public static function runDue(int $limit = 20): array
    {
        $hours = max(1, (int) Settings::get('price_watch.interval_hours'));
        $rows = DB::all("SELECT l.* FROM price_watch_links l JOIN products p ON p.id = l.product_id
            WHERE l.is_active = 1 AND p.is_active = 1 AND (l.price_source IS NULL OR l.price_source = 'auto' OR l.last_error IS NOT NULL)
              AND (l.last_checked_at IS NULL OR l.last_checked_at < NOW() - INTERVAL ? HOUR)
              AND l.fail_count < 10
            ORDER BY l.last_checked_at IS NOT NULL, l.last_checked_at LIMIT " . max(1, $limit), [$hours]);
        $ok = $fail = 0;
        $lastHost = null;
        foreach ($rows as $l) {
            if ($lastHost === $l['site']) {
                sleep(2); // aynı siteye art arda yüklenme
            }
            $lastHost = $l['site'];
            self::check($l)['ok'] ? $ok++ : $fail++;
        }
        return ['checked' => count($rows), 'ok' => $ok, 'fail' => $fail];
    }

    private static function fetch(string $url): string
    {
        for ($hop = 0; $hop < 4; $hop++) {
            // Bağlantı, denetlenen IP'ye sabitlenir (DNS değişimiyle iç ağa yönlendirmeyi önler)
            $r = self::resolve($url);
            $body = '';
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RESOLVE => [$r['host'] . ':' . $r['port'] . ':' . $r['ip']],
                CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
                CURLOPT_HTTPHEADER => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: tr-TR,tr;q=0.9'],
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$body) {
                    $body .= $chunk;
                    return strlen($body) > self::MAX_BYTES ? 0 : strlen($chunk);
                },
            ]);
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $next = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            $err = curl_errno($ch) && strlen($body) <= self::MAX_BYTES ? curl_error($ch) : '';
            curl_close($ch);
            if ($code >= 300 && $code < 400 && $next !== '') {
                $url = $next;
                continue;
            }
            if ($err !== '') {
                throw new RuntimeException('Bağlanılamadı: ' . $err);
            }
            if ($code === 403 || $code === 429) {
                throw new RuntimeException('Site otomatik okumayı engelliyor (HTTP ' . $code . '). Fiyatı elle girebilirsiniz.');
            }
            if ($code !== 200) {
                throw new RuntimeException('Sayfa açılamadı (HTTP ' . $code . ')');
            }
            return $body;
        }
        throw new RuntimeException('Çok fazla yönlendirme');
    }

    /** Sayfadaki ürün fiyatı: önce JSON-LD, sonra meta etiketleri */
    public static function extractPrice(string $html): ?float
    {
        if (preg_match_all('#<script[^>]+type=["\']application/ld\+json["\'][^>]*>(.*?)</script>#is', $html, $m)) {
            foreach ($m[1] as $json) {
                $data = json_decode(html_entity_decode(trim($json), ENT_QUOTES | ENT_HTML5), true);
                if ($data !== null && ($p = self::fromLd($data)) !== null) {
                    return $p;
                }
            }
        }
        $patterns = [
            '#<meta[^>]+(?:property|name)=["\'](?:product:price:amount|og:price:amount|twitter:data1)["\'][^>]+content=["\']([^"\']+)#i',
            '#<meta[^>]+content=["\']([^"\']+)["\'][^>]+(?:property|name)=["\'](?:product:price:amount|og:price:amount)["\']#i',
            '#itemprop=["\']price["\'][^>]+content=["\']([^"\']+)#i',
            '#content=["\']([^"\']+)["\'][^>]+itemprop=["\']price["\']#i',
        ];
        foreach ($patterns as $re) {
            if (preg_match($re, $html, $mm) && ($p = self::num($mm[1])) !== null) {
                return $p;
            }
        }
        return null;
    }

    private static function fromLd(mixed $d): ?float
    {
        if (!is_array($d)) {
            return null;
        }
        if (isset($d['@graph'])) {
            return self::fromLd($d['@graph']);
        }
        if (array_is_list($d)) {
            foreach ($d as $x) {
                if (($p = self::fromLd($x)) !== null) {
                    return $p;
                }
            }
            return null;
        }
        $type = (array) ($d['@type'] ?? []);
        if (in_array('Product', $type, true) || in_array('ProductGroup', $type, true)) {
            $offers = $d['offers'] ?? ($d['hasVariant'][0]['offers'] ?? null);
            return self::fromOffers($offers);
        }
        if (in_array('Offer', $type, true) || in_array('AggregateOffer', $type, true)) {
            return self::fromOffers($d);
        }
        return null;
    }

    private static function fromOffers(mixed $o): ?float
    {
        if (!is_array($o)) {
            return null;
        }
        if (array_is_list($o)) {
            $prices = array_filter(array_map([self::class, 'fromOffers'], $o), fn ($v) => $v !== null);
            return $prices ? min($prices) : null;
        }
        $currency = strtoupper((string) ($o['priceCurrency'] ?? 'TRY'));
        if (!in_array($currency, ['TRY', 'TL', ''], true)) {
            return null;
        }
        foreach (['lowPrice', 'price'] as $k) {
            if (isset($o[$k]) && ($p = self::num($o[$k])) !== null) {
                return $p;
            }
        }
        if (isset($o['priceSpecification'])) {
            $spec = $o['priceSpecification'];
            $spec = array_is_list((array) $spec) ? ($spec[0] ?? []) : $spec;
            return isset($spec['price']) ? self::num($spec['price']) : null;
        }
        return null;
    }

    /** "1.299,90" · "1299.90" · "1,299.90" → 1299.90 */
    public static function num(mixed $v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return $v > 0 ? round((float) $v, 2) : null;
        }
        $s = preg_replace('/[^\d.,]/', '', (string) $v);
        if ($s === '') {
            return null;
        }
        $lastComma = strrpos($s, ',');
        $lastDot = strrpos($s, '.');
        if ($lastComma !== false && ($lastDot === false || $lastComma > $lastDot)) {
            $s = str_replace(['.', ','], ['', '.'], $s);
        } elseif ($lastDot !== false && $lastComma !== false) {
            $s = str_replace(',', '', $s);
        } elseif ($lastDot !== false && preg_match('/^\d{1,3}(\.\d{3})+$/', $s)) {
            $s = str_replace('.', '', $s);
        }
        $n = (float) $s;
        return $n > 0 ? round($n, 2) : null;
    }

    /** Karşılaştırma listesi: ürün başına en düşük rakip fiyatı */
    public static function overview(string $filter = ''): array
    {
        $rows = DB::all("SELECT p.id, p.name, p.barcode, p.sale_price,
                COUNT(l.id) AS link_count, MIN(l.last_price) AS min_price, MAX(l.last_checked_at) AS last_checked,
                SUM(l.last_error IS NOT NULL) AS error_count,
                SUBSTRING_INDEX(GROUP_CONCAT(l.site ORDER BY l.last_price IS NULL, l.last_price SEPARATOR '|'), '|', 1) AS min_site
            FROM price_watch_links l JOIN products p ON p.id = l.product_id
            WHERE p.is_active = 1
            GROUP BY p.id, p.name, p.barcode, p.sale_price
            ORDER BY p.name");
        foreach ($rows as &$r) {
            $ours = (float) $r['sale_price'];
            $min = $r['min_price'] !== null ? (float) $r['min_price'] : null;
            $r['diff_pct'] = $min && $ours > 0 ? round(($ours - $min) / $min * 100, 1) : null;
        }
        unset($r);
        return array_values(array_filter($rows, fn ($r) => match ($filter) {
            'pahali' => $r['diff_pct'] !== null && $r['diff_pct'] > 0.5,
            'ucuz' => $r['diff_pct'] !== null && $r['diff_pct'] < -0.5,
            'hata' => (int) $r['error_count'] > 0,
            default => true,
        }));
    }
}
