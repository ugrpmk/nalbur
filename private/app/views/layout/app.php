<?php
use App\Core\Upload;

$menu = require APP_PATH . '/config/menu.php';
$current = rtrim(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/', '/') ?: '/';
// Yalnız en uygun tek menü öğesi seçili görünür: tam eşleşme ya da en uzun "üst yol" eşleşmesi
// (/cekler/yeni → "Çek / Senet Ekle"; /satislar → "Satışlar", /satis değil)
$activeUrl = null;
foreach ($menu as $group) {
    foreach ($group['items'] as $i) {
        $u = rtrim(strtok($i['url'], '?'), '/') ?: '/';
        $match = $current === $u || ($u !== '/' && str_starts_with($current, $u . '/'));
        if ($match && ($activeUrl === null || strlen($u) > strlen($activeUrl))) {
            $activeUrl = $u;
        }
    }
}
$isActive = fn (string $url): bool => (rtrim(strtok($url, '?'), '/') ?: '/') === $activeUrl;
$visible = [];
$mobileItems = [];
foreach ($menu as $group) {
    $items = array_filter($group['items'], fn ($i) => (empty($i['can']) || can($i['can'])) && (empty($i['setting']) || setting($i['setting']) === '1'));
    if ($items) {
        $visible[] = ['title' => $group['title'] ?? null, 'items' => $items];
        foreach ($items as $i) {
            if (!empty($i['mobile'])) {
                $mobileItems[] = $i;
            }
        }
    }
}
$mobileItems = array_slice($mobileItems, 0, 4);
$company = (string) setting('company.name');
$logo = (string) setting('company.logo');
$u = user();
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#26282c">
    <meta name="csrf-token" content="<?= e(App\Core\Csrf::token()) ?>">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="<?= e($company) ?>">
    <title><?= e($title ?? '') ?> · <?= e($company) ?></title>
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="<?= e(\App\Services\AppIcon::url(32)) ?>" sizes="32x32">
    <link rel="icon" href="<?= e(\App\Services\AppIcon::url(192)) ?>" sizes="192x192">
    <link rel="apple-touch-icon" href="<?= e(\App\Services\AppIcon::url(180)) ?>">
    <link rel="stylesheet" href="<?= asset('vendor/bootstrap/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body>
<div class="app">
    <aside class="sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="sidebar" aria-label="Ana menü">
        <div class="sidebar-brand">
            <a href="/" class="brand-link">
                <?php if (setting('company.icon')): ?>
                    <img src="<?= e(\App\Services\AppIcon::url(180)) ?>" alt="" class="brand-icon">
                <?php else: ?>
                    <span class="brand-initial" aria-hidden="true"><?php $ini = mb_substr(trim($company) ?: 'B', 0, 1); echo e($ini === 'i' ? 'İ' : mb_strtoupper($ini)); ?></span>
                <?php endif ?>
                <span class="brand-text"><span class="brand-name"><?= e($company) ?></span><small class="brand-ver">v<?= e(APP_VERSION) ?></small></span>
            </a>
            <button type="button" class="btn-close btn-close-white d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#sidebar" aria-label="Kapat"></button>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($visible as $group): ?>
                <?php if ($group['title']): ?><div class="nav-title"><?= e($group['title']) ?></div><?php endif ?>
                <?php foreach ($group['items'] as $item): ?>
                    <a href="<?= e($item['url']) ?>" class="nav-item<?= $isActive($item['url']) ? ' active' : '' ?>">
                        <?= icon($item['icon']) ?><span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach ?>
            <?php endforeach ?>
        </nav>
        <div class="sidebar-user">
            <a href="/profil" class="user-link">
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($u['name'], 0, 1))) ?></span>
                <span class="user-meta">
                    <strong><?= e($u['name']) ?></strong>
                    <small><?= $u['role'] === 'admin' ? 'Yönetici' : 'Personel' ?></small>
                </span>
            </a>
            <form method="post" action="/cikis">
                <?= csrf_field() ?>
                <button class="btn btn-icon" title="Çıkış yap" aria-label="Çıkış yap"><?= icon('box-arrow-right') ?></button>
            </form>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Menüyü aç"><?= icon('list') ?></button>
            <h1 class="page-title"><?= e($title ?? '') ?></h1>
            <div class="topbar-actions"><?= $actions ?? '' ?></div>
            <?php
            try {
                $unread = App\Services\Notifier::unreadCount($u);
            } catch (Throwable) {
                $unread = 0;
            }
            ?>
            <a href="/bildirimler" class="btn btn-icon notif-bell<?= $current === '/bildirimler' ? ' active' : '' ?>" aria-label="Bildirimler<?= $unread ? ' (' . $unread . ' yeni)' : '' ?>">
                <?= icon('bell') ?><?php if ($unread): ?><span class="notif-count"><?= $unread > 9 ? '9+' : $unread ?></span><?php endif ?>
            </a>
        </header>

        <main class="content">
            <?= App\Core\View::partial('partials/flash') ?>
            <?= $content ?>
        </main>
    </div>
</div>

<nav class="bottom-nav d-lg-none" aria-label="Hızlı menü">
    <?php foreach ($mobileItems as $item): ?>
        <a href="<?= e($item['url']) ?>" class="<?= $isActive($item['url']) ? 'active' : '' ?>">
            <?= icon($item['icon']) ?><span><?= e($item['label']) ?></span>
        </a>
    <?php endforeach ?>
    <button type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar">
        <?= icon('grid') ?><span>Menü</span>
    </button>
</nav>

<script src="<?= asset('vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
