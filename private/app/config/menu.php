<?php

// Menü. 'can' yetki anahtarı; 'mobile' => true olanlar mobil alt çubukta da görünür (en fazla 4).
return [
    [
        'items' => [
            ['label' => 'Ana Sayfa', 'url' => '/', 'icon' => 'house', 'mobile' => true],
        ],
    ],
    [
        'title' => 'Satış',
        'items' => [
            ['label' => 'Hızlı Satış', 'url' => '/satis', 'icon' => 'cart3', 'can' => 'sales.quick', 'mobile' => true],
            ['label' => 'Satışlar', 'url' => '/satislar', 'icon' => 'receipt', 'can' => 'sales.quick'],
        ],
    ],
    [
        'title' => 'Müşteri ve Veresiye',
        'items' => [
            ['label' => 'Müşteriler', 'url' => '/musteriler', 'icon' => 'person-lines-fill', 'can' => 'customers.view', 'mobile' => true],
            ['label' => 'Veresiye Ekle', 'url' => '/veresiye/yeni', 'icon' => 'journal-plus', 'can' => 'credit.add'],
            ['label' => 'Veresiye Raporu', 'url' => '/raporlar/veresiye', 'icon' => 'bar-chart-line', 'can' => 'reports.view'],
        ],
    ],
    [
        'title' => 'Toptancı',
        'items' => [
            ['label' => 'Toptancılar', 'url' => '/toptancilar', 'icon' => 'truck', 'can' => 'suppliers.view'],
            ['label' => 'Alış Ekle', 'url' => '/alis/yeni', 'icon' => 'cart-plus', 'can' => 'suppliers.manage'],
        ],
    ],
    [
        'title' => 'Çek ve Senet',
        'items' => [
            ['label' => 'Çek / Senet Takvimi', 'url' => '/cekler', 'icon' => 'calendar3', 'can' => 'cheques.view'],
            ['label' => 'Çek / Senet Ekle', 'url' => '/cekler/yeni', 'icon' => 'receipt', 'can' => 'cheques.manage'],
        ],
    ],
    [
        'title' => 'Teklif ve Sipariş',
        'items' => [
            ['label' => 'Fiyat Teklifleri', 'url' => '/teklifler', 'icon' => 'file-earmark-text', 'can' => 'quotes.manage'],
            ['label' => 'Teklif Hazırla', 'url' => '/teklifler/yeni', 'icon' => 'file-earmark-plus', 'can' => 'quotes.manage'],
            ['label' => 'Eksik Listesi', 'url' => '/eksikler', 'icon' => 'cart-x', 'can' => 'shortage.add'],
            ['label' => 'Siparişler', 'url' => '/siparisler', 'icon' => 'truck', 'can' => 'orders.manage'],
        ],
    ],
    [
        'title' => 'Ürün ve Fiyat',
        'items' => [
            ['label' => 'Ürünler', 'url' => '/urunler', 'icon' => 'box-seam', 'can' => 'products.view', 'mobile' => true],
            ['label' => 'Barkod Oku', 'url' => '/barkod', 'icon' => 'upc-scan', 'can' => 'products.view'],
            ['label' => 'Etiket Yazdır', 'url' => '/etiketler', 'icon' => 'tags', 'can' => 'products.view'],
            ['label' => 'Stok Durumu', 'url' => '/stok', 'icon' => 'boxes', 'can' => 'stock.view', 'setting' => 'stock.enabled'],
            ['label' => 'Stok Sayımı', 'url' => '/stok/sayim', 'icon' => 'clipboard-check', 'can' => 'stock.manage', 'setting' => 'stock.enabled'],
            ['label' => 'İnternet Fiyatları', 'url' => '/fiyat-karsilastirma', 'icon' => 'graph-down-arrow', 'can' => 'prices.compare'],
            ['label' => 'Döviz ve Altın', 'url' => '/kurlar', 'icon' => 'currency-exchange'],
        ],
    ],
    [
        'title' => 'Yönetim',
        'items' => [
            ['label' => 'Kullanıcılar', 'url' => '/kullanicilar', 'icon' => 'people', 'can' => 'users.manage'],
            ['label' => 'İşlem Kayıtları', 'url' => '/kayitlar', 'icon' => 'clock-history', 'can' => 'logs.view'],
            ['label' => 'Yedekler', 'url' => '/yedekler', 'icon' => 'archive', 'can' => 'backups.manage'],
            ['label' => 'Ayarlar', 'url' => '/ayarlar', 'icon' => 'gear', 'can' => 'settings.manage'],
            ['label' => 'Sistem', 'url' => '/sistem', 'icon' => 'cpu', 'can' => 'settings.manage'],
        ],
    ],
];
