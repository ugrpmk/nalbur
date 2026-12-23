<?php
use App\Services\Notifier;
?>
<div class="row g-3">
    <div class="col-lg-8 order-2 order-lg-1">
        <section class="card">
            <div class="card-header">Son bildirimler</div>
            <?php if (!$items): ?>
                <div class="card-body text-secondary small">Henüz bildirim yok. Vadesi yaklaşan çek/senetler, geciken veresiyeler ve toptancı ödemeleri her gün <?= e((string) setting('notify.daily_time')) ?>'da burada görünür.</div>
            <?php else: ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($items as $n):
                        [$label, $ic] = Notifier::TYPES[$n['type']] ?? ['Bildirim', 'bell'];
                        $new = !$seen || $n['created_at'] > $seen; ?>
                        <a href="<?= e($n['url'] ?: '#') ?>" class="list-group-item list-group-item-action notif-item<?= $new ? ' is-new' : '' ?>">
                            <span class="notif-icon"><?= icon($ic) ?></span>
                            <span class="flex-grow-1 min-w-0">
                                <span class="d-flex gap-2 align-items-baseline">
                                    <strong class="flex-grow-1"><?= e($n['title']) ?></strong>
                                    <small class="text-secondary text-nowrap"><?= e(date_tr($n['created_at'], true)) ?></small>
                                </span>
                                <?php if ($n['body']): ?><span class="notif-body"><?= nl2br(e($n['body'])) ?></span><?php endif ?>
                            </span>
                        </a>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </section>
    </div>

    <div class="col-lg-4 order-1 order-lg-2">
        <section class="card mb-3" id="push-box">
            <div class="card-header">Bu cihazda bildirim</div>
            <div class="card-body">
                <?php if (!$supported): ?>
                    <p class="small text-danger mb-0">Sunucuda OpenSSL desteği eksik; tarayıcı bildirimleri gönderilemez.</p>
                <?php else: ?>
                    <p class="mb-2"><strong data-status>Kontrol ediliyor...</strong></p>
                    <div class="d-flex gap-2 flex-wrap">
                        <button type="button" class="btn btn-dark d-none" data-on><?= icon('bell') ?> Bildirimleri aç</button>
                        <button type="button" class="btn btn-light d-none" data-off><?= icon('bell-slash') ?> Kapat</button>
                    </div>
                    <p class="small text-secondary mt-2 mb-0 d-none" data-help></p>
                    <?php if (!$pushChannel): ?>
                        <p class="small text-warning-emphasis mt-2 mb-0">Tarayıcı bildirimi kanalı ayarlardan kapalı; açsanız da bildirim gelmez.</p>
                    <?php endif ?>
                <?php endif ?>
            </div>
            <?php if ($devices): ?>
                <div class="list-group list-group-flush small">
                    <?php foreach ($devices as $d): ?>
                        <div class="list-group-item d-flex align-items-center gap-2">
                            <?= icon('phone', 'text-secondary') ?>
                            <span class="flex-grow-1"><?= e($d['device'] ?: 'Cihaz') ?>
                                <span class="d-block text-secondary">Eklendi <?= e(date_tr($d['created_at'])) ?><?= $d['last_used_at'] ? ' · son bildirim ' . e(date_tr($d['last_used_at'], true)) : '' ?></span></span>
                            <form method="post" action="/bildirimler/cihaz/<?= (int) $d['id'] ?>/sil">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-link text-danger" aria-label="Kaldır" data-confirm="Bu cihaz bildirim almasın mı?"><?= icon('x-lg') ?></button>
                            </form>
                        </div>
                    <?php endforeach ?>
                </div>
                <div class="card-footer">
                    <form method="post" action="/bildirimler/deneme" data-loading="Gönderiliyor...">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-light"><?= icon('send') ?> Cihazlarıma deneme gönder</button>
                    </form>
                </div>
            <?php endif ?>
        </section>
        <?php if (can('settings.manage')): ?>
            <p class="small"><a href="/ayarlar/bildirimler"><?= icon('gear') ?> Bildirim ayarları</a> (saat, hatırlatma günleri, e-posta ve Telegram)</p>
        <?php endif ?>
    </div>
</div>
<script src="<?= asset('js/push.js') ?>"></script>
