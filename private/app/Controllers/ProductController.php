<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Core\Upload;
use App\Services\Pricing;
use App\Services\ProductCodes;
use App\Services\ProductRepo;
use App\Services\ProductService;
use App\Services\Rates;

final class ProductController extends Controller
{
    private const PER_PAGE = 40;

    public function index(): void
    {
        $where = ['1=1'];
        $params = [];
        $q = (string) input('q', '');
        foreach (preg_split('/\s+/', $q) as $word) {
            if ($word === '') {
                continue;
            }
            $where[] = '(p.name LIKE ? OR p.barcode LIKE ? OR p.stock_code LIKE ? OR p.brand LIKE ?)';
            array_push($params, "%$word%", "$word%", "$word%", "%$word%");
        }
        if ($cat = (int) input('kategori', 0)) {
            $where[] = 'p.category_id = ?';
            $params[] = $cat;
        }
        $cur = (string) input('doviz', '');
        if (array_key_exists($cur, Rates::CURRENCIES)) {
            $where[] = 'p.cost_currency = ?';
            $params[] = $cur;
        }
        $status = (string) input('durum', 'aktif');
        if ($status === 'aktif') {
            $where[] = 'p.is_active = 1';
        } elseif ($status === 'pasif') {
            $where[] = 'p.is_active = 0';
        } elseif ($status === 'favori') {
            $where[] = 'p.is_favorite = 1';
        }

        $sorts = [
            'ad' => 'p.name ASC',
            'yeni' => 'p.id DESC',
            'fiyat' => 'p.sale_price DESC',
            'guncel' => 'p.price_updated_at DESC',
        ];
        $sort = $sorts[(string) input('sira', 'ad')] ?? $sorts['ad'];

        $whereSql = implode(' AND ', $where);
        $total = (int) DB::value("SELECT COUNT(*) FROM products p WHERE $whereSql", $params);
        $page = max(1, (int) input('sayfa', 1));
        $offset = ($page - 1) * self::PER_PAGE;
        $products = DB::all(ProductRepo::SELECT . " WHERE $whereSql ORDER BY $sort LIMIT " . self::PER_PAGE . " OFFSET $offset", $params);

        $this->view('products/index', [
            'title' => 'Ürünler',
            'products' => $products,
            'categories' => ProductRepo::categories(false),
            'total' => $total,
            'page' => $page,
            'pages' => (int) ceil($total / self::PER_PAGE),
        ]);
    }

