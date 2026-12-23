<?php
use App\Core\Upload;
use App\Core\View;

$f = fn (string $name, string $label, array $extra = []) => View::partial('partials/field', array_merge([
    'name' => $name, 'label' => $label, 'value' => setting('company.' . $name), 'col' => 'col-md-6 mb-3',
], $extra));
$logo = (string) setting('company.logo');
$icon = (string) setting('company.icon');
?>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>

<form method="post" action="/ayarlar/firma" enctype="multipart/form-data" class="card">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row">
            <?= $f('name', 'Firma kısa adı', ['required' => true, 'help' => 'Menüde ve bildirimlerde görünür']) ?>
            <?= $f('title', 'Firma ünvanı', ['help' => 'Teklif ve belgelerin başlığında yazar']) ?>
            <?= $f('phone', 'Telefon', ['type' => 'tel']) ?>
            <?= $f('email', 'E-posta', ['type' => 'email']) ?>
            <?= $f('tax_office', 'Vergi dairesi') ?>
            <?= $f('tax_number', 'Vergi / TC no') ?>
            <?= $f('address', 'Adres', ['type' => 'textarea', 'col' => 'col-12 mb-3', 'rows' => 2]) ?>
            <?= $f('footer_note', 'Belge alt notu', ['type' => 'textarea', 'col' => 'col-12 mb-3', 'rows' => 2, 'help' => 'Teklif ve ekstrelerin altına yazılır']) ?>
        </div>

        <label class="form-label">Logo</label>
        <div class="logo-row">
            <div class="logo-preview">
                <?php if (logo_url() !== ''): ?><img src="<?= e(logo_url()) ?>" alt="Firma logosu"><?php else: ?><span class="small text-secondary text-center px-2"><?= e(setting('company.name')) ?></span><?php endif ?>
            </div>
            <div class="flex-grow-1">
                <input type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control" aria-label="Logo dosyası">
                <div class="form-text"><?= $logo ? 'Yüklediğiniz logo kullanılıyor. Kaldırırsanız ekranlarda ve belgelerde firma adı yazılır.' : 'Logo yok; ekranlarda ve belgelerde firma adı yazılır. Logo yüklerseniz o kullanılır (şeffaf arka planlı PNG önerilir).' ?></div>
            </div>
        </div>

        <label class="form-label mt-4">Uygulama ikonu</label>
        <div class="logo-row">
            <div class="icon-preview">
                <img src="<?= e(\App\Services\AppIcon::url(192)) ?>" alt="Uygulama ikonu">
            </div>
            <div class="flex-grow-1">
                <input type="file" name="icon" accept="image/png,image/jpeg,image/webp" class="form-control" aria-label="Uygulama ikonu dosyası">
                <div class="form-text"><?= $icon ? 'Yüklediğiniz ikon telefon ana ekranında, tarayıcı sekmesinde ve bildirimlerde kullanılıyor.' : 'Telefon ana ekranında, tarayıcı sekmesinde ve bildirimlerde görünür. Yüklemezseniz ' . ($logo ? 'logodan' : 'firma adının baş harfinden') . ' üretilir.' ?> Kare görsel yükleyin (512×512 önerilir); kare değilse ortası alınır.</div>
            </div>
        </div>
    </div>
    <div class="card-footer d-flex gap-2">
        <button class="btn btn-dark">Kaydet</button>
        <?php if ($logo): ?>
            <button class="btn btn-outline-danger ms-auto" form="logo-delete" data-confirm="Logo kaldırılsın mı?">Logoyu kaldır</button>
        <?php endif ?>
        <?php if ($icon): ?>
            <button class="btn btn-outline-danger<?= $logo ? '' : ' ms-auto' ?>" form="icon-delete" data-confirm="Uygulama ikonu kaldırılsın mı?">İkonu kaldır</button>
        <?php endif ?>
    </div>
</form>
<form id="logo-delete" method="post" action="/ayarlar/firma/logo-sil"><?= csrf_field() ?></form>
<form id="icon-delete" method="post" action="/ayarlar/firma/ikon-sil"><?= csrf_field() ?></form>
