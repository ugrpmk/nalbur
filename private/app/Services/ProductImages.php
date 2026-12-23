<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\DB;
use App\Core\Http;
use App\Core\Logger;
use App\Core\Settings;
use App\Core\Upload;
use RuntimeException;

/**
 * Ürün fotoğrafını internetten bulma: barkod veritabanları, fiyat takip linkleri,
 * görsel arama (Brave Search API anahtarı girildiyse) ve yapıştırılan sayfa/görsel adresi.
 * Seçilen görsel indirilip WebP'ye çevrilerek ürüne eklenir.
 */
final class ProductImages
{
    private const MAX_IMAGE = 10_000_000;
    private const API_UA = 'BarkodSistemi/1.5 (urun fotografi)';

    public static function hasSearchKey(): bool
    {
        return trim((string) Settings::get('images.brave_key')) !== '';
    }

    /** Ürün için varsayılan arama metni: barkod varsa barkod, yoksa marka + ad */
    public static function defaultQuery(array $p): string
    {
        return trim(($p['brand'] ? $p['brand'] . ' ' : '') . $p['name']);
    }

    /**
     * Aday görseller. $q boşsa ürünün barkodu ve adıyla aranır.
     * @return array{items: list<array{url:string, thumb:string, source:string, title:string, page:string}>, notes: string[]}
     */
    public static function search(array $p, string $q = ''): array
    {
        $items = [];
        $notes = [];
        $add = function (array $list) use (&$items) {
            foreach ($list as $it) {
                if ($it['url'] !== '' && !isset($items[$it['url']])) {
                    $items[$it['url']] = $it;
                }
            }
        };
        $barcode = preg_replace('/\D/', '', (string) ($p['barcode'] ?? ''));
        $custom = trim($q) !== '';

        if (!$custom) {
            // 1) Fiyat takip linklerindeki ürün sayfaları
            foreach (array_slice(PriceWatch::links((int) $p['id']), 0, 3) as $l) {
                try {
                    $add(self::fromPage($l['url'], $l['site']));
                } catch (RuntimeException) {
                    // site engelliyor olabilir
                }
            }
            // 2) Açık barkod veritabanları
            if (strlen($barcode) >= 8 && strlen($barcode) <= 14) {
                $add(self::barcodeDatabases($barcode));
            }
        }

        // 3) Görsel arama
        if (self::hasSearchKey()) {
            $queries = $custom ? [trim($q)] : array_filter([$barcode !== '' && strlen($barcode) >= 8 ? $barcode : null, self::defaultQuery($p)]);
            foreach ($queries as $query) {
                try {
                    $add(self::brave($query));
                } catch (RuntimeException $e) {
                    $notes[] = 'Görsel arama: ' . $e->getMessage();
                    break;
                }
            }
        } else {
            $notes[] = 'Ada göre aramak için "Google Görseller" düğmesini kullanın: beğendiğiniz görselin adresini kopyalayıp "Bağlantıdan ekle" kutusuna yapıştırın.';
        }
        return ['items' => array_values(array_slice($items, 0, 40)), 'notes' => $notes];
    }

    /** Brave görsel araması */
    private static function brave(string $query): array
    {
        $url = 'https://api.search.brave.com/res/v1/images/search?' . http_build_query([
            'q' => $query, 'count' => 20, 'country' => 'TR', 'search_lang' => 'tr', 'safesearch' => 'strict',
        ]);
        $r = Http::get($url, ['Accept: application/json', 'X-Subscription-Token: ' . trim((string) Settings::get('images.brave_key'))], 2_000_000, 15);
        if ($r['code'] === 401 || $r['code'] === 403 || $r['code'] === 422) {
            throw new RuntimeException('API anahtarı geçersiz.');
        }
        if ($r['code'] === 429) {
            throw new RuntimeException('Aylık/saniyelik arama sınırı doldu.');
        }
        if ($r['code'] !== 200) {
            throw new RuntimeException('Arama yapılamadı (HTTP ' . $r['code'] . ').');
        }
        $data = json_decode($r['body'], true);
        $out = [];
        foreach ($data['results'] ?? [] as $res) {
            $img = (string) ($res['properties']['url'] ?? '');
            if (!preg_match('#^https?://#i', $img)) {
                continue;
            }
            $out[] = [
                'url' => $img,
                'thumb' => (string) ($res['thumbnail']['src'] ?? $img),
                'source' => (string) ($res['source'] ?? parse_url((string) ($res['url'] ?? $img), PHP_URL_HOST) ?? ''),
                'title' => mb_substr((string) ($res['title'] ?? ''), 0, 120),
                'page' => (string) ($res['url'] ?? ''),
            ];
        }
        return $out;
    }

    /** Barkodla açık ürün veritabanları (anahtar gerekmez) */
    private static function barcodeDatabases(string $barcode): array
    {
        $out = [];
        $json = static function (string $url): ?array {
            try {
                $r = Http::get($url, ['Accept: application/json', 'User-Agent: ' . self::API_UA], 1_000_000, 8);
                return $r['code'] === 200 ? json_decode($r['body'], true) : null;
            } catch (RuntimeException) {
                return null;
            }
        };
        $d = $json('https://api.upcitemdb.com/prod/trial/lookup?upc=' . $barcode);
        foreach ($d['items'] ?? [] as $it) {
            foreach (array_slice($it['images'] ?? [], 0, 6) as $img) {
                if (preg_match('#^https?://#i', (string) $img)) {
                    $out[] = ['url' => $img, 'thumb' => $img, 'source' => 'UPCitemdb', 'title' => mb_substr((string) ($it['title'] ?? ''), 0, 120), 'page' => ''];
                }
            }
        }
        foreach (['Open Products Facts' => 'https://world.openproductsfacts.org', 'Open Food Facts' => 'https://world.openfoodfacts.org'] as $label => $base) {
            $d = $json($base . '/api/v2/product/' . $barcode . '.json?fields=product_name,image_url');
            $img = (string) ($d['product']['image_url'] ?? '');
            if (($d['status'] ?? 0) == 1 && preg_match('#^https?://#i', $img)) {
                $out[] = ['url' => $img, 'thumb' => $img, 'source' => $label, 'title' => mb_substr((string) ($d['product']['product_name'] ?? ''), 0, 120), 'page' => ''];
            }
        }
        return $out;
    }