    public function show(string $id): void
    {
        $p = ProductRepo::find((int) $id) ?? abort(404, 'Ürün bulunamadı');
        $history = can('products.cost')
            ? DB::all('SELECT h.*, u.name AS user_name FROM product_price_history h LEFT JOIN users u ON u.id = h.user_id
                       WHERE h.product_id = ? ORDER BY h.id DESC LIMIT 15', [$p['id']])
            : [];
        $this->view('products/show', [
            'title' => $p['name'],
            'p' => $p,
            'calc' => Pricing::forProduct($p),
            'history' => $history,
            'stockMoves' => \App\Services\Stock::enabled() && can('stock.view') ? \App\Services\Stock::movements(['product_id' => $p['id']], 10) : null,
            'searchLinks' => \App\Services\PriceWatch::searchLinks($p),
            'watchLinks' => can('prices.compare') && DB::tableExists('price_watch_links') ? \App\Services\PriceWatch::links((int) $p['id']) : null,
        ]);
    }

    public function create(): void
    {
        $defaultVat = DB::one('SELECT * FROM vat_rates WHERE is_default = 1 LIMIT 1');
        $this->view('products/form', $this->formData([
            'id' => 0,
            'name' => '', 'barcode' => (string) input('barkod', ''), 'stock_code' => '', 'brand' => '',
            'category_id' => null, 'unit_id' => null, 'vat_rate_id' => $defaultVat['id'] ?? null,
            'cost_price' => '', 'cost_currency' => 'TRY', 'cost_includes_vat' => 0,
            'profit_rate' => setting('price.default_profit'), 'price_mode' => can('products.cost') ? 'auto' : 'manual',
            'sale_price' => '', 'shelf' => '', 'notes' => '', 'photo' => null,
            'is_active' => 1, 'is_favorite' => 0, 'track_stock' => 0, 'stock_qty' => 0, 'min_stock' => '', 'max_stock' => '',
        ], 'Yeni Ürün'));
    }

    public function edit(string $id): void
    {
        $p = ProductRepo::find((int) $id) ?? abort(404, 'Ürün bulunamadı');
        $this->view('products/form', $this->formData($p, 'Ürünü Düzenle'));
    }

    private function formData(array $p, string $title): array
    {
        return [
            'title' => $title,
            'p' => $p,
            'categories' => ProductRepo::categories(),
            'brands' => ProductRepo::suggestions('brand'),
            'shelves' => ProductRepo::suggestions('shelf'),
            'units' => ProductRepo::units(),
            'vatRates' => ProductRepo::vatRates(),
            'rates' => array_map(fn ($c) => Rates::sell($c), array_combine(array_keys(Rates::CURRENCIES), array_keys(Rates::CURRENCIES))),
            'nextCode' => ProductCodes::nextStockCode(),
        ];
    }

    public function store(): void
    {
        [$id, $errors] = ProductService::save($_POST, null, can('products.cost'), 'manual', Auth::id());
        if ($errors) {
            $this->failWith($errors);
        }
        $this->handlePhoto((int) $id);
        $this->applyStockInput((int) $id, 0.0);
        flash('success', 'Ürün eklendi.');
        $this->done(input('after') === 'new' ? '/urunler/yeni' : '/urunler/' . $id);
    }

    public function update(string $id): void
    {
        $old = DB::one('SELECT * FROM products WHERE id = ?', [(int) $id]) ?? abort(404);
        [, $errors] = ProductService::save($_POST, $old, can('products.cost'), 'manual', Auth::id());
        if ($errors) {
            $this->failWith($errors);
        }
        $this->handlePhoto((int) $id, $old['photo']);
        $this->applyStockInput((int) $id, (float) $old['stock_qty']);
        if (!empty($_POST['remove_photo']) && $old['photo'] && empty($_FILES['photo']['name'])) {
            Upload::delete($old['photo']);
            DB::update('products', ['photo' => null], 'id = :id', ['id' => (int) $id]);
        }
        flash('success', 'Ürün kaydedildi.');
        $this->done('/urunler/' . (int) $id);
    }

    /** Form fotoğrafla birlikte arka planda (ilerleme göstergeli) gönderildiyse JSON, değilse yönlendirme */
    private function done(string $to): never
    {
        if (is_ajax()) {
            json_response(['ok' => true, 'redirect' => $to]);
        }
        redirect($to);
    }

    /** Ürün formundaki "Mevcut stok" değiştiyse farkı hareket olarak yazar */
    private function applyStockInput(int $id, float $before): void
    {
        if (!isset($_POST['stock_qty']) || trim((string) $_POST['stock_qty']) === '' || empty($_POST['track_stock'])
            || !can('stock.manage') || !\App\Services\Stock::enabled()) {
            return;
        }
        $qty = parse_decimal($_POST['stock_qty']);
        // Form açıkken satış olduysa, kullanıcının değiştirmediği miktar ezilmez
        if (abs($qty - $before) < 0.0005) {
            return;
        }
        \App\Services\Stock::count($id, $qty, 'Ürün kartından düzeltme', 'product');
    }

    public function delete(string $id): void
    {
        $p = DB::one('SELECT * FROM products WHERE id = ?', [(int) $id]) ?? abort(404);
        try {
            DB::query('DELETE FROM products WHERE id = ?', [$p['id']]);
        } catch (\PDOException) {
            flash('warning', 'Bu ürün başka kayıtlarda kullanıldığı için silinemedi. Pasif yapabilirsiniz.');
            redirect('/urunler/' . $p['id']);
        }
        if ($p['photo']) {
            Upload::delete($p['photo']);
        }
        Logger::log('product.delete', 'Ürün silindi: ' . $p['name'] . ' (' . $p['stock_code'] . ')', 'product', (int) $p['id'], $p);
        flash('success', 'Ürün silindi.');
        redirect('/urunler');
    }

    /** Hızlı ekleme (veresiye ve satış ekranlarından JSON ile) */
    public function quickStore(): void
    {
        $in = $_POST;
        $in['is_active'] = 1;
        [$id, $errors] = ProductService::save($in, null, can('products.cost'), 'manual', Auth::id());
        if ($errors) {
            json_response(['error' => reset($errors), 'errors' => $errors], 422);
        }
        json_response(['product' => $this->apiProduct(ProductRepo::find((int) $id))]);
    }

    /** Barkod / stok kodu ile tek ürün */
    public function lookup(): void
    {
        $p = ProductRepo::findByCode((string) input('kod', ''));
        json_response(['product' => $p ? $this->apiProduct($p) : null]);
    }

    /** Otomatik tamamlama */
    public function search(): void
    {
        $q = (string) input('q', '');
        $rows = mb_strlen($q) < 2 ? [] : ProductRepo::search($q, 15);
        json_response(['items' => array_map(fn ($p) => $this->apiProduct($p), $rows)]);
    }

    public function newBarcode(): void
    {
        json_response(['barcode' => ProductCodes::generateBarcode()]);
    }

    public function quickCategory(): void
    {
        $name = trim((string) input('name', ''));
        if ($name === '' || mb_strlen($name) > 100) {
            json_response(['error' => 'Kategori adı yazın.'], 422);
        }
        $existing = DB::one('SELECT id, name FROM product_categories WHERE name = ?', [$name]);
        if ($existing) {
            json_response(['category' => $existing]);
        }
        $id = DB::insert('product_categories', ['name' => $name, 'default_profit_rate' => null, 'sort_order' => 99]);
        Logger::log('category.create', 'Kategori eklendi: ' . $name);
        json_response(['category' => ['id' => $id, 'name' => $name]]);
    }

    public static function apiProduct(array $p): array
    {
        $out = [
            'id' => (int) $p['id'],
            'name' => $p['name'],
            'barcode' => $p['barcode'],
            'stock_code' => $p['stock_code'],
            'brand' => $p['brand'],
            'unit' => $p['unit_short'] ?? '',
            'allow_decimal' => (bool) ($p['allow_decimal'] ?? false),
            'vat_rate' => (float) $p['vat_rate'],
            'sale_price' => (float) $p['sale_price'],
            'photo' => $p['photo'] ? Upload::url($p['photo']) : null,
            'thumb' => $p['photo'] ? Upload::thumbUrl($p['photo']) : null,
            'url' => '/urunler/' . $p['id'],
        ];
        if (\App\Services\Stock::enabled() && can('stock.view')) {
            $out['track_stock'] = (bool) $p['track_stock'];
            $out['stock_qty'] = (float) $p['stock_qty'];
        }
        if (can('products.cost')) {
            $calc = Pricing::forProduct($p);
            $out['cost_tl'] = round($calc['gross_cost_tl'], 4);
            $out['profit_rate'] = $calc['real_profit_rate'] !== null ? round($calc['real_profit_rate'], 1) : null;
        }
        return $out;
    }

    private function handlePhoto(int $id, ?string $oldPhoto = null): void
    {
        if (empty($_FILES['photo']['name'])) {
            return;
        }
        try {
            $path = Upload::image($_FILES['photo'], 'urunler', 'urun-' . $id, 800, 240);
            DB::update('products', ['photo' => $path], 'id = :id', ['id' => $id]);
            if ($oldPhoto) {
                Upload::delete($oldPhoto);
            }
        } catch (\RuntimeException $e) {
            flash('warning', 'Ürün kaydedildi ancak fotoğraf yüklenemedi: ' . $e->getMessage());
        }
    }
}
