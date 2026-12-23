<?php
use App\Core\View;
use App\Services\SupplierLedger;

$isNew = empty($t['id']);
$errors = $_SESSION['_errors'] ?? [];
$amount = old('amount', $isNew ? '' : number_format((float) $t['credit'], 2, ',', '.'));
$method = old('payment_method', $t['payment_method'] ?: 'transfer');
$icons = ['cash' => 'cash', 'card' => 'credit-card', 'transfer' => 'bank', 'cheque' => 'receipt', 'note' => 'file-earmark-text', 'other' => 'three-dots'];
$bankId = (int) old('bank_account_id', $t['bank_account_id'] ?? 0);
?>
<form method="post" action="<?= $isNew ? '/toptancilar/' . (int) $s['id'] . '/odeme' : '/odeme/' . (int) $t['id'] ?>" class="form-narrow" data-loading="Kaydediliyor..." id="pay-form">
    <?= csrf_field() ?>
    <a href="/toptancilar/<?= (int) $s['id'] ?>" class="customer-pick mb-3 text-decoration-none">
        <span class="avatar-sm"><?= icon('truck') ?></span>
        <span class="info">
            <strong><?= e($s['name']) ?></strong>
            <small>Borcumuz: <?= e(money($balance)) ?><?= $aging['overdue'] > 0 ? ' · vadesi geçen ' . e(money($aging['overdue'])) : '' ?></small>
        </span>
    </a>

    <div class="card mb-3">
        <div class="card-body">
            <label class="form-label" for="amount">Ödenen tutar (TL) <span class="text-danger">*</span></label>
            <div class="d-flex gap-2">
                <input class="form-control form-control-lg money-input<?= isset($errors['amount']) ? ' is-invalid' : '' ?>" id="amount" name="amount" value="<?= e($amount) ?>"
                       inputmode="decimal" placeholder="0,00" required autofocus>
                <?php if ($isNew && $aging['overdue'] > 0): ?>
                    <button type="button" class="btn btn-light text-nowrap" data-fill="<?= e(number_format($aging['overdue'], 2, ',', '.')) ?>">Vadesi geçen</button>
                <?php endif ?>
                <?php if ($isNew && $balance > 0): ?>
                    <button type="button" class="btn btn-light text-nowrap" data-fill="<?= e(number_format($balance, 2, ',', '.')) ?>">Tamamı</button>
                <?php endif ?>
            </div>

            <label class="form-label mt-3">Ödeme şekli</label>
            <div class="method-grid">
                <?php foreach (SupplierLedger::METHODS as $k => $l): ?>
                    <input type="radio" class="btn-check" name="payment_method" id="pm-<?= $k ?>" value="<?= $k ?>" <?= $method === $k ? 'checked' : '' ?>>
                    <label class="btn btn-outline-dark" for="pm-<?= $k ?>"><?= icon($icons[$k]) ?> <?= e($l) ?></label>
                <?php endforeach ?>
            </div>

            <div class="method-extra mt-3" data-for="transfer cheque">
                <label class="form-label" for="bank_account_id">Hangi hesabımızdan</label>
                <select class="form-select" id="bank_account_id" name="bank_account_id">
                    <option value="">Belirtilmedi</option>
                    <?php foreach ($banks as $b): ?>
                        <option value="<?= (int) $b['id'] ?>" <?= $bankId === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['bank_name']) ?> · <?= e(substr(normalize_iban($b['iban']), -4)) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="method-extra mt-3" data-for="card">
                <label class="form-label" for="card_name">Kart</label>
                <input class="form-control" id="card_name" name="card_name" value="<?= e(old('card_name', $t['card_name'] ?? '')) ?>" list="card-list" maxlength="100" placeholder="Örn: İş Bankası Maximum">
                <datalist id="card-list"><?php foreach ($cards as $c): ?><option value="<?= e($c['card_name']) ?>"><?php endforeach ?></datalist>
            </div>
            <div class="method-extra mt-3" data-for="cheque note">
                <div class="row g-2">
                    <div class="col-sm-4">
                        <label class="form-label" for="doc_due_date">Vade tarihi <span class="text-danger">*</span></label>
                        <input type="date" class="form-control<?= isset($errors['doc_due_date']) ? ' is-invalid' : '' ?>" id="doc_due_date" name="doc_due_date" value="<?= e(old('doc_due_date', $t['doc_due_date'] ?? '')) ?>">
                    </div>
                    <div class="col-sm-4">
                        <label class="form-label" for="doc_number"><span class="lbl-cheque">Çek no</span><span class="lbl-note">Senet no</span></label>
                        <input class="form-control" id="doc_number" name="doc_number" value="<?= e(old('doc_number', $t['doc_number'] ?? '')) ?>" maxlength="50">
                    </div>
                    <div class="col-sm-4" data-only="cheque">
                        <label class="form-label" for="doc_bank">Çek bankası</label>
                        <input class="form-control" id="doc_bank" name="doc_bank" value="<?= e(old('doc_bank', $t['doc_bank'] ?? '')) ?>" maxlength="100">
                    </div>
                </div>
                <?php if (!empty($chequeLocked)): ?>
                    <div class="alert alert-warning small py-2 mt-2 mb-0">Bu <?= $cheque['kind'] === 'cheque' ? 'çek' : 'senet' ?> "<?= e(\App\Services\Cheques::STATUSES[$cheque['status']]) ?>" durumunda; tutarı değiştirilemez.</div>
                <?php endif ?>
                <div class="form-text">Verilen çek/senet listesine eklenir; vadesi takvimde ve ana sayfada hatırlatılır.<?php if (!empty($cheque)): ?> <a href="/cekler/<?= (int) $cheque['id'] ?>">Çek/senet kartı</a><?php endif ?></div>
                <?php if ($isNew && !empty($portfolio) && can('cheques.manage')): ?>
                    <div class="form-text">Müşteriden aldığınız çeki vermek için: <a href="/cekler?yon=alinan&amp;durum=portfolio">portföydeki <?= (int) $portfolio ?> çek/senetten birini ciro edin</a>.</div>
                <?php endif ?>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="trans_date">Ödeme tarihi</label>
                <input type="date" class="form-control" id="trans_date" name="trans_date" value="<?= e(old('trans_date', $t['trans_date'])) ?>">
            </div>
            <?= View::partial('partials/field', ['name' => 'description', 'label' => 'Açıklama', 'value' => $t['description'] ?? '', 'col' => 'mb-0', 'attrs' => 'maxlength="500"']) ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-dark btn-lg"><?= $isNew ? 'Ödemeyi kaydet' : 'Kaydet' ?></button>
        <a href="/toptancilar/<?= (int) $s['id'] ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<?php if (!$isNew): ?>
    <form method="post" action="/toptanci-hareket/<?= (int) $t['id'] ?>/sil" class="form-narrow mt-4" data-confirm="Bu ödeme kaydı silinsin mi? Toptancıya borcumuz tekrar artar.">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-danger"><?= icon('trash') ?> Kaydı sil</button>
    </form>
<?php endif ?>

<script>
(() => {
    const form = document.getElementById('pay-form');
    const apply = () => {
        const m = form.querySelector('[name=payment_method]:checked')?.value;
        form.querySelectorAll('.method-extra').forEach((el) => el.classList.toggle('d-none', !el.dataset.for.split(' ').includes(m)));
        form.querySelectorAll('[data-only]').forEach((el) => el.classList.toggle('d-none', el.dataset.only !== m));
        form.querySelectorAll('.lbl-cheque').forEach((el) => el.classList.toggle('d-none', m !== 'cheque'));
        form.querySelectorAll('.lbl-note').forEach((el) => el.classList.toggle('d-none', m !== 'note'));
    };
    form.querySelectorAll('[name=payment_method]').forEach((r) => r.addEventListener('change', apply));
    form.querySelectorAll('[data-fill]').forEach((b) => b.addEventListener('click', () => {
        form.amount.value = b.dataset.fill;
        form.amount.focus();
    }));
    apply();
})();
</script>
