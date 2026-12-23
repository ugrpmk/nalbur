<?php
use App\Core\Upload;
use App\Services\Cheques;

$in = $c['direction'] === 'received';
$open = in_array($c['status'], Cheques::OPEN, true);
$days = (int) floor((strtotime($c['due_date']) - strtotime(date('Y-m-d'))) / 86400);
$actions = Cheques::ACTIONS[$c['direction']][$c['status']] ?? [];
$kindLower = $c['kind'] === 'cheque' ? 'çek' : 'senet';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <section class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-start gap-3">
                    <span class="dir-icon lg <?= $in ? 'in' : 'out' ?>"><?= icon($in ? 'arrow-down-left' : 'arrow-up-right') ?></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="small text-secondary"><?= $in ? 'Alınan' : 'Verilen' ?> <?= e($kindLower) ?></div>
                        <div class="fs-3 fw-semibold font-tabular"><?= e(money($c['amount'])) ?></div>
                        <span class="badge <?= Cheques::BADGES[$c['status']] ?>"><?= e(Cheques::STATUSES[$c['status']]) ?></span>
                        <?php if ($open): ?>
                            <span class="small ms-1 <?= $days < 0 ? 'text-danger' : ($days <= 3 ? 'text-warning-emphasis' : 'text-secondary') ?>">
                                <?= $days < 0 ? 'Vadesi ' . abs($days) . ' gün geçti' : ($days === 0 ? 'Vadesi bugün' : 'Vadeye ' . $days . ' gün') ?>
                            </span>
                        <?php endif ?>
                    </div>
                </div>
                <dl class="calc-table mt-3 mb-0">
                    <dt>Vade</dt><dd><strong><?= e(date_tr($c['due_date'])) ?></strong></dd>
                    <?php if ($c['number']): ?><dt><?= $c['kind'] === 'cheque' ? 'Çek no' : 'Senet no' ?></dt><dd><?= e($c['number']) ?></dd><?php endif ?>
                    <?php if ($c['bank_name']): ?><dt>Banka</dt><dd><?= e($c['bank_name']) ?><?= $c['branch'] ? ' · ' . e($c['branch']) : '' ?></dd><?php endif ?>
                    <?php if ($c['drawer']): ?><dt><?= $c['kind'] === 'cheque' ? 'Keşideci' : 'Borçlu' ?></dt><dd><?= e($c['drawer']) ?></dd><?php endif ?>
                    <?php if ($in): ?>
                        <dt>Alındığı</dt>
                        <dd><?php if ($c['customer_id']): ?><a href="/musteriler/<?= (int) $c['customer_id'] ?>"><?= e($c['customer_name']) ?></a><?php else: ?>—<?php endif ?> · <?= e(date_tr($c['issue_date'])) ?></dd>
                        <?php if ($c['endorsed_supplier_id']): ?>
                            <dt>Ciro edilen</dt>
                            <dd><?php if (can('suppliers.view')): ?><a href="/toptancilar/<?= (int) $c['endorsed_supplier_id'] ?>"><?= e($c['endorsed_name']) ?></a><?php else: ?><?= e($c['endorsed_name']) ?><?php endif ?></dd>
                        <?php endif ?>
                    <?php else: ?>
                        <dt>Verildiği</dt>
                        <dd><?php if ($c['supplier_id']): ?><?php if (can('suppliers.view')): ?><a href="/toptancilar/<?= (int) $c['supplier_id'] ?>"><?= e($c['supplier_name']) ?></a><?php else: ?><?= e($c['supplier_name']) ?><?php endif ?><?php else: ?>—<?php endif ?> · <?= e(date_tr($c['issue_date'])) ?></dd>
                        <?php if ($bank): ?><dt>Hesabımız</dt><dd><?= e($bank['bank_name']) ?></dd><?php endif ?>
                    <?php endif ?>
                    <?php if ($c['notes']): ?><dt>Not</dt><dd><?= nl2br(e($c['notes'])) ?></dd><?php endif ?>
                    <dt>Kaydeden</dt><dd><?= e((string) $creator) ?> · <?= e(date_tr($c['created_at'], true)) ?></dd>
                </dl>
                <?php if ($c['customer_transaction_id'] || $c['supplier_transaction_id']): ?>
                    <div class="small mt-3">
                        <?php if ($c['customer_transaction_id']): ?><a href="/hareket/<?= (int) $c['customer_transaction_id'] ?>"><?= icon('journal-text') ?> Müşteri hesabındaki tahsilat kaydı</a><?php endif ?>
                        <?php if ($c['supplier_transaction_id'] && can('suppliers.view')): ?><a href="/toptanci-hareket/<?= (int) $c['supplier_transaction_id'] ?>"><?= icon('journal-text') ?> Toptancı hesabındaki ödeme kaydı</a><?php endif ?>
                    </div>
                <?php endif ?>
            </div>
        </section>

        <?php if ($c['photo']): ?>
            <section class="card mb-3">
                <div class="card-header">Fotoğraf</div>
                <a href="<?= e(Upload::url($c['photo'])) ?>" target="_blank" class="cheque-photo"><img src="<?= e(Upload::url($c['photo'])) ?>" alt="<?= e(Cheques::label($c)) ?>"></a>
            </section>
        <?php endif ?>
    </div>

    <div class="col-lg-5">
        <?php if (can('cheques.manage') && $actions): ?>
            <section class="card mb-3">
                <div class="card-header">İşlem</div>
                <div class="card-body">
                    <form method="post" action="/cekler/<?= (int) $c['id'] ?>/durum" id="status-form" data-loading="Kaydediliyor...">
                        <?= csrf_field() ?>
                        <div class="d-grid gap-2 mb-3">
                            <?php foreach ($actions as $to => $label): ?>
                                <input type="radio" class="btn-check" name="status" id="st-<?= $to ?>" value="<?= $to ?>" required>
                                <label class="btn btn-outline-<?= $to === 'bounced' ? 'danger' : 'dark' ?> text-start" for="st-<?= $to ?>"><?= e($label) ?></label>
                            <?php endforeach ?>
                        </div>
                        <div class="status-extra d-none" data-for="endorsed">
                            <label class="form-label" for="supplier_id">Ciro edilecek toptancı</label>
                            <select class="form-select mb-2" id="supplier_id" name="supplier_id">
                                <option value="">Seçin</option>
                                <?php foreach ($suppliers as $s): ?>
                                    <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
                                <?php endforeach ?>
                            </select>
                            <div class="form-text mb-2">Toptancının hesabına <?= e(money($c['amount'])) ?> ödeme olarak işlenir.</div>
                        </div>
                        <div class="status-extra d-none" data-for="bounced returned cancelled">
                            <div class="alert alert-warning small py-2">
                                <?php if ($in): ?>
                                    <?= $c['customer_id'] ? 'Tutar müşterinin borcuna geri eklenir.' : 'Bu ' . $kindLower . ' bir müşteriye bağlı değil.' ?>
                                    <?= $c['status'] === 'endorsed' ? ' Ciro edilen toptancıya borcumuz da geri yazılır.' : '' ?>
                                <?php else: ?>
                                    <?= $c['supplier_id'] ? 'Toptancıya borcumuz geri yazılır.' : 'Bu ' . $kindLower . ' bir toptancıya bağlı değil.' ?>
                                <?php endif ?>
                            </div>
                        </div>
                        <div class="row g-2">
                            <div class="col-6">
                                <label class="form-label" for="event_date">Tarih</label>
                                <input type="date" class="form-control" id="event_date" name="event_date" value="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="note">Not</label>
                                <input class="form-control" id="note" name="note" maxlength="500" placeholder="İsteğe bağlı">
                            </div>
                        </div>
                        <button class="btn btn-dark w-100 mt-3">Kaydet</button>
                    </form>
                </div>
            </section>
        <?php endif ?>

        <section class="card mb-3">
            <div class="card-header">Geçmiş</div>
            <ol class="timeline list-unstyled mb-0">
                <?php foreach ($events as $i => $ev): ?>
                    <li>
                        <span class="badge <?= Cheques::BADGES[$ev['status']] ?? 'text-bg-light' ?>"><?= e(Cheques::STATUSES[$ev['status']] ?? $ev['status']) ?></span>
                        <span class="small"><?= e(date_tr($ev['event_date'])) ?></span>
                        <?php if ($ev['note']): ?><div class="small"><?= e($ev['note']) ?></div><?php endif ?>
                        <div class="small text-secondary"><?= e((string) $ev['user_name']) ?></div>
                    </li>
                <?php endforeach ?>
            </ol>
            <?php if (can('cheques.manage') && count($events) > 1): ?>
                <div class="card-footer">
                    <form method="post" action="/cekler/<?= (int) $c['id'] ?>/geri-al" data-confirm="Son işlem (<?= e(Cheques::STATUSES[$c['status']]) ?>) ve cari hesaplara etkisi geri alınsın mı?">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-light"><?= icon('arrow-counterclockwise') ?> Son işlemi geri al</button>
                    </form>
                </div>
            <?php endif ?>
        </section>
    </div>
