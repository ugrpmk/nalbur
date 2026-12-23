<div class="empty-state">
    <?= icon('signpost-split', 'empty-icon') ?>
    <h2>Sayfa bulunamadı</h2>
    <p><?= e($message ?? 'Aradığınız sayfa taşınmış veya hiç olmamış olabilir.') ?></p>
    <a href="/" class="btn btn-dark">Ana sayfaya dön</a>
</div>
