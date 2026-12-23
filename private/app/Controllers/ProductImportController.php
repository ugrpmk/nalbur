<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\DB;
use App\Core\Logger;
use App\Services\ProductImport;
use App\Services\ProductService;

final class ProductImportController extends Controller
{
    private function cacheFile(string $token): string
    {
        return STORAGE_PATH . '/cache/import-' . preg_replace('/[^a-f0-9]/', '', $token) . '.json';
    }

    public function index(): void
    {
        $this->view('products/import', ['title' => 'Excel ile Ürün Aktarma', 'headers' => ProductImport::headers(can('products.cost'))]);
    }

    public function template(): void
    {
        ProductImport::export(can('products.cost'), true, 'urun-sablonu.xlsx');
    }

    public function export(): void
    {
        Logger::log('product.export', 'Ürün listesi Excel\'e aktarıldı');
        ProductImport::export(can('products.cost'), false, 'urunler-' . date('Y-m-d') . '.xlsx');
    }

    public function preview(): void
    {
        $file = $_FILES['file'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
            flash('danger', 'Dosya yüklenemedi. Lütfen bir Excel (.xlsx) veya CSV dosyası seçin.');
            redirect('/urunler/aktar');
        }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            flash('danger', 'Sadece .xlsx veya .csv dosyası yükleyebilirsiniz. Eski .xls dosyasını Excel\'de "Farklı kaydet → .xlsx" ile dönüştürün.');
            redirect('/urunler/aktar');
        }

        @set_time_limit(300);
        try {
            $data = ProductImport::read($file['tmp_name'], $ext);
        } catch (\Throwable $e) {
            flash('danger', 'Dosya okunamadı: ' . $e->getMessage());
            redirect('/urunler/aktar');
        }
        if (!$data['columns'] || !in_array('name', $data['columns'], true) && !in_array('stock_code', $data['columns'], true) && !in_array('barcode', $data['columns'], true)) {
            flash('danger', 'Başlık satırı tanınmadı. Lütfen şablondaki sütun adlarını kullanın.');
            redirect('/urunler/aktar');
        }

        $canCost = can('products.cost');
        $lookups = ProductImport::lookups();
        $summary = ['create' => 0, 'update' => 0, 'error' => 0];
        $sample = [];
        foreach ($data['rows'] as $r) {
            $prep = ProductImport::prepare($r, $canCost, $lookups);
            $summary[$prep['action']]++;
            if (count($sample) < 100 || $prep['action'] === 'error') {
                $sample[] = ['line' => $r['_line'], 'row' => $r, 'action' => $prep['action'], 'error' => $prep['error'], 'old_name' => $prep['old']['name'] ?? null];
            }
        }

        $token = bin2hex(random_bytes(12));
        file_put_contents($this->cacheFile($token), json_encode(['user' => Auth::id(), 'rows' => $data['rows']], JSON_UNESCAPED_UNICODE));

        $this->view('products/import_preview', [
            'title' => 'Aktarım Önizleme',
            'token' => $token,
            'fileName' => $file['name'],
            'columns' => $data['columns'],
            'headers' => ProductImport::COLUMNS,
            'summary' => $summary,
            'sample' => array_slice($sample, 0, 300),
            'total' => count($data['rows']),
        ]);
    }

    public function apply(): void
    {
        $path = $this->cacheFile((string) input('token', ''));
        $cache = is_file($path) ? json_decode((string) file_get_contents($path), true) : null;
        if (!$cache || (int) $cache['user'] !== Auth::id()) {
            flash('danger', 'Önizleme süresi doldu. Dosyayı tekrar yükleyin.');
            redirect('/urunler/aktar');
        }
        @unlink($path);
        @set_time_limit(600);

        $canCost = can('products.cost');
        $lookups = ProductImport::lookups();
        $createdCats = [];
        $result = ['create' => 0, 'update' => 0, 'error' => 0, 'errors' => []];

        foreach ($cache['rows'] as $r) {
            $prep = ProductImport::prepare($r, $canCost, $lookups);
            if ($prep['error']) {
                $result['error']++;
                $result['errors'][] = 'Satır ' . $r['_line'] . ': ' . $prep['error'];
                continue;
            }
            $in = $prep['in'];
            if (isset($in['category_id']) && is_string($in['category_id']) && str_starts_with($in['category_id'], 'new:')) {
                $name = mb_substr(substr($in['category_id'], 4), 0, 100);
                $key = mb_strtolower($name);
                if (!isset($createdCats[$key])) {
                    $createdCats[$key] = DB::insert('product_categories', ['name' => $name, 'sort_order' => 99]);
                    $lookups['categories'][$key] = $createdCats[$key];
                }
                $in['category_id'] = $createdCats[$key];
            }
            [$id, $errors] = ProductService::save($in, $prep['old'], $canCost, 'import', Auth::id());
            if ($errors) {
                $result['error']++;
                $result['errors'][] = 'Satır ' . $r['_line'] . ': ' . reset($errors);
            } else {
                $result[$prep['action']]++;
            }
        }

        Logger::log('product.import', sprintf(
            'Excel aktarımı: %d yeni, %d güncellendi, %d hatalı%s',
            $result['create'], $result['update'], $result['error'],
            $createdCats ? ', ' . count($createdCats) . ' yeni kategori' : ''
        ));
        $this->view('products/import_result', ['title' => 'Aktarım Sonucu', 'result' => $result, 'newCategories' => count($createdCats)]);
    }
}