</div>

<div class="form-actions">
    <?php if (can('cheques.manage')): ?>
        <a href="/cekler/<?= (int) $c['id'] ?>/duzenle" class="btn btn-dark btn-lg"><?= icon('pencil') ?> Düzenle</a>
    <?php endif ?>
    <a href="/cekler?ay=<?= e(substr($c['due_date'], 0, 7)) ?>" class="btn btn-light btn-lg"><?= icon('calendar3') ?> Takvim</a>
    <?php if (can('cheques.manage') && !$locked): ?>
        <form method="post" action="/cekler/<?= (int) $c['id'] ?>/sil" class="ms-auto">
            <?= csrf_field() ?>
            <button class="btn btn-link text-danger" data-confirm="Bu <?= e($kindLower) ?> silinsin mi?<?= $c['customer_transaction_id'] || $c['supplier_transaction_id'] ? ' Cari hesaptaki bağlı kayıt da silinir.' : '' ?>">Sil</button>
        </form>
    <?php endif ?>
</div>

<script>
(() => {
    const form = document.getElementById('status-form');
    if (!form) return;
    const sel = document.getElementById('supplier_id');
    const apply = () => {
        const v = form.querySelector('[name=status]:checked')?.value;
        form.querySelectorAll('.status-extra').forEach((el) => el.classList.toggle('d-none', !el.dataset.for.split(' ').includes(v)));
        if (sel) sel.required = v === 'endorsed';
    };
    form.querySelectorAll('[name=status]').forEach((r) => r.addEventListener('change', apply));
})();
</script>
