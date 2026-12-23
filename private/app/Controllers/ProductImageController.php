<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\DB;
use App\Core\Upload;
use App\Services\ProductImages;
use App\Services\ProductRepo;
use RuntimeException;

/**
 * Ürün fotoğrafını internetten bulup ekleme (ürün sayfasındaki pencere ve toplu ekran).
 */
final class ProductImageController extends Controller
{
    /** Fotoğrafı olmayan ürünleri sırayla tamamlama ekranı */
    public function bulk(): void
    {
        $rows = DB::all("SELECT p.id, p.name, p.brand, p.barcode, p.stock_code FROM products p
            WHERE p.is_active = 1 AND (p.photo IS NULL OR p.photo = '')
            ORDER BY p.is_favorite DESC, p.name LIMIT 1000");
        $this->view('products/photos', [
            'title' => 'Ürün Fotoğraflarını Tamamla',
            'products' => $rows,
            'total' => (int) DB::value("SELECT COUNT(*) FROM products WHERE is_active = 1 AND (photo IS NULL OR photo = '')"),
            'hasKey' => ProductImages::hasSearchKey(),
        ]);
    }

    public function search(string $id): void
    {
        $p = $this->product($id);
        json_response(ProductImages::search($p, (string) input('q', '')));
    }

    public function fromLink(string $id): void
    {
        $this->product($id);
        try {
            $items = ProductImages::fromPage((string) input('url', ''));
        } catch (RuntimeException $e) {
            json_response(['error' => $e->getMessage()], 422);
        }
        if (!$items) {
            json_response(['error' => 'Bu sayfada ürün görseli bulunamadı. Görselin kendi adresini (sağ tık → Resim adresini kopyala) yapıştırın.'], 422);
        }
        json_response(['items' => $items, 'notes' => []]);
    }

    public function attach(string $id): void
    {
        $p = $this->product($id);
        try {
            $path = ProductImages::attach((int) $p['id'], (string) input('url', ''));
        } catch (RuntimeException $e) {
            json_response(['error' => $e->getMessage()], 422);
        }
        json_response(['ok' => true, 'photo' => Upload::url($path), 'thumb' => Upload::thumbUrl($path)]);
    }

    /** Telefondan/bilgisayardan seçilen fotoğraf (ilerleme göstergeli yükleme) */
    public function upload(string $id): void
    {
        $p = $this->product($id);
        if (empty($_FILES['photo']['name'])) {
            json_response(['error' => 'Fotoğraf gelmedi. Bağlantınızı kontrol edip tekrar deneyin.'], 422);
        }
        try {
            $path = Upload::image($_FILES['photo'], 'urunler', 'urun-' . (int) $p['id'], 800, 240);
        } catch (RuntimeException $e) {
            json_response(['error' => $e->getMessage()], 422);
        }
        DB::update('products', ['photo' => $path], 'id = :id', ['id' => (int) $p['id']]);
        if ($p['photo'] && $p['photo'] !== $path) {
            Upload::delete($p['photo']);
        }
        \App\Core\Logger::log('product.photo', 'Ürün fotoğrafı yüklendi: ' . $p['name'], 'product', (int) $p['id']);
        json_response(['ok' => true, 'photo' => Upload::url($path), 'thumb' => Upload::thumbUrl($path)]);
    }

    private function product(string $id): array
    {
        return ProductRepo::find((int) $id) ?? abort(404, 'Ürün bulunamadı');
    }
}
