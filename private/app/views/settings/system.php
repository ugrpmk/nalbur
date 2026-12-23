<?php
use App\Core\View;

$sw = function (string $name, string $key, string $label) {
    $checked = setting($key) === '1' ? 'checked' : '';
    return '<div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" role="switch" name="' . e($name)
        . '" value="1" id="' . e($name) . '" ' . $checked . '><label class="form-check-label" for="' . e($name) . '">' . e($label) . '</label></div>';
};
?>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>

<form method="post" action="/ayarlar/sistem">
    <?= csrf_field() ?>
    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">Otomatik yedek</div>
                <div class="card-body">
                    <?= $sw('backup_enabled', 'backup.enabled', 'Her gün otomatik yedek al') ?>
                    <div class="row mt-3">
                        <?= View::partial('partials/field', ['name' => 'backup_time', 'label' => 'Yedek saati', 'type' => 'time', 'value' => setting('backup.time'), 'col' => 'col-6 mb-3']) ?>
                        <?= View::partial('partials/field', ['name' => 'backup_retention_days', 'label' => 'Saklama süresi (gün)', 'type' => 'number', 'value' => setting('backup.retention_days'), 'col' => 'col-6 mb-3', 'attrs' => 'min="1" max="365"']) ?>
                    </div>
                    <?= $sw('backup_send_telegram', 'backup.send_telegram', 'Yedeği Telegram\'a da gönder (50 MB\'a kadar)') ?>
                    <?= $sw('backup_send_mail', 'backup.send_mail', 'Yedeği e-postayla da gönder (15 MB\'a kadar)') ?>
                    <p class="form-text mb-0">Yedeğin sunucu dışında da bulunması önemlidir; en az bir gönderim seçeneğini açmanızı öneririm.</p>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">İşlem kayıtları</div>
                <div class="card-body">
                    <?= View::partial('partials/field', [
                        'name' => 'log_retention_days', 'label' => 'Kayıtları kaç gün sakla', 'type' => 'number',
                        'value' => setting('log.retention_days'), 'attrs' => 'min="7" max="3650"',
                        'help' => 'Bu süreden eski işlem kayıtları her gece otomatik silinir (en az 7 gün).',
                    ]) ?>
                </div>
            </div>
        </div>
    </div>
    <div class="mt-3"><button class="btn btn-dark">Kaydet</button></div>
</form>
