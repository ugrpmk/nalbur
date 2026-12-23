<div class="d-flex flex-wrap gap-2 align-items-center mb-3">
    <p class="text-secondary small mb-0 me-auto">
        Yedek; veritabanı ve yüklenen dosyaları (logo, ürün fotoğrafları) tek bir zip içinde saklar.
        Otomatik yedek: <?= setting('backup.enabled') === '1' ? 'her gün ' . e(setting('backup.time')) : 'kapalı' ?>,
        <?= (int) setting('backup.retention_days') ?> gün saklanır (en yeni 3 yedek her zaman kalır). Eskiler her gece sırayla silinir. <a href="/ayarlar/sistem">Ayarlar</a>
    </p>
    <form method="post" action="/yedekler" data-loading="Yedek alınıyor...">
        <?= csrf_field() ?>
        <button class="btn btn-dark"><?= icon('cloud-arrow-down') ?> Şimdi yedek al</button>
    </form>
</div>

<div class="card">
    <div class="list-group list-group-flush">
        <?php foreach ($backups as $b): ?>
            <div class="list-group-item d-flex align-items-center gap-3">
                <?= icon('file-earmark-zip', 'fs-4 text-secondary') ?>
                <div class="me-auto">
                    <div class="fw-medium"><?= e(date('d.m.Y H:i', $b['time'])) ?></div>
                    <div class="small text-secondary"><?= e($b['name']) ?> · <?= e(format_bytes($b['size'])) ?></div>
                </div>
                <a href="/yedekler/indir/<?= e($b['name']) ?>" class="btn btn-sm btn-light"><?= icon('download') ?> İndir</a>
                <form method="post" action="/yedekler/sil/<?= e($b['name']) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-light text-danger" data-confirm="Bu yedek kalıcı olarak silinsin mi?" title="Sil"><?= icon('trash') ?></button>
                </form>
            </div>
        <?php endforeach ?>
        <?php if (!$backups): ?>
            <div class="list-group-item text-center text-secondary py-4">Henüz yedek yok.</div>
        <?php endif ?>
    </div>
</div>

<details class="mt-3 small text-secondary">
    <summary>Yedekten geri dönme</summary>
    <ol class="mt-2">
        <li>Yedek zip dosyasını indirip açın.</li>
        <li>Hosting panelindeki phpMyAdmin'de veritabanını seçip <code>veritabani.sql</code> dosyasını "İçe aktar" ile yükleyin.</li>
        <li><code>uploads</code> klasörünü FTP ile <code>public_html/uploads</code> içine kopyalayın.</li>
    </ol>
</details>
