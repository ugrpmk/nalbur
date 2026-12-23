<?php
use App\Core\View;

$errors = $_SESSION['_errors'] ?? [];
$item = $editing ?? [];
$val = function (string $key, array $f) use ($item) {
    return old($key, $item[$key] ?? ($f['default'] ?? ''));
};
$display = function (string $key, array $f, array $row): string {
    $v = $row[$key];
    return match ($f['type']) {
        'bool' => $v ? icon('check-lg', 'text-success') : '<span class="text-secondary">—</span>',
        'decimal' => e(rtrim(rtrim(number_format((float) $v, 2, ',', '.'), '0'), ',')),
        'iban' => '<span class="font-monospace small">' . e(format_iban((string) $v)) . '</span>',
        'select' => e($f['options'][$v] ?? $v),
        default => e($v),
    };
};
$tableFields = array_filter($def['fields'], fn ($f, $k) => $k !== 'sort_order', ARRAY_FILTER_USE_BOTH);
?>
<?= View::partial('settings/_tabs', ['tab' => $tab]) ?>

<div class="row g-3">
    <div class="col-lg-8 order-2 order-lg-1">
        <div class="card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                    <tr>
                        <?php foreach ($tableFields as $f): ?><th><?= e($f['label']) ?></th><?php endforeach ?>
                        <th class="text-end"></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr class="<?= isset($row['is_active']) && !$row['is_active'] ? 'text-secondary' : '' ?>">
                            <?php foreach ($tableFields as $key => $f): ?>
                                <td><?= $display($key, $f, $row) ?></td>
                            <?php endforeach ?>
                            <td class="text-end text-nowrap">
                                <a href="?duzenle=<?= (int) $row['id'] ?>" class="btn btn-sm btn-light" title="Düzenle"><?= icon('pencil') ?></a>
                                <form method="post" action="/ayarlar/liste/<?= e($type) ?>/<?= (int) $row['id'] ?>/sil" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-light text-danger" title="Sil" data-confirm="Bu kayıt silinsin mi?"><?= icon('trash') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if (!$rows): ?>
                        <tr><td colspan="<?= count($tableFields) + 1 ?>" class="text-center text-secondary py-4">Henüz kayıt yok.</td></tr>
                    <?php endif ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-4 order-1 order-lg-2">
        <form method="post" action="/ayarlar/liste/<?= e($type) ?>" class="card">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) ($item['id'] ?? 0) ?>">
            <div class="card-header"><?= $item ? 'Düzenle' : 'Yeni ' . e($def['singular']) ?></div>
            <div class="card-body">
                <?php foreach ($def['fields'] as $key => $f): ?>
                    <?php if ($f['type'] === 'bool'): ?>
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" name="<?= e($key) ?>" value="1" id="f_<?= e($key) ?>" <?= $val($key, $f) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="f_<?= e($key) ?>"><?= e($f['label']) ?></label>
                            <?php if (!empty($f['help'])): ?><div class="form-text mt-0"><?= e($f['help']) ?></div><?php endif ?>
                        </div>
                    <?php elseif ($f['type'] === 'select'): ?>
                        <div class="mb-3">
                            <label class="form-label" for="f_<?= e($key) ?>"><?= e($f['label']) ?></label>
                            <select class="form-select" name="<?= e($key) ?>" id="f_<?= e($key) ?>">
                                <?php foreach ($f['options'] as $ov => $ol): ?>
                                    <option value="<?= e($ov) ?>" <?= (string) $val($key, $f) === (string) $ov ? 'selected' : '' ?>><?= e($ol) ?></option>
                                <?php endforeach ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <div class="mb-3">
                            <label class="form-label" for="f_<?= e($key) ?>"><?= e($f['label']) ?><?= !empty($f['required']) ? ' <span class="text-danger">*</span>' : '' ?></label>
                            <?php
                            $v = $val($key, $f);
                            if ($f['type'] === 'decimal' && $v !== '') {
                                $v = str_replace('.', ',', rtrim(rtrim((string) $v, '0'), '.'));
                            } elseif ($f['type'] === 'iban' && $v !== '') {
                                $v = format_iban((string) $v);
                            }
                            ?>
                            <input class="form-control<?= isset($errors[$key]) ? ' is-invalid' : '' ?><?= $f['type'] === 'iban' ? ' font-monospace' : '' ?>"
                                   name="<?= e($key) ?>" id="f_<?= e($key) ?>" value="<?= e($v) ?>"
                                   placeholder="<?= e($f['placeholder'] ?? '') ?>"
                                   <?= in_array($f['type'], ['decimal', 'int'], true) ? 'inputmode="decimal"' : '' ?>
                                   <?= $f['type'] === 'iban' ? 'data-iban autocapitalize="characters"' : '' ?>
                                   <?= !empty($f['required']) ? 'required' : '' ?>>
                            <?php if (isset($errors[$key])): ?><div class="invalid-feedback"><?= e($errors[$key]) ?></div><?php endif ?>
                        </div>
                    <?php endif ?>
                <?php endforeach ?>
            </div>
            <div class="card-footer d-flex gap-2">
                <button class="btn btn-dark"><?= $item ? 'Güncelle' : 'Ekle' ?></button>
                <?php if ($item): ?><a href="/ayarlar/liste/<?= e($type) ?>" class="btn btn-light">Vazgeç</a><?php endif ?>
            </div>
        </form>
    </div>
</div>
