<?php
use App\Core\View;

$f = fn (string $name, string $label, array $extra = []) => View::partial('partials/field', array_merge([
    'name' => $name, 'label' => $label, 'value' => setting('mail.' . $name), 'col' => 'col-md-6 mb-3',
], $extra));
$hasPassword = setting('mail.password') !== '';
$enc = (string) setting('mail.encryption');
?>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>

<form method="post" action="/ayarlar/eposta" class="card" autocomplete="off">
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" name="enabled" value="1" id="enabled" <?= setting('mail.enabled') === '1' ? 'checked' : '' ?>>
            <label class="form-check-label" for="enabled">E-posta gönderimi açık</label>
        </div>
        <div class="row">
            <?= $f('host', 'SMTP sunucusu', ['help' => 'Ör. mail.alanadi.com veya smtp.gmail.com']) ?>
            <?= $f('port', 'Port', ['col' => 'col-6 col-md-3 mb-3', 'attrs' => 'inputmode="numeric"']) ?>
            <div class="col-6 col-md-3 mb-3">
                <label class="form-label" for="encryption">Güvenlik</label>
                <select name="encryption" id="encryption" class="form-select">
                    <option value="tls" <?= $enc === 'tls' ? 'selected' : '' ?>>STARTTLS (587)</option>
                    <option value="ssl" <?= $enc === 'ssl' ? 'selected' : '' ?>>SSL (465)</option>
                    <option value="none" <?= $enc === 'none' ? 'selected' : '' ?>>Yok</option>
                </select>
            </div>
            <?= $f('username', 'Kullanıcı adı', ['attrs' => 'autocomplete="off"']) ?>
            <?= $f('password', 'Şifre', ['type' => 'password', 'attrs' => 'autocomplete="new-password"',
                'help' => $hasPassword ? 'Kayıtlı şifre var. Değiştirmek istemiyorsanız boş bırakın.' : '']) ?>
            <?= $f('from_address', 'Gönderen adresi', ['type' => 'email']) ?>
            <?= $f('from_name', 'Gönderen adı', ['help' => 'Boş bırakılırsa firma adı kullanılır']) ?>
            <?= $f('notify_to', 'Bildirimlerin gideceği adres', ['col' => 'col-12 mb-3', 'help' => 'Birden fazla adres için virgülle ayırın. Boşsa gönderen adresine gider.']) ?>
        </div>
    </div>
    <div class="card-footer d-flex flex-wrap gap-2">
        <button class="btn btn-dark">Kaydet</button>
        <button class="btn btn-outline-secondary" form="mail-test">Deneme e-postası gönder</button>
    </div>
</form>
<form id="mail-test" method="post" action="/ayarlar/eposta/test"><?= csrf_field() ?></form>
<?php if (env('APP_ENV') === 'local'): ?>
    <p class="small text-secondary mt-3">Yerel ortam: SMTP sunucusu <code>mailpit</code>, port <code>1025</code>, güvenlik "Yok". Gelen e-postalar http://localhost:8095 adresinde görünür.</p>
<?php endif ?>
