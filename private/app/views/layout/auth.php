<?php $company = (string) setting('company.name'); ?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#26282c">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title><?= e($title ?? '') ?> · <?= e($company) ?></title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="<?= e(\App\Services\AppIcon::url(32)) ?>" sizes="32x32">
    <link rel="icon" href="<?= e(\App\Services\AppIcon::url(192)) ?>" sizes="192x192">
    <link rel="apple-touch-icon" href="<?= e(\App\Services\AppIcon::url(180)) ?>">
    <meta name="apple-mobile-web-app-title" content="<?= e(setting('company.name')) ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="auth-body">
<main class="auth-wrap">
    <div class="auth-card">
        <div class="auth-brand">
            <?php if (logo_url() !== ''): ?><img src="<?= e(logo_url()) ?>" alt="<?= e($company) ?>" class="auth-logo"><?php else: ?><?php if (setting('company.icon')): ?><img src="<?= e(\App\Services\AppIcon::url(180)) ?>" alt="" class="auth-icon"><?php endif ?><div class="auth-company"><?= e($company) ?></div><?php endif ?>
        </div>
        <?= App\Core\View::partial('partials/flash') ?>
        <?= $content ?>
        <div class="auth-ver">Sürüm <?= e(APP_VERSION) ?></div>
    </div>
</main>
<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
