<?php
use App\Core\View;

$isNew = empty($s['id']);
$f = fn (string $name, string $label, array $o = []) => View::partial('partials/field', $o + ['name' => $name, 'label' => $label, 'value' => $s[$name] ?? '']);
?>
<form method="post" action="<?= $isNew ? '/toptancilar' : '/toptancilar/' . (int) $s['id'] ?>" class="form-narrow" data-loading>
    <?= csrf_field() ?>
    <div class="card mb-3">
        <div class="card-header">Toptancı bilgileri</div>
        <div class="card-body">
            <?= $f('name', 'Firma adı', ['required' => true, 'attrs' => 'maxlength="150" autofocus autocomplete="off"']) ?>
            <div class="row">
                <?= $f('contact_person', 'Yetkili / plasiyer', ['col' => 'col-sm-6 mb-3', 'attrs' => 'maxlength="100"']) ?>
                <?= $f('phone', 'Telefon', ['col' => 'col-sm-6 mb-3', 'type' => 'tel', 'attrs' => 'inputmode="tel"']) ?>
            </div>
            <div class="row">
                <?= $f('phone2', 'Diğer telefon', ['col' => 'col-sm-6 mb-3', 'type' => 'tel', 'attrs' => 'inputmode="tel"']) ?>
                <?= $f('email', 'E-posta', ['col' => 'col-sm-6 mb-3', 'type' => 'email']) ?>
            </div>
            <?= $f('address', 'Adres', ['type' => 'textarea', 'rows' => 2]) ?>
            <?= $f('notes', 'Not', ['type' => 'textarea', 'rows' => 2]) ?>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">Ödeme bilgileri</div>
        <div class="card-body">
            <div class="row">
                <?= $f('payment_days', 'Vade (gün)', ['col' => 'col-sm-6 mb-3', 'type' => 'number', 'attrs' => 'min="0" max="365" placeholder="Örn: 30"',
                    'help' => 'Alışta vade yazılmazsa bu kadar gün sonrası vade kabul edilir.']) ?>
                <?php if ($isNew): ?>
                    <?= View::partial('partials/field', ['name' => 'opening_balance', 'label' => 'Devreden borcumuz (TL)', 'value' => '', 'col' => 'col-sm-6 mb-3',
                        'attrs' => 'inputmode="decimal" placeholder="0,00"', 'help' => 'Toptancının bizden alacağı varsa yazın; bizim alacağımız varsa eksi (-) ile.']) ?>
                <?php endif ?>
            </div>
            <?= $f('iban', 'IBAN', ['attrs' => 'data-iban maxlength="40" placeholder="TR.."', 'value' => $s['iban'] ? format_iban($s['iban']) : '']) ?>
            <?= $f('iban_holder', 'Hesap sahibi', ['attrs' => 'maxlength="150"']) ?>
            <div class="row">
                <?= $f('tax_office', 'Vergi dairesi', ['col' => 'col-sm-6 mb-3']) ?>
                <?= $f('tax_number', 'Vergi no', ['col' => 'col-sm-6 mb-3', 'attrs' => 'inputmode="numeric" maxlength="11"']) ?>
            </div>
        </div>
    </div>

    <?php if (!$isNew): ?>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" id="is_active" <?= $s['is_active'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">Aktif toptancı</label>
        </div>
    <?php endif ?>

    <div class="form-actions">
        <button class="btn btn-dark btn-lg"><?= $isNew ? 'Toptancıyı kaydet' : 'Kaydet' ?></button>
        <a href="<?= $isNew ? '/toptancilar' : '/toptancilar/' . (int) $s['id'] ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<?php if (!$isNew): ?>
    <form method="post" action="/toptancilar/<?= (int) $s['id'] ?>/sil" class="form-narrow mt-4" data-confirm="Toptancı silinsin mi? Hareketi olan toptancı silinemez.">
        <?= csrf_field() ?>
        <button class="btn btn-sm btn-outline-danger"><?= icon('trash') ?> Toptancıyı sil</button>
    </form>
<?php endif ?>
