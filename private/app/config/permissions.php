<?php

// Yetki anahtarları. Yönetici rolü tüm yetkilere sahiptir.
// 'default' => true olanlar yeni personel hesabında işaretli gelir.
return [
    'Satış ve Ürün' => [
        'sales.quick' => ['label' => 'Hızlı satış yapabilir', 'default' => true],
        'sales.discount' => ['label' => 'Satışta fiyat değiştirip indirim yapabilir', 'default' => false],
        'sales.history' => ['label' => 'Geçmiş satışları ve gün sonunu görebilir', 'default' => false],
        'sales.cancel' => ['label' => 'Satış iptal edebilir', 'default' => false],
        'sales.return' => ['label' => 'Müşteri iadesi alabilir (fişten veya veresiye hesabına)', 'default' => false],
        'products.view' => ['label' => 'Ürünleri ve satış fiyatlarını görebilir', 'default' => true],
        'products.cost' => ['label' => 'Maliyet ve kâr oranlarını görebilir', 'default' => false],
        'products.manage' => ['label' => 'Ürün ekleyip düzenleyebilir', 'default' => false],
        'products.delete' => ['label' => 'Ürün silebilir', 'default' => false],
    ],
    'Veresiye (Müşteri Cari)' => [
        'customers.view' => ['label' => 'Müşterileri ve bakiyeleri görebilir', 'default' => true],
        'customers.manage' => ['label' => 'Müşteri ekleyip düzenleyebilir', 'default' => true],
        'credit.add' => ['label' => 'Veresiye satış ekleyebilir', 'default' => true],
        'credit.collect' => ['label' => 'Tahsilat alabilir', 'default' => true],
        'credit.edit' => ['label' => 'Veresiye / tahsilat düzeltip silebilir', 'default' => false],
    ],
    'Toptancı ve Ödemeler' => [
        'suppliers.view' => ['label' => 'Toptancıları ve borçları görebilir', 'default' => false],
        'suppliers.manage' => ['label' => 'Toptancı, alış ve ödeme ekleyebilir', 'default' => false],
    ],
    'Çek ve Senet' => [
        'cheques.view' => ['label' => 'Çek ve senetleri görebilir', 'default' => false],
        'cheques.manage' => ['label' => 'Çek ve senet ekleyip düzenleyebilir', 'default' => false],
    ],
    'Teklif ve Sipariş' => [
        'quotes.manage' => ['label' => 'Fiyat teklifi hazırlayabilir', 'default' => false],
        'shortage.add' => ['label' => 'Eksik listesine ekleyebilir', 'default' => true],
        'orders.manage' => ['label' => 'Eksik listesini düzenleyip toptancıya sipariş verebilir', 'default' => false],
        'stock.view' => ['label' => 'Stok miktarlarını ve hareketleri görebilir', 'default' => true],
        'stock.manage' => ['label' => 'Stok sayımı yapabilir, stok girişi/çıkışı ve düzeltme yapabilir', 'default' => false],
        'prices.compare' => ['label' => 'İnternet fiyatlarını görebilir, takip linki ekleyebilir', 'default' => false],
    ],
    'Rapor ve Sistem' => [
        'reports.view' => ['label' => 'Raporları görebilir', 'default' => false],
        'settings.manage' => ['label' => 'Ayarları değiştirebilir', 'default' => false],
        'users.manage' => ['label' => 'Kullanıcıları yönetebilir', 'default' => false],
        'logs.view' => ['label' => 'İşlem kayıtlarını görebilir', 'default' => false],
        'backups.manage' => ['label' => 'Yedek alıp indirebilir', 'default' => false],
    ],
];
