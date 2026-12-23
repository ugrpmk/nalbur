<?php
use App\Core\Upload;
use App\Services\Cheques;

$isNew = empty($c['id']);
$errors = $_SESSION['_errors'] ?? [];
$dir = old('direction', $c['direction']);
$kind = old('kind', $c['kind']);
$amount = old('amount', $c['amount'] === '' ? '' : number_format((float) $c['amount'], 2, ',', '.'));
$inv = fn (string $k) => isset($errors[$k]) ? ' is-invalid' : '';
?>
<form method="post" action="<?= $isNew ? '/cekler' : '/cekler/' . (int) $c['id'] ?>" enctype="multipart/form-data" class="form-narrow" id="cheque-form" data-loading="Kaydediliyor...">
    <?= csrf_field() ?>

    <div class="card mb-3">
        <div class="card-body">
            <?php if ($isNew): ?>
                <div class="method-grid two mb-3">
                    <input type="radio" class="btn-check" name="direction" id="dir-r" value="received" <?= $dir === 'received' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-dark" for="dir-r"><?= icon('arrow-down-left') ?> Aldık</label>
                    <input type="radio" class="btn-check" name="direction" id="dir-i" value="issued" <?= $dir === 'issued' ? 'checked' : '' ?>>
                    <label class="btn btn-outline-dark" for="dir-i"><?= icon('arrow-up-right') ?> Verdik</label>
                </div>
            <?php else: ?>
                <input type="hidden" name="direction" value="<?= e($dir) ?>">
                <p class="small text-secondary"><?= $dir === 'received' ? 'Alınan' : 'Verilen' ?> · <?= e(Cheques::party($c)) ?></p>
            <?php endif ?>

            <div class="method-grid two mb-3">
                <input type="radio" class="btn-check" name="kind" id="k-c" value="cheque" <?= $kind === 'cheque' ? 'checked' : '' ?>>
                <label class="btn btn-outline-dark" for="k-c"><?= icon('receipt') ?> Çek</label>
                <input type="radio" class="btn-check" name="kind" id="k-n" value="note" <?= $kind === 'note' ? 'checked' : '' ?>>
                <label class="btn btn-outline-dark" for="k-n"><?= icon('file-earmark-text') ?> Senet</label>
            </div>

            <?php if ($isNew): ?>
                <div class="dir-only mb-3" data-dir="received">
                    <label class="form-label" for="customer_q">Müşteri</label>
                    <div class="position-relative">
                        <input type="hidden" name="customer_id" id="customer_id" value="<?= e(old('customer_id', $c['customer_id'] ?? '')) ?>">
                        <input class="form-control" id="customer_q" value="<?= e(old('customer_q', $c['customer_name'] ?? '')) ?>" name="customer_q" placeholder="Ad veya telefon yazın" autocomplete="off">
                        <div class="ac-list d-none" id="customer_ac"></div>
                    </div>
                    <div class="form-text">Seçerseniz müşterinin hesabına tahsilat olarak işlenir. Boş bırakılabilir.</div>
                </div>
                <div class="dir-only mb-3" data-dir="issued">
                    <label class="form-label" for="supplier_id">Toptancı</label>
                    <select class="form-select" id="supplier_id" name="supplier_id">
                        <option value="">Seçilmedi</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= (int) $s['id'] ?>" <?= (int) old('supplier_id', $c['supplier_id'] ?? 0) === (int) $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                        <?php endforeach ?>
                    </select>
                    <div class="form-text">Seçerseniz toptancının hesabına ödeme olarak işlenir.</div>
                </div>
            <?php endif ?>

            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label" for="amount">Tutar (TL) <span class="text-danger">*</span></label>
                    <input class="form-control form-control-lg money-input<?= $inv('amount') ?>" id="amount" name="amount" value="<?= e($amount) ?>" inputmode="decimal" placeholder="0,00" required <?= $locked ? 'readonly' : '' ?>>
                    <?php if ($locked): ?><div class="form-text">İşlem gördüğü için tutar değiştirilemez.</div><?php endif ?>
                </div>
                <div class="col-6">
                    <label class="form-label" for="due_date">Vade <span class="text-danger">*</span></label>
                    <input type="date" class="form-control form-control-lg<?= $inv('due_date') ?>" id="due_date" name="due_date" value="<?= e(old('due_date', $c['due_date'])) ?>" required>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-2">
                <div class="col-6">
                    <label class="form-label" for="number"><span class="lbl-cheque">Çek no</span><span class="lbl-note">Senet no</span></label>
                    <input class="form-control" id="number" name="number" value="<?= e(old('number', $c['number'])) ?>" maxlength="50">
                </div>
                <div class="col-6">
                    <label class="form-label" for="issue_date"><span class="dir-only" data-dir="received">Alındığı tarih</span><span class="dir-only" data-dir="issued">Verildiği tarih</span></label>
                    <input type="date" class="form-control" id="issue_date" name="issue_date" value="<?= e(old('issue_date', $c['issue_date'])) ?>">
                </div>
                <div class="col-6 kind-only" data-kind="cheque">
                    <label class="form-label" for="bank_name">Banka</label>
                    <input class="form-control" id="bank_name" name="bank_name" value="<?= e(old('bank_name', $c['bank_name'])) ?>" maxlength="100" list="bank-list">
                    <datalist id="bank-list"><?php foreach ($bankNames as $b): ?><option value="<?= e($b['bank_name']) ?>"><?php endforeach ?></datalist>
                </div>
                <div class="col-6 kind-only" data-kind="cheque">
                    <label class="form-label" for="branch">Şube</label>
                    <input class="form-control" id="branch" name="branch" value="<?= e(old('branch', $c['branch'])) ?>" maxlength="100">
                </div>
                <div class="col-12">
                    <label class="form-label" for="drawer"><span class="lbl-cheque">Keşideci</span><span class="lbl-note">Borçlu</span></label>
                    <input class="form-control<?= $inv('drawer') ?>" id="drawer" name="drawer" value="<?= e(old('drawer', $c['drawer'])) ?>" maxlength="150">
                    <div class="form-text dir-only" data-dir="received">Çeki yazan kişi veya firma. Müşteri seçilmezse zorunlu.</div>
                </div>
                <?php if ($banks): ?>
                    <div class="col-12 dir-only kind-only" data-dir="issued" data-kind="cheque">
                        <label class="form-label" for="bank_account_id">Hangi hesabımızın çeki</label>
                        <select class="form-select" id="bank_account_id" name="bank_account_id">
                            <option value="">Seçilmedi</option>
                            <?php foreach ($banks as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= (int) old('bank_account_id', $c['bank_account_id'] ?? 0) === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['bank_name']) ?> · <?= e(substr(normalize_iban($b['iban']), -4)) ?></option>
                            <?php endforeach ?>
                        </select>
                    </div>
                <?php endif ?>
                <div class="col-12">
                    <label class="form-label" for="notes">Not</label>
                    <textarea class="form-control" id="notes" name="notes" rows="2" maxlength="500"><?= e(old('notes', $c['notes'])) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label" for="photo">Fotoğraf</label>
                    <?php if (!$isNew && $c['photo']): ?>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <img src="<?= e(Upload::url($c['photo'])) ?>" alt="" class="thumb-sm">
                            <label class="form-check small"><input type="checkbox" class="form-check-input" name="remove_photo" value="1"> Fotoğrafı kaldır</label>
                        </div>
                    <?php endif ?>
                    <input type="file" class="form-control" id="photo" name="photo" accept="image/*" capture="environment">
                    <div class="form-text">Ön yüzün fotoğrafını çekip saklayabilirsiniz.</div>
                </div>
            </div>
        </div>
    </div>

    <div class="form-actions">
        <button class="btn btn-dark btn-lg">Kaydet</button>
        <a href="<?= $isNew ? '/cekler' : '/cekler/' . (int) $c['id'] ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<script>
