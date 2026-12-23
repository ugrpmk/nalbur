<div class="row g-3 mb-3">
    <div class="col-4"><div class="stat"><span class="stat-label">Eklendi</span><span class="stat-value"><?= (int) $result['create'] ?></span></div></div>
    <div class="col-4"><div class="stat"><span class="stat-label">Güncellendi</span><span class="stat-value"><?= (int) $result['update'] ?></span></div></div>
    <div class="col-4"><div class="stat"><span class="stat-label">Atlandı</span><span class="stat-value <?= $result['error'] ? 'text-danger' : '' ?>"><?= (int) $result['error'] ?></span></div></div>
</div>
<?php if ($newCategories): ?><p class="text-secondary"><?= (int) $newCategories ?> yeni kategori oluşturuldu.</p><?php endif ?>
<?php if ($result['errors']): ?>
    <div class="card mb-3">
        <div class="card-header">Atlanan satırlar</div>
        <ul class="list-group list-group-flush small">
            <?php foreach (array_slice($result['errors'], 0, 200) as $err): ?><li class="list-group-item text-danger"><?= e($err) ?></li><?php endforeach ?>
        </ul>
    </div>
<?php endif ?>
<div class="form-actions">
    <a href="/urunler?sira=guncel" class="btn btn-dark btn-lg">Ürünlere git</a>
    <a href="/urunler/aktar" class="btn btn-light btn-lg">Başka dosya yükle</a>
</div>
