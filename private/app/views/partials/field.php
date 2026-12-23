<?php
/**
 * Form alanı. Değişkenler: $name, $label, $value, $type='text', $help, $required, $attrs, $col
 */
$type ??= 'text';
$errors = $_SESSION['_errors'] ?? [];
$err = $errors[$name] ?? null;
$val = old($name, $value ?? '');
$id = 'f_' . preg_replace('/\W/', '_', $name);
?>
<div class="<?= e($col ?? 'mb-3') ?>">
    <label for="<?= e($id) ?>" class="form-label"><?= e($label) ?><?= !empty($required) ? ' <span class="text-danger">*</span>' : '' ?></label>
    <?php if ($type === 'textarea'): ?>
        <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" class="form-control<?= $err ? ' is-invalid' : '' ?>" rows="<?= (int) ($rows ?? 3) ?>" <?= $attrs ?? '' ?>><?= e($val) ?></textarea>
    <?php else: ?>
        <input id="<?= e($id) ?>" type="<?= e($type) ?>" name="<?= e($name) ?>" value="<?= $type === 'password' ? '' : e($val) ?>"
               class="form-control<?= $err ? ' is-invalid' : '' ?>" <?= !empty($required) ? 'required' : '' ?> <?= $attrs ?? '' ?>>
    <?php endif ?>
    <?php if ($err): ?><div class="invalid-feedback"><?= e($err) ?></div><?php endif ?>
    <?php if (!empty($help)): ?><div class="form-text"><?= e($help) ?></div><?php endif ?>
</div>
