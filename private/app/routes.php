<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\BackupController;
use App\Controllers\BarcodeController;
use App\Controllers\ChequeController;
use App\Controllers\CustomerController;
use App\Controllers\ReportController;
use App\Controllers\StatementController;
use App\Controllers\SupplierController;
use App\Controllers\SupplierTransactionController;
use App\Controllers\TransactionController;
use App\Controllers\ProductController;
use App\Controllers\ProductImportController;
use App\Controllers\RateController;
use App\Controllers\DashboardController;
use App\Controllers\InstallController;
use App\Controllers\LabelController;
use App\Controllers\LogController;
use App\Controllers\NotificationController;
use App\Controllers\OrderController;
use App\Controllers\ProfileController;
use App\Controllers\QuoteController;
use App\Controllers\SaleController;
use App\Controllers\SettingsController;
use App\Controllers\SystemController;
use App\Controllers\UserController;

/** @var App\Core\Router $router */

$router->get('/kurulum', [InstallController::class, 'form']);
$router->post('/kurulum', [InstallController::class, 'install']);

$router->get('/giris', [AuthController::class, 'loginForm']);
$router->post('/giris', [AuthController::class, 'login']);
$router->post('/cikis', [AuthController::class, 'logout']);

// Hostingde CLI cron kullanılamazsa: https://alanadi/cron/ANAHTAR
$router->get('/cron/{key}', [SystemController::class, 'webCron']);

// Telefona kurulum (PWA): uygulama adı firma adıdır
$router->get('/manifest.webmanifest', [SystemController::class, 'manifest']);
$router->get('/uygulama-ikonu/{file}', [SystemController::class, 'icon']);

// Müşterinin karekodla açtığı hesap ekstresi (giriş gerekmez)
$router->get('/hesap/{token}', [StatementController::class, 'publicShow']);
$router->get('/hesap/{token}/pdf', [StatementController::class, 'publicPdf']);
$router->get('/teklif/{token}', [QuoteController::class, 'publicShow']);
$router->get('/teklif/{token}/pdf', [QuoteController::class, 'publicPdf']);

