<?php // Ürün satırı şablonu (veresiye ve alış formu ortak). Değişkenler: $vatRates, $units ?>
<template id="line-tpl">
    <tr class="line">
        <td>
            <input type="hidden" data-f="product_id">
            <input class="form-control form-control-sm" data-f="name" placeholder="Ürün / hizmet adı" aria-label="Ürün / hizmet adı" maxlength="200" required>
        </td>
        <td>
            <div class="input-group input-group-sm">
                <input class="form-control" data-f="quantity" inputmode="decimal" aria-label="Miktar">
                <input class="form-control unit-input" data-f="unit" maxlength="10" aria-label="Birim" list="unit-list" placeholder="birim">
            </div>
        </td>
        <td><input class="form-control form-control-sm text-end" data-f="unit_price" inputmode="decimal" aria-label="Birim fiyat"></td>
        <td>
            <select class="form-select form-select-sm" data-f="vat_rate" aria-label="KDV oranı">
                <?php foreach ($vatRates as $v): ?>
                    <option value="<?= e((string) (float) $v['rate']) ?>">%<?= e(rtrim(rtrim($v['rate'], '0'), '.')) ?></option>
                <?php endforeach ?>
            </select>
        </td>
        <td><input class="form-control form-control-sm text-end" data-f="discount_rate" inputmode="decimal" aria-label="İskonto %" placeholder="0"></td>
        <td class="text-end font-tabular line-total">0,00</td>
        <td><button type="button" class="btn btn-sm btn-icon line-del" aria-label="Satırı sil"><?= icon('x-lg') ?></button></td>
    </tr>
</template>
<datalist id="unit-list">
    <?php foreach ($units as $u): ?><option value="<?= e($u['short_name']) ?>"><?php endforeach ?>
</datalist>