    /**
     * Yapıştırılan adres: doğrudan görselse kendisi, sayfaysa sayfadaki ürün görselleri
     * (og:image, twitter:image, JSON-LD image)
     */
    public static function fromPage(string $url, string $source = ''): array
    {
        $url = trim($url);
        $r = Http::get($url, [], 3_000_000, 10);
        if ($r['code'] !== 200) {
            throw new RuntimeException('Sayfa açılamadı (HTTP ' . $r['code'] . ').');
        }
        $source = $source ?: (string) preg_replace('/^www\./', '', (string) parse_url($r['url'], PHP_URL_HOST));
        if (str_starts_with($r['type'], 'image/')) {
            return [['url' => $r['url'], 'thumb' => $r['url'], 'source' => $source, 'title' => '', 'page' => '']];
        }
        $html = $r['body'];
        $urls = [];
        if (preg_match_all('/<meta[^>]+(?:property|name)=["\'](?:og:image(?::secure_url)?|twitter:image(?::src)?)["\'][^>]*>/i', $html, $m)) {
            foreach ($m[0] as $tag) {
                if (preg_match('/content=["\']([^"\']+)["\']/i', $tag, $c)) {
                    $urls[] = $c[1];
                }
            }
        }
        if (preg_match('/<link[^>]+rel=["\']image_src["\'][^>]*href=["\']([^"\']+)["\']/i', $html, $c)) {
            $urls[] = $c[1];
        }
        if (preg_match_all('#<script[^>]+application/ld\+json[^>]*>(.*?)</script>#is', $html, $m)) {
            foreach ($m[1] as $block) {
                self::ldImages(json_decode(html_entity_decode(trim($block)), true), $urls);
            }
        }
        $out = [];
        foreach ($urls as $u) {
            $abs = self::absolute(html_entity_decode($u), $r['url']);
            if ($abs !== '') {
                $out[] = ['url' => $abs, 'thumb' => $abs, 'source' => $source, 'title' => '', 'page' => $r['url']];
            }
        }
        return array_slice($out, 0, 8);
    }

    private static function ldImages(mixed $d, array &$urls, int $depth = 0): void
    {
        if (!is_array($d) || $depth > 5) {
            return;
        }
        foreach ($d as $k => $v) {
            if ($k === 'image') {
                foreach ((array) (is_array($v) && isset($v['url']) ? [$v] : $v) as $img) {
                    $u = is_array($img) ? ($img['url'] ?? $img['contentUrl'] ?? '') : $img;
                    if (is_string($u) && $u !== '') {
                        $urls[] = $u;
                    }
                }
            } elseif (is_array($v)) {
                self::ldImages($v, $urls, $depth + 1);
            }
        }
    }

    private static function absolute(string $u, string $base): string
    {
        $u = trim($u);
        if (str_starts_with($u, '//')) {
            return 'https:' . $u;
        }
        if (preg_match('#^https?://#i', $u)) {
            return $u;
        }
        $b = parse_url($base);
        if (!$b || empty($b['host']) || $u === '' || str_starts_with($u, 'data:')) {
            return '';
        }
        $root = $b['scheme'] . '://' . $b['host'];
        if (str_starts_with($u, '/')) {
            return $root . $u;
        }
        $dir = rtrim(dirname($b['path'] ?? '/'), '/');
        return $root . $dir . '/' . $u;
    }

    /** Görseli indirip ürüne ekler (eski fotoğrafın yerine geçer) */
    public static function attach(int $productId, string $url): string
    {
        $p = DB::one('SELECT id, name, photo FROM products WHERE id = ?', [$productId]) ?? throw new RuntimeException('Ürün bulunamadı.');
        $r = Http::get(trim($url), ['Accept: image/webp,image/png,image/jpeg,image/*;q=0.8', 'User-Agent: ' . Http::UA], self::MAX_IMAGE, 20);
        if ($r['code'] !== 200 || $r['body'] === '') {
            throw new RuntimeException('Görsel indirilemedi (HTTP ' . $r['code'] . ').');
        }
        $info = @getimagesizefromstring($r['body']);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Bu adres JPG, PNG veya WEBP görsel değil. Başka bir görsel seçin.');
        }
        if (min($info[0], $info[1]) < 120) {
            throw new RuntimeException('Görsel çok küçük (' . $info[0] . '×' . $info[1] . ').');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'img');
        file_put_contents($tmp, $r['body']);
        try {
            $path = Upload::image(['error' => UPLOAD_ERR_OK, 'size' => strlen($r['body']), 'tmp_name' => $tmp], 'urunler', 'urun-' . $productId, 800, 240);
        } finally {
            @unlink($tmp);
        }
        DB::update('products', ['photo' => $path], 'id = :id', ['id' => $productId]);
        if ($p['photo']) {
            Upload::delete($p['photo']);
        }
        Logger::log('product.photo', 'Ürün fotoğrafı internetten eklendi: ' . $p['name'], 'product', $productId, ['kaynak' => mb_substr($r['url'], 0, 300)]);
        return $path;
    }
}
