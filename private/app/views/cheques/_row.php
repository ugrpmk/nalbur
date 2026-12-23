<?php
// Tek çek/senet satırı. Değişken: $c, isteğe bağlı $showDate
use App\Services\Cheques;

$in = $c['direction'] === 'received';
$open = in_array($c['status'], Cheques::OPEN, true);
$days = (int) floor((strtotime($c['due_date']) - strtotime(date('Y-m-d'))) / 86400);
?>
<a href="/cekler/<?= (int) $c['id'] ?>" class="list-group-item list-group-item-action d-flex align-items-center gap-2 cheque-row<?= $open ? '' : ' is-closed' ?>">
    <span class="dir-icon <?= $in ? 'in' : 'out' ?>" title="<?= $in ? 'Alınan' : 'Verilen' ?>"><?= icon($in ? 'arrow-down-left' : 'arrow-up-right') ?></span>
    <span class="flex-grow-1 min-w-0">
        <span class="d-block text-truncate"><?= e(Cheques::party($c)) ?></span>
        <small class="d-block text-secondary text-truncate">
            <?php if (!empty($showDate)): ?>
                <span class="<?= $open && $days < 0 ? 'text-danger' : '' ?>"><?= e(date_tr($c['due_date'])) ?><?= $open ? ' · ' . ($days < 0 ? abs($days) . ' gün geçti' : ($days === 0 ? 'bugün' : $days . ' gün')) : '' ?></span> ·
            <?php endif ?>
            <?= e(Cheques::label($c)) ?>
        </small>
    </span>
    <span class="text-end">
        <strong class="d-block font-tabular text-nowrap <?= $in ? '' : 'text-danger' ?>"><?= $in ? '' : '−' ?><?= e(money($c['amount'])) ?></strong>
        <span class="badge <?= Cheques::BADGES[$c['status']] ?>"><?= e(Cheques::STATUSES[$c['status']]) ?></span>
    </span>
</a>
