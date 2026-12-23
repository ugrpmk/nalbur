<?php
// Yaklaşan toptancı ödemeleri listesi. Değişken: $upcoming, isteğe bağlı $limit
$list = isset($limit) ? array_slice($upcoming, 0, $limit) : $upcoming;
$kindIcon = ['purchase' => 'cart-plus', 'cheque' => 'receipt', 'note' => 'file-earmark-text'];
?>
<?php if (!$list): ?>
    <div class="card-body small text-secondary">Yaklaşan ödeme yok.</div>
<?php else: ?>
    <div class="list-group list-group-flush">
        <?php foreach ($list as $u): ?>
            <a href="<?= $u['kind'] === 'purchase' || !can('cheques.view') ? '/toptancilar/' . $u['supplier_id'] : '/cekler/' . $u['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2">
                <?= icon($kindIcon[$u['kind']] ?? 'cash', 'text-secondary') ?>
                <span class="flex-grow-1 min-w-0">
                    <span class="d-block text-truncate"><?= e($u['supplier']) ?></span>
                    <small class="d-block <?= $u['days'] < 0 ? 'text-danger' : ($u['days'] <= 3 ? 'text-warning-emphasis' : 'text-secondary') ?>">
                        <?= e(date_tr($u['date'])) ?> ·
                        <?= $u['days'] < 0 ? abs($u['days']) . ' gün geçti' : ($u['days'] === 0 ? 'bugün' : $u['days'] . ' gün sonra') ?>
                        · <?= e($u['label']) ?>
                    </small>
                </span>
                <strong class="font-tabular text-nowrap"><?= e(money($u['amount'])) ?></strong>
            </a>
        <?php endforeach ?>
    </div>
<?php endif ?>
