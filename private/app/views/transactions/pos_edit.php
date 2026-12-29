<form method="post" action="/veresiye/<?= (int) $t['id'] ?>" class="form-narrow" data-loading="Kaydediliyor...">
    <?= csrf_field() ?>
    <div class="alert alert-info small">
        Bu veresiye <strong><?= e($sale['sale_no']) ?></strong> numaralı satış fişinden geldi. Burada vade ve açıklama değiştirilir.
        Ürün ya da tutar için satış fişini iptal edin veya iade alın.
        <?php if (can('sales.history') || can('sales.return')): ?><a href="/satislar/<?= (int) $sale['id'] ?>">Satış fişini aç</a><?php endif ?>
    </div>
    <div class="card mb-3">
        <div class="card-body">
            <div class="d-flex justify-content-between mb-3"><strong><?= e($customer['name']) ?></strong><strong class="font-tabular"><?= e(money($t['debit'])) ?></strong></div>
            <label class="form-label" for="due_date">Vade</label>
            <input type="date" class="form-control mb-3" id="due_date" name="due_date" value="<?= e((string) $t['due_date']) ?>">
            <label class="form-label" for="description">Açıklama</label>
            <input class="form-control" id="description" name="description" maxlength="500" value="<?= e((string) $t['description']) ?>">
        </div>
    </div>
    <div class="form-actions">
        <a href="/hareket/<?= (int) $t['id'] ?>" class="btn btn-light btn-lg">Vazgeç</a>
        <button class="btn btn-dark btn-lg ms-auto">Kaydet</button>
    </div>
</form>
