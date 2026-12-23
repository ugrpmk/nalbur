<?php
$tabs = [
    'firma' => ['Firma', '/ayarlar/firma'],
    'kdv' => ['KDV Oranları', '/ayarlar/liste/kdv'],
    'fiyat' => ['Fiyat ve Ürün', '/ayarlar/fiyat'],
    'kategoriler' => ['Kategoriler', '/ayarlar/liste/kategoriler'],
    'birimler' => ['Birimler', '/ayarlar/liste/birimler'],
    'banka' => ['Banka Hesapları', '/ayarlar/liste/banka'],
    'eposta' => ['E-posta', '/ayarlar/eposta'],
    'telegram' => ['Telegram', '/ayarlar/telegram'],
    'bildirimler' => ['Bildirimler', '/ayarlar/bildirimler'],
    'sistem' => ['Kayıt ve Yedek', '/ayarlar/sistem'],
];
?>
<nav class="subnav" aria-label="Ayar bölümleri">
    <?php foreach ($tabs as $key => [$label, $href]): ?>
        <a href="<?= e($href) ?>" class="<?= $tab === $key ? 'active' : '' ?>"><?= e($label) ?></a>
    <?php endforeach ?>
</nav>
