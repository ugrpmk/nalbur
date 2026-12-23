<div class="empty-state">
    <?= icon('shield-lock', 'empty-icon') ?>
    <h2>Yetkiniz yok</h2>
    <p><?= e($message ?? 'Bu sayfayı görüntüleme yetkiniz bulunmuyor.') ?> Gerekirse yöneticiden yetki isteyin.</p>
    <a href="/" class="btn btn-dark">Ana sayfaya dön</a>
</div>
