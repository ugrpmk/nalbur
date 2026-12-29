<?php
use App\Core\View;
use App\Services\Cheques;
use App\Services\Ledger;

$cheque ??= null;
$isNew = empty($t['id']);
$errors = $_SESSION['_errors'] ?? [];
$amount = old('amount', $isNew ? '' : number_format((float) $t['credit'], 2, ',', '.'));
$method = old('payment_method', $t['payment_method'] ?: 'cash');
$methods = ['cash' => 'cash', 'card' => 'credit-card', 'transfer' => 'bank', 'cheque' => 'receipt', 'note' => 'file-earmark-text', 'other' => 'three-dots'];
?>
<form method="post" action="<?= $isNew ? '/musteriler/' . (int) $c['id'] . '/tahsilat' : '/tahsilat/' . (int) $t['id'] ?>" class="form-narrow" id="pay-form" data-loading="Kaydediliyor...">
    <?= csrf_field() ?>
    <a href="/musteriler/<?= (int) $c['id'] ?>" class="customer-pick mb-3 text-decoration-none">
        <span class="avatar-sm"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
        <span class="info">
            <strong><?= e($c['name']) ?></strong>
            <small>Güncel bakiye: <span class="<?= $balance > 0 ? 'text-danger' : '' ?>"><?= e(money($balance)) ?></span></small>
        </span>
    </a>

    <div class="card mb-3">
        <div class="card-body">
            <label class="form-label" for="amount">Alınan tutar (TL) <span class="text-danger">*</span></label>
            <div class="d-flex gap-2">
                <input class="form-control form-control-lg money-input<?= isset($errors['amount']) ? ' is-invalid' : '' ?>" id="amount" name="amount" value="<?= e($amount) ?>"
                       inputmode="decimal" placeholder="0,00" required autofocus>
                <?php if ($isNew && $balance > 0): ?>
                    <button type="button" class="btn btn-light text-nowrap" onclick="document.getElementById('amount').value='<?= e(number_format($balance, 2, ',', '.')) ?>';document.getElementById('amount').focus()">Tamamı</button>
                <?php endif ?>
            </div>
            <div class="form-text" id="remain-text"></div>

            <label class="form-label mt-3">Ödeme şekli</label>
            <div class="method-grid">
                <?php foreach (Ledger::METHODS as $k => $l): ?>
                    <input type="radio" class="btn-check" name="payment_method" id="pm-<?= $k ?>" value="<?= $k ?>" <?= $method === $k ? 'checked' : '' ?>>
                    <label class="btn btn-outline-dark" for="pm-<?= $k ?>"><?= icon($methods[$k]) ?> <?= e($l) ?></label>
                <?php endforeach ?>
            </div>
            <div class="method-extra mt-3" data-for="cheque note">
                <?php if (!empty($chequeLocked)): ?>
                    <div class="alert alert-warning small py-2">Bu <?= $cheque['kind'] === 'cheque' ? 'çek' : 'senet' ?> "<?= e(Cheques::STATUSES[$cheque['status']]) ?>" durumunda; tutarı değiştirilemez.</div>
                <?php endif ?>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="doc_due_date">Vade tarihi <span class="text-danger">*</span></label>
                        <input type="date" class="form-control<?= isset($errors['doc_due_date']) ? ' is-invalid' : '' ?>" id="doc_due_date" name="doc_due_date" value="<?= e(old('doc_due_date', $cheque['due_date'] ?? '')) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="doc_number"><span class="lbl-cheque">Çek no</span><span class="lbl-note">Senet no</span></label>
                        <input class="form-control" id="doc_number" name="doc_number" value="<?= e(old('doc_number', $cheque['number'] ?? '')) ?>" maxlength="50">
                    </div>
                    <div class="col-6" data-only="cheque">
                        <label class="form-label" for="doc_bank">Banka</label>
                        <input class="form-control" id="doc_bank" name="doc_bank" value="<?= e(old('doc_bank', $cheque['bank_name'] ?? '')) ?>" maxlength="100">
                    </div>
                    <div class="col-6" data-only="cheque">
                        <label class="form-label" for="doc_branch">Şube</label>
                        <input class="form-control" id="doc_branch" name="doc_branch" value="<?= e(old('doc_branch', $cheque['branch'] ?? '')) ?>" maxlength="100">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="doc_drawer"><span class="lbl-cheque">Keşideci</span><span class="lbl-note">Borçlu</span></label>
                        <input class="form-control" id="doc_drawer" name="doc_drawer" value="<?= e(old('doc_drawer', $cheque['drawer'] ?? $c['name'])) ?>" maxlength="150">
                        <div class="form-text">Müşteri başkasının çekini verdiyse çeki yazanın adını girin.</div>
                    </div>
                </div>
                <div class="form-text">Çek/senet portföye eklenir, vadesi takvimde ve ana sayfada görünür.<?php if ($cheque): ?> <a href="/cekler/<?= (int) $cheque['id'] ?>">Çek/senet kartı</a><?php endif ?></div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="mb-3">
                <label class="form-label" for="trans_date">Tarih</label>
                <input type="date" class="form-control" id="trans_date" name="trans_date" value="<?= e(old('trans_date', $t['trans_date'])) ?>" max="<?= date('Y-m-d') ?>">
            </div>
            <?= View::partial('partials/field', ['name' => 'description', 'label' => 'Açıklama', 'value' => $t['description'] ?? '', 'col' => 'mb-0',
                'attrs' => 'maxlength="500" placeholder="İsteğe bağlı"']) ?>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-dark btn-lg"><?= $isNew ? 'Tahsilatı kaydet' : 'Kaydet' ?></button>
        <a href="/musteriler/<?= (int) $c['id'] ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<?php if (!$isNew && can('credit.edit')): ?>
    <form method="post" action="/hareket/<?= (int) $t['id'] ?>/sil" class="form-narrow mt-4" data-confirm="Bu tahsilat kaydı silinsin mi? Müşterinin borcu tekrar artar.">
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
    apply();
})();
</script>

<?php if ($isNew): ?>
<script>
(() => {
    const bal = <?= json_encode(round($balance, 2)) ?>;
    const input = document.getElementById('amount');
    const out = document.getElementById('remain-text');
    const num = (s) => { s = String(s).trim(); if (s.includes(',')) s = s.replace(/\./g, '').replace(',', '.'); else if (/^[1-9]\d{0,2}(\.\d{3})+$/.test(s)) s = s.replace(/\./g, ''); return parseFloat(s) || 0; };
    const fmt = (n) => n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TL';
    input.addEventListener('input', () => {
        const v = num(input.value);
        if (!v) { out.textContent = ''; return; }
        const r = Math.round((bal - v) * 100) / 100;
        out.textContent = r > 0 ? 'Kalan borç: ' + fmt(r) : (r < 0 ? 'Fazla ödeme: ' + fmt(-r) + ' (müşteri alacaklı olur)' : 'Hesap kapanır.');
    });
})();
</script>
<?php endif ?>