(() => {
    const form = document.getElementById('cheque-form');
    const apply = () => {
        const d = form.querySelector('[name=direction]:checked')?.value || form.querySelector('[name=direction]').value;
        const k = form.querySelector('[name=kind]:checked')?.value;
        form.querySelectorAll('[data-dir],[data-kind]').forEach((el) => {
            const okD = !el.dataset.dir || el.dataset.dir === d;
            const okK = !el.dataset.kind || el.dataset.kind === k;
            el.classList.toggle('d-none', !(okD && okK));
        });
        form.querySelectorAll('.lbl-cheque').forEach((el) => el.classList.toggle('d-none', k !== 'cheque'));
        form.querySelectorAll('.lbl-note').forEach((el) => el.classList.toggle('d-none', k !== 'note'));
    };
    form.querySelectorAll('[name=direction],[name=kind]').forEach((r) => r.addEventListener('change', apply));
    apply();

    // Müşteri arama
    const q = document.getElementById('customer_q');
    if (!q) return;
    const hid = document.getElementById('customer_id');
    const list = document.getElementById('customer_ac');
    const drawer = document.getElementById('drawer');
    const fmt = (n) => n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TL';
    let timer;
    q.addEventListener('input', () => {
        hid.value = '';
        clearTimeout(timer);
        const v = q.value.trim();
        if (v.length < 2) { list.classList.add('d-none'); return; }
        timer = setTimeout(async () => {
            const r = await fetch('/api/musteri/ara?q=' + encodeURIComponent(v), { headers: { Accept: 'application/json' } });
            if (!r.ok) return;
            const data = await r.json();
            if (q.value.trim() !== v) return;
            list.innerHTML = '';
            if (!data.items.length) {
                list.innerHTML = '<div class="ac-empty">Müşteri bulunamadı</div>';
            }
            data.items.forEach((it) => {
                const b = document.createElement('button');
                b.type = 'button';
                b.className = 'ac-item';
                const name = document.createElement('span');
                name.textContent = it.name;
                const bal = document.createElement('small');
                bal.textContent = fmt(it.balance);
                b.append(name, bal);
                b.addEventListener('click', () => {
                    hid.value = it.id;
                    q.value = it.name;
                    if (!drawer.value) drawer.value = it.name;
                    list.classList.add('d-none');
                });
                list.appendChild(b);
            });
            list.classList.remove('d-none');
        }, 250);
    });
    document.addEventListener('click', (e) => { if (!list.contains(e.target) && e.target !== q) list.classList.add('d-none'); });
})();
</script>
