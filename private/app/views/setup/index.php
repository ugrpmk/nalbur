<?php
$field = function (string $name, string $label, string $type = 'text', string $help = '') use ($old, $errors): string {
    $err = $errors[$name] ?? '';
    $val = $type === 'password' ? '' : ($old[$name] ?? '');
    return '<div class="mb-3"><label class="form-label" for="f-' . e($name) . '">' . e($label) . '</label>'
        . '<input class="form-control' . ($err ? ' is-invalid' : '') . '" id="f-' . e($name) . '" name="' . e($name) . '" type="' . e($type) . '" value="' . e($val) . '"'
        . ($type === 'password' ? ' autocomplete="new-password"' : ' autocapitalize="none"') . ($name !== 'db_pass' ? ' required' : '') . '>'
        . ($err ? '<div class="invalid-feedback">' . e($err) . '</div>' : '')
        . ($help ? '<div class="form-text">' . e($help) . '</div>' : '') . '</div>';
};
?>
<h1 class="h5 mb-1">Kurulum · 1/2</h1>
<p class="text-secondary small">Sunucu kontrolü ve veritabanı bağlantısı. Ardından yönetici hesabını oluşturacaksınız.</p>

<ul class="list-unstyled small mb-3">
    <?php foreach ($checks as $c): ?>
        <li class="d-flex justify-content-between border-bottom py-1">
            <span><?= $c['ok'] ? '<span class="text-success">✓</span>' : '<span class="text-danger">✗</span>' ?> <?= e($c['label']) ?></span>
            <span class="text-secondary"><?= e($c['value']) ?></span>
        </li>
    <?php endforeach ?>
</ul>

<?php if (!$ready): ?>
    <div class="alert alert-warning small">
        Eksikleri hosting kontrol panelinizden giderin (PHP sürümü ve eklentiler; klasör izinleri 755) ve sayfayı yenileyin.
    </div>
<?php else: ?>
    <form method="post" action="/kurulum" autocomplete="off">
        <?= csrf_field() ?>
        <?= $field('app_url', 'Site adresi', 'url', 'Örn. https://alanadi.com') ?>
        <div class="row g-2">
            <div class="col-8"><?= $field('db_host', 'Veritabanı sunucusu') ?></div>
            <div class="col-4"><?= $field('db_port', 'Port') ?></div>
        </div>
        <?= $field('db_name', 'Veritabanı adı', 'text', 'Hosting kontrol panelinizde oluşturduğunuz boş veritabanı') ?>
        <?= $field('db_user', 'Veritabanı kullanıcısı') ?>
        <?= $field('db_pass', 'Veritabanı şifresi', 'password') ?>
        <button class="btn btn-dark btn-lg w-100">Bağlantıyı dene ve devam et</button>
    </form>
<?php endif ?>
