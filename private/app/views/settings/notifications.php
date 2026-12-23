<?php
use App\Core\View;

$channels = explode(',', (string) setting('notify.channels'));
$f = fn (string $name, string $label, array $extra = []) => View::partial('partials/field', array_merge([
    'name' => $name, 'label' => $label, 'value' => setting('notify.' . $name), 'col' => 'col-md-6 mb-3',
], $extra));
?>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>

<form method="post" action="/ayarlar/bildirimler" class="card">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row">
            <?= $f('daily_time', 'Günlük özet saati', ['type' => 'time', 'help' => 'Yaklaşan çek/senet ve geciken veresiyeler bu saatte bildirilir']) ?>
            <?= $f('cheque_days', 'Çek / senet hatırlatma günleri', ['help' => 'Vadeden kaç gün önce hatırlatılsın? Virgülle ayırın. Ör. 7,3,1 (vade günü ayrıca bildirilir)']) ?>
            <?= $f('credit_overdue_days', 'Veresiye gecikme süresi (gün)', ['type' => 'number', 'attrs' => 'min="1"', 'help' => 'Vadesi girilmemiş veresiyeler bu kadar gün ödenmezse gecikmiş sayılır']) ?>
            <?= $f('credit_reminder_repeat_days', 'Geciken veresiye tekrar hatırlatma (gün)', ['type' => 'number', 'attrs' => 'min="1"', 'help' => 'Aynı müşteri için bu aralıkla tekrar bildirilir']) ?>
        </div>
        <label class="form-label">Bildirim kanalları</label>
        <div class="d-flex flex-wrap gap-4">
            <?php foreach (['mail' => 'E-posta', 'telegram' => 'Telegram', 'push' => 'Tarayıcı / telefon bildirimi'] as $k => $l): ?>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="channels[]" value="<?= $k ?>" id="ch_<?= $k ?>" <?= in_array($k, $channels, true) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="ch_<?= $k ?>"><?= e($l) ?></label>
                </div>
            <?php endforeach ?>
        </div>
        <div class="form-text">E-posta ve Telegram'ın kendi ayar sayfalarından da açık olması gerekir. Tarayıcı bildirimi her kullanıcının kendi cihazında <a href="/bildirimler">Bildirimler</a> sayfasından açılır; kullanıcı yalnız yetkisi olan konulardaki bildirimleri alır.</div>
    </div>
    <div class="card-footer"><button class="btn btn-dark">Kaydet</button></div>
</form>

<div class="card mt-3">
    <div class="card-header">Deneme</div>
    <div class="card-body">
        <p class="small text-secondary">Kaydettikten sonra kanalların çalıştığını buradan deneyin.</p>
        <div class="d-flex flex-wrap gap-2">
            <form method="post" action="/ayarlar/bildirimler/deneme" data-loading="Gönderiliyor...">
                <?= csrf_field() ?>
                <button class="btn btn-light"><?= icon('send') ?> Tüm kanallara deneme gönder</button>
            </form>
            <form method="post" action="/ayarlar/bildirimler/ozet" data-loading="Hazırlanıyor...">
                <?= csrf_field() ?>
                <button class="btn btn-light"><?= icon('list-check') ?> Günlük özeti şimdi gönder</button>
            </form>
        </div>
    </div>
</div>