$router->group(['auth' => true], function ($r) {
    $r->get('/', [DashboardController::class, 'index']);

    // Müşteriler ve veresiye
    $r->group(['can' => 'customers.view'], function ($r) {
        $r->get('/musteriler', [CustomerController::class, 'index']);
        $r->get('/api/musteri/ara', [CustomerController::class, 'search']);
    });
    $r->group(['can' => 'customers.manage'], function ($r) {
        $r->get('/musteriler/yeni', [CustomerController::class, 'create']);
        $r->post('/musteriler', [CustomerController::class, 'store']);
        $r->post('/api/musteri/hizli', [CustomerController::class, 'quickStore']);
        $r->get('/musteriler/{id}/duzenle', [CustomerController::class, 'edit']);
        $r->post('/musteriler/{id}', [CustomerController::class, 'update']);
        $r->post('/musteriler/{id}/sil', [CustomerController::class, 'delete']);
        $r->post('/musteriler/{id}/yeni-link', [CustomerController::class, 'newToken']);
    });
    $r->group(['can' => 'customers.view'], function ($r) {
        $r->get('/musteriler/{id}', [CustomerController::class, 'show']);
        $r->get('/musteriler/{id}/ekstre', [StatementController::class, 'show']);
        $r->get('/musteriler/{id}/ekstre/pdf', [StatementController::class, 'pdf']);
        $r->get('/hareket/{id}', [TransactionController::class, 'show']);
    });
    $r->group(['can' => 'credit.add'], function ($r) {
        $r->get('/veresiye/yeni', [TransactionController::class, 'createSale']);
        $r->post('/veresiye', [TransactionController::class, 'storeSale']);
        // Veresiye ekranından hızlı ürün (personelde ürün yönetimi yetkisi olmasa da)
        $r->post('/api/veresiye/urun', [ProductController::class, 'quickStore']);
    });
    $r->group(['can' => 'sales.return'], function ($r) {
        $r->get('/musteriler/{id}/iade', [TransactionController::class, 'createReturn']);
        $r->post('/iade', [TransactionController::class, 'storeReturn']);
        $r->get('/iade/{id}/duzenle', [TransactionController::class, 'editReturn']);
        $r->post('/iade/{id}', [TransactionController::class, 'updateReturn']);
    });
    $r->group(['can' => 'credit.collect'], function ($r) {
        $r->get('/musteriler/{id}/tahsilat', [TransactionController::class, 'createPayment']);
        $r->post('/musteriler/{id}/tahsilat', [TransactionController::class, 'storePayment']);
    });
    $r->group(['can' => 'credit.edit'], function ($r) {
        $r->get('/veresiye/{id}/duzenle', [TransactionController::class, 'editSale']);
        $r->post('/veresiye/{id}', [TransactionController::class, 'updateSale']);
        $r->get('/tahsilat/{id}/duzenle', [TransactionController::class, 'editPayment']);
        $r->post('/tahsilat/{id}', [TransactionController::class, 'updatePayment']);
        $r->post('/hareket/{id}/sil', [TransactionController::class, 'delete']);
    });
    $r->get('/raporlar/veresiye', [ReportController::class, 'credit'], ['can' => 'reports.view']);

    // Toptancılar, alışlar ve ödemeler
    $r->group(['can' => 'suppliers.view'], function ($r) {
        $r->get('/toptancilar', [SupplierController::class, 'index']);
        $r->get('/api/toptanci/ara', [SupplierController::class, 'search']);
    });
    $r->group(['can' => 'suppliers.manage'], function ($r) {
        $r->get('/toptancilar/yeni', [SupplierController::class, 'create']);
        $r->post('/toptancilar', [SupplierController::class, 'store']);
        $r->post('/api/toptanci/hizli', [SupplierController::class, 'quickStore']);
        $r->get('/toptancilar/{id}/duzenle', [SupplierController::class, 'edit']);
        $r->post('/toptancilar/{id}', [SupplierController::class, 'update']);
        $r->post('/toptancilar/{id}/sil', [SupplierController::class, 'delete']);
        $r->get('/alis/yeni', [SupplierTransactionController::class, 'createPurchase']);
        $r->post('/alis', [SupplierTransactionController::class, 'storePurchase']);
        $r->get('/alis/{id}/duzenle', [SupplierTransactionController::class, 'editPurchase']);
        $r->post('/alis/{id}', [SupplierTransactionController::class, 'updatePurchase']);
        $r->get('/toptancilar/{id}/odeme', [SupplierTransactionController::class, 'createPayment']);
        $r->post('/toptancilar/{id}/odeme', [SupplierTransactionController::class, 'storePayment']);
        $r->get('/odeme/{id}/duzenle', [SupplierTransactionController::class, 'editPayment']);
        $r->post('/odeme/{id}', [SupplierTransactionController::class, 'updatePayment']);
        $r->post('/toptanci-hareket/{id}/sil', [SupplierTransactionController::class, 'delete']);
    });
    $r->group(['can' => 'suppliers.view'], function ($r) {
        $r->get('/toptancilar/{id}', [SupplierController::class, 'show']);
        $r->get('/toptanci-hareket/{id}', [SupplierTransactionController::class, 'show']);
    });

    // Çek ve senetler
    $r->group(['can' => 'cheques.view'], function ($r) {
        $r->get('/cekler', [ChequeController::class, 'index']);
    });
    $r->group(['can' => 'cheques.manage'], function ($r) {
        $r->get('/cekler/yeni', [ChequeController::class, 'create']);
        $r->post('/cekler', [ChequeController::class, 'store']);
        $r->get('/cekler/{id}/duzenle', [ChequeController::class, 'edit']);
        $r->post('/cekler/{id}', [ChequeController::class, 'update']);
        $r->post('/cekler/{id}/durum', [ChequeController::class, 'changeStatus']);
        $r->post('/cekler/{id}/geri-al', [ChequeController::class, 'undo']);
        $r->post('/cekler/{id}/sil', [ChequeController::class, 'delete']);
    });
    $r->get('/cekler/{id}', [ChequeController::class, 'show'], ['can' => 'cheques.view']);

    // Hızlı satış
    $r->group(['can' => 'sales.quick'], function ($r) {
        $r->get('/satis', [SaleController::class, 'pos']);
        $r->post('/satis', [SaleController::class, 'store']);
        $r->get('/satislar', [SaleController::class, 'index']);
        $r->get('/satislar/gun-sonu', [SaleController::class, 'dayEnd'], ['can' => 'sales.history']);
        $r->get('/satislar/{id}/fis', [SaleController::class, 'receipt']);
        $r->post('/satislar/{id}/iptal', [SaleController::class, 'cancel'], ['can' => 'sales.cancel']);
        $r->get('/satislar/{id}/iade', [SaleController::class, 'returnForm'], ['can' => 'sales.return']);
        $r->post('/satislar/{id}/iade', [SaleController::class, 'storeReturn'], ['can' => 'sales.return']);
        $r->get('/iadeler/{id}/fis', [SaleController::class, 'returnReceipt']);
        $r->post('/iadeler/{id}/sil', [SaleController::class, 'deleteReturn'], ['can' => 'sales.cancel']);
        $r->get('/satislar/{id}', [SaleController::class, 'show']);
    });

    // Stok
    $r->group(['can' => 'stock.view'], function ($r) {
        $r->get('/stok', [\App\Controllers\StockController::class, 'index']);
        $r->get('/stok/hareketler', [\App\Controllers\StockController::class, 'movements']);
    });
    $r->group(['can' => 'stock.manage'], function ($r) {
        $r->get('/stok/sayim', [\App\Controllers\StockController::class, 'countPage']);
        $r->post('/stok/sayim', [\App\Controllers\StockController::class, 'storeCount']);
        $r->post('/urunler/{id}/stok', [\App\Controllers\StockController::class, 'manual']);
    });

    // İnternet fiyat karşılaştırma
    $r->group(['can' => 'prices.compare'], function ($r) {
        $r->get('/fiyat-karsilastirma', [\App\Controllers\PriceWatchController::class, 'index']);
        $r->post('/fiyat-karsilastirma/kontrol', [\App\Controllers\PriceWatchController::class, 'checkBatch']);
        $r->post('/urunler/{id}/fiyat-linki', [\App\Controllers\PriceWatchController::class, 'store']);
        $r->post('/fiyat-linki/{id}/kontrol', [\App\Controllers\PriceWatchController::class, 'check']);
        $r->post('/fiyat-linki/{id}/fiyat', [\App\Controllers\PriceWatchController::class, 'manual']);
        $r->post('/fiyat-linki/{id}/sil', [\App\Controllers\PriceWatchController::class, 'delete']);
    });

    // Eksik listesi ve siparişler
    $r->post('/eksikler/stok', [OrderController::class, 'addLowStock'], ['can' => 'orders.manage']);
    $r->group(['can' => 'shortage.add'], function ($r) {
        $r->get('/eksikler', [OrderController::class, 'shortages']);
        $r->post('/eksikler', [OrderController::class, 'addShortage']);
        $r->post('/eksikler/{id}', [OrderController::class, 'updateShortage']);
        $r->post('/eksikler/{id}/tamam', [OrderController::class, 'doneShortage']);
        $r->post('/eksikler/{id}/sil', [OrderController::class, 'deleteShortage']);
    });
    $r->group(['can' => 'orders.manage'], function ($r) {
        $r->get('/siparisler', [OrderController::class, 'index']);
        $r->post('/siparisler', [OrderController::class, 'store']);
        $r->get('/siparisler/{id}/pdf', [OrderController::class, 'pdf']);
        $r->post('/siparisler/{id}', [OrderController::class, 'update']);
        $r->post('/siparisler/{id}/gonderildi', [OrderController::class, 'markSent']);
        $r->post('/siparisler/{id}/iptal', [OrderController::class, 'cancel']);
        $r->get('/siparisler/{id}', [OrderController::class, 'show']);
    });

    // Fiyat teklifleri
    $r->group(['can' => 'quotes.manage'], function ($r) {
        $r->get('/teklifler', [QuoteController::class, 'index']);
        $r->get('/teklifler/yeni', [QuoteController::class, 'create']);
        $r->post('/teklifler', [QuoteController::class, 'store']);
        $r->get('/teklifler/{id}/duzenle', [QuoteController::class, 'edit']);
        $r->get('/teklifler/{id}/kopya', [QuoteController::class, 'copy']);
        $r->get('/teklifler/{id}/pdf', [QuoteController::class, 'pdf']);
        $r->get('/teklifler/{id}/yazdir', [QuoteController::class, 'printView']);
        $r->post('/teklifler/{id}', [QuoteController::class, 'update']);
        $r->post('/teklifler/{id}/durum', [QuoteController::class, 'setStatus']);
        $r->post('/teklifler/{id}/cikti', [QuoteController::class, 'setOutput']);
        $r->post('/teklifler/{id}/sil', [QuoteController::class, 'delete']);
        $r->post('/teklifler/{id}/yeni-link', [QuoteController::class, 'newLink']);
        $r->get('/teklifler/{id}', [QuoteController::class, 'show']);
    });
    $r->post('/teklifler/{id}/veresiye', [QuoteController::class, 'toSale'], ['can' => 'credit.add']);

    // Ürünler
    $r->group(['can' => 'products.view'], function ($r) {
        $r->get('/urunler', [ProductController::class, 'index']);
        $r->get('/barkod', [BarcodeController::class, 'index']);
        $r->get('/etiketler', [LabelController::class, 'index']);
        $r->get('/api/etiket/degisenler', [LabelController::class, 'changed']);
        $r->post('/etiketler/yazdir', [LabelController::class, 'print']);
        $r->get('/api/urun/bul', [ProductController::class, 'lookup']);
        $r->get('/api/urun/ara', [ProductController::class, 'search']);
    });
    $r->group(['can' => 'products.manage'], function ($r) {
        $r->get('/urunler/yeni', [ProductController::class, 'create']);
        $r->post('/urunler', [ProductController::class, 'store']);
        $r->post('/api/urun/hizli', [ProductController::class, 'quickStore']);
        $r->get('/api/urun/yeni-barkod', [ProductController::class, 'newBarcode']);
        $r->post('/api/kategori', [ProductController::class, 'quickCategory']);
        $r->get('/urunler/aktar', [ProductImportController::class, 'index']);
        $r->get('/urunler/aktar/sablon', [ProductImportController::class, 'template']);
        $r->get('/urunler/aktar/disari', [ProductImportController::class, 'export']);
        $r->post('/urunler/aktar/onizle', [ProductImportController::class, 'preview']);
        $r->post('/urunler/aktar/uygula', [ProductImportController::class, 'apply']);
        $r->get('/urunler/fotograflar', [\App\Controllers\ProductImageController::class, 'bulk']);
        $r->get('/urunler/{id}/foto-ara', [\App\Controllers\ProductImageController::class, 'search']);
        $r->post('/urunler/{id}/foto-link', [\App\Controllers\ProductImageController::class, 'fromLink']);
        $r->post('/urunler/{id}/foto-ekle', [\App\Controllers\ProductImageController::class, 'attach']);
        $r->post('/urunler/{id}/foto-yukle', [\App\Controllers\ProductImageController::class, 'upload']);
        $r->get('/urunler/{id}/duzenle', [ProductController::class, 'edit']);
        $r->post('/urunler/{id}', [ProductController::class, 'update']);
    });
    $r->post('/urunler/{id}/sil', [ProductController::class, 'delete'], ['can' => 'products.delete']);
    $r->get('/urunler/{id}', [ProductController::class, 'show'], ['can' => 'products.view']);

    // Kurlar
    $r->get('/kurlar', [RateController::class, 'index']);
    $r->post('/kurlar/guncelle', [RateController::class, 'refresh'], ['can' => 'products.manage']);

    $r->get('/profil', [ProfileController::class, 'edit']);
    $r->post('/profil', [ProfileController::class, 'update']);
    $r->post('/profil/cihazlar', [ProfileController::class, 'logoutDevices']);

    // Bildirimler
    $r->get('/bildirimler', [NotificationController::class, 'index']);
    $r->get('/api/bildirim/anahtar', [NotificationController::class, 'key']);
    $r->post('/api/bildirim/abone', [NotificationController::class, 'subscribe']);
    $r->post('/api/bildirim/iptal', [NotificationController::class, 'unsubscribe']);
    $r->post('/bildirimler/deneme', [NotificationController::class, 'test']);
    $r->post('/bildirimler/cihaz/{id}/sil', [NotificationController::class, 'removeDevice']);

    $r->group(['can' => 'settings.manage'], function ($r) {
        $r->get('/ayarlar', [SettingsController::class, 'index']);
        $r->get('/ayarlar/firma', [SettingsController::class, 'company']);
        $r->post('/ayarlar/firma', [SettingsController::class, 'saveCompany']);
        $r->post('/ayarlar/firma/logo-sil', [SettingsController::class, 'deleteLogo']);
        $r->post('/ayarlar/firma/ikon-sil', [SettingsController::class, 'deleteIcon']);

        $r->get('/ayarlar/liste/{type}', [SettingsController::class, 'list']);
        $r->post('/ayarlar/liste/{type}', [SettingsController::class, 'saveListItem']);
        $r->post('/ayarlar/liste/{type}/{id}/sil', [SettingsController::class, 'deleteListItem']);

        $r->get('/ayarlar/eposta', [SettingsController::class, 'mail']);
        $r->post('/ayarlar/eposta', [SettingsController::class, 'saveMail']);
        $r->post('/ayarlar/eposta/test', [SettingsController::class, 'testMail']);

        $r->get('/ayarlar/telegram', [SettingsController::class, 'telegram']);
        $r->post('/ayarlar/telegram', [SettingsController::class, 'saveTelegram']);
        $r->post('/ayarlar/telegram/test', [SettingsController::class, 'testTelegram']);

        $r->get('/ayarlar/bildirimler', [SettingsController::class, 'notifications']);
        $r->post('/ayarlar/bildirimler', [SettingsController::class, 'saveNotifications']);
        $r->post('/ayarlar/bildirimler/deneme', [SettingsController::class, 'testNotification']);
        $r->post('/ayarlar/bildirimler/ozet', [SettingsController::class, 'sendDigest']);

        $r->get('/ayarlar/fiyat', [SettingsController::class, 'pricing']);
        $r->post('/ayarlar/fiyat', [SettingsController::class, 'savePricing']);
        $r->get('/ayarlar/sistem', [SettingsController::class, 'system']);
        $r->post('/ayarlar/sistem', [SettingsController::class, 'saveSystem']);
    });

    $r->group(['can' => 'users.manage'], function ($r) {
        $r->get('/kullanicilar', [UserController::class, 'index']);
        $r->get('/kullanicilar/yeni', [UserController::class, 'create']);
        $r->post('/kullanicilar', [UserController::class, 'store']);
        $r->get('/kullanicilar/{id}', [UserController::class, 'edit']);
        $r->post('/kullanicilar/{id}', [UserController::class, 'update']);
    });

    $r->get('/kayitlar', [LogController::class, 'index'], ['can' => 'logs.view']);

    $r->group(['can' => 'backups.manage'], function ($r) {
        $r->get('/yedekler', [BackupController::class, 'index']);
        $r->post('/yedekler', [BackupController::class, 'create']);
        $r->get('/yedekler/indir/{name}', [BackupController::class, 'download']);
        $r->post('/yedekler/sil/{name}', [BackupController::class, 'delete']);
    });

    $r->group(['can' => 'settings.manage'], function ($r) {
        $r->get('/sistem', [SystemController::class, 'index']);
        $r->post('/sistem/guncelle', [SystemController::class, 'migrate']);
        $r->post('/sistem/gorev/{task}', [SystemController::class, 'runTask']);
    });
});
