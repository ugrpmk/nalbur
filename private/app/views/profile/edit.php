<?php
use App\Core\View;

$u = user();
$f = fn (string $name, string $label, array $extra = []) => View::partial('partials/field', array_merge([
    'name' => $name, 'label' => $label, 'value' => $u[$name] ?? '', 'col' => 'col-md-6 mb-3',
], $extra));
?>
<div class="row g-3">
    <div class="col-lg-7">
        <form method="post" action="/profil" class="card" autocomplete="off">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="row">
                    <?= $f('name', 'Ad soyad', ['required' => true]) ?>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Kullanıcı adı</label>
                        <input class="form-control" value="<?= e($u['username']) ?>" disabled aria-label="Kullanıcı adı">
                    </div>
                    <?= $f('email', 'E-posta', ['type' => 'email']) ?>
                    <?= $f('phone', 'Telefon', ['type' => 'tel']) ?>
                </div>
                <hr>
                <p class="small text-secondary">Şifrenizi değiştirmek için doldurun.</p>
                <div class="row">
                    <?= $f('current_password', 'Mevcut şifre', ['type' => 'password', 'col' => 'col-12 mb-3', 'attrs' => 'autocomplete="current-password"']) ?>
                    <?= $f('password', 'Yeni şifre', ['type' => 'password', 'attrs' => 'autocomplete="new-password" minlength="8"']) ?>
                    <?= $f('password_confirm', 'Yeni şifre (tekrar)', ['type' => 'password', 'attrs' => 'autocomplete="new-password"']) ?>
                </div>
            </div>
            <div class="card-footer"><button class="btn btn-dark">Kaydet</button></div>
        </form>
    </div>
    <div class="col-lg-5">
        <div class="card">
            <div class="card-header">Açık kalan oturumlar</div>
            <div class="list-group list-group-flush small">
                <?php foreach ($devices as $d): ?>
                    <div class="list-group-item">
                        <div class="text-truncate"><?= e(device_name((string) $d['user_agent'])) ?></div>
                        <div class="text-secondary">Giriş: <?= e(date_tr($d['created_at'], true)) ?></div>
                    </div>
                <?php endforeach ?>
                <?php if (!$devices): ?><div class="list-group-item text-secondary">Kalıcı oturum yok.</div><?php endif ?>
            </div>
            <?php if ($devices): ?>
                <div class="card-footer">
                    <form method="post" action="/profil/cihazlar">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-outline-danger" data-confirm="Tüm cihazlardaki kalıcı oturumlar kapatılsın mı?">Tüm cihazlardan çıkış yap</button>
                    </form>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
