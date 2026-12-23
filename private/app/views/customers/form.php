<?php
use App\Core\View;

$isNew = empty($c['id']);
$f = fn (string $name, string $label, array $o = []) => View::partial('partials/field', $o + ['name' => $name, 'label' => $label, 'value' => $c[$name] ?? '']);
$dec = fn ($v) => $v === null || $v === '' ? '' : number_format((float) $v, 2, ',', '.');
$phoneErr = $_SESSION['_errors']['phone'] ?? null;
?>
<form method="post" action="<?= $isNew ? '/musteriler' : '/musteriler/' . (int) $c['id'] ?>" class="form-narrow" data-loading>
    <?= csrf_field() ?>
    <div class="card mb-3">
        <div class="card-header">Müşteri bilgileri</div>
        <div class="card-body">
            <?= $f('name', 'Ad soyad / firma adı', ['required' => true, 'attrs' => 'maxlength="150" autofocus autocomplete="off"']) ?>
            <div class="row">
                <?= $f('phone', 'Cep telefonu', ['col' => 'col-sm-6 mb-3', 'type' => 'tel', 'attrs' => 'inputmode="tel" placeholder="05xx xxx xx xx"', 'help' => 'WhatsApp paylaşımı bu numaraya yapılır.']) ?>
                <?= $f('phone2', 'Diğer telefon', ['col' => 'col-sm-6 mb-3', 'type' => 'tel', 'attrs' => 'inputmode="tel"']) ?>
            </div>
            <?php if ($phoneErr && $isNew): ?>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="force" value="1" id="force">
                    <label class="form-check-label" for="force">Aynı numarayla yine de kaydet</label>
                </div>
            <?php endif ?>
            <?= $f('address', 'Adres', ['type' => 'textarea', 'rows' => 2]) ?>
            <?= $f('notes', 'Not', ['type' => 'textarea', 'rows' => 2, 'help' => 'Sadece içeride görünür, müşteriye gösterilmez.']) ?>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">Veresiye ayarları</div>
        <div class="card-body">
            <div class="row">
                <?= View::partial('partials/field', ['name' => 'credit_limit', 'label' => 'Borç limiti (TL)', 'value' => $dec($c['credit_limit']), 'col' => 'col-sm-6 mb-3',
                    'attrs' => 'inputmode="decimal" placeholder="Sınırsız"', 'help' => 'Aşılınca uyarı verilir, satış engellenmez.']) ?>
                <?= $f('payment_days', 'Ödeme süresi (gün)', ['col' => 'col-sm-6 mb-3', 'type' => 'number', 'attrs' => 'min="0" max="365" placeholder="' . (int) setting('notify.credit_overdue_days') . ' (genel ayar)"',
                    'help' => 'Vade yazılmayan veresiyeler bu kadar gün sonra gecikmiş sayılır.']) ?>
            </div>
            <?php if ($isNew): ?>
                <?= View::partial('partials/field', ['name' => 'opening_balance', 'label' => 'Devreden bakiye (TL)', 'value' => '', 'attrs' => 'inputmode="decimal" placeholder="0,00"',
                    'help' => 'Defterdeki eski borcu varsa yazın. Bizim ona borcumuz varsa eksi (-) ile yazın.']) ?>
            <?php endif ?>
        </div>
    </div>

    <details class="card mb-3" <?= ($c['tax_number'] ?? '') || ($c['email'] ?? '') ? 'open' : '' ?>>
        <summary class="card-header">Fatura ve e-posta bilgileri</summary>
        <div class="card-body">
            <div class="row">
                <?= $f('tax_office', 'Vergi dairesi', ['col' => 'col-sm-6 mb-3']) ?>
                <?= $f('tax_number', 'Vergi / TC kimlik no', ['col' => 'col-sm-6 mb-3', 'attrs' => 'inputmode="numeric" maxlength="11"']) ?>
            </div>
            <?= $f('email', 'E-posta', ['type' => 'email', 'attrs' => 'autocomplete="off"']) ?>
        </div>
    </details>

    <?php if (!$isNew): ?>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" <?= $c['is_active'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">Aktif müşteri <small class="text-secondary">(pasif müşteriler aramada çıkmaz, online ekstre kapanır)</small></label>
        </div>
    <?php endif ?>

    <div class="form-actions">
        <button class="btn btn-dark btn-lg"><?= $isNew ? 'Müşteriyi kaydet' : 'Kaydet' ?></button>
        <a href="<?= $isNew ? '/musteriler' : '/musteriler/' . (int) $c['id'] ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<?php if (!$isNew && can('customers.manage')): ?>
    <form method="post" action="/musteriler/<?= (int) $c['id'] ?>/sil" class="form-narrow mt-4" data-confirm="Müşteri silinsin mi? Hareketi olan müşteri silinemez.">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-danger"><?= icon('trash') ?> Müşteriyi sil</button>
    </form>
<?php endif ?>
