<?php
use App\Services\Returns;

$defaultMethod = (float) $s['paid_credit'] > 0.004 ? 'credit' : ((float) $s['paid_card'] > (float) $s['paid_cash'] ? 'card' : 'cash');
?>
<form method="post" action="/satislar/<?= (int) $s['id'] ?>/iade" id="return-form" data-loading="Kaydediliyor..." autocomplete="off">
    <?= csrf_field() ?>
    <section class="card mb-3">
        <div class="card-header d-flex flex-wrap gap-2 align-items-center">
            <span>Satış <a href="/satislar/<?= (int) $s['id'] ?>"><?= e($s['sale_no']) ?></a> · <?= e(date_tr($s['sold_at'], true)) ?></span>
            <?php if ($s['customer_name']): ?><span class="small text-secondary">Müşteri: <?= e($s['customer_name']) ?></span><?php endif ?>
            <button type="button" class="btn btn-sm btn-light ms-auto" id="ret-all">Tümünü iade al</button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Ürün</th>
                        <th class="text-end">Satılan</th>
                        <th class="text-end">Ödenen birim</th>
                        <th class="text-end" style="width: 140px">İade miktarı</th>
                        <th class="text-end">Tutar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $l):
                        $left = round((float) $l['quantity'] - (float) $l['returned_qty'], 3);
                        $unit = (float) $l['quantity'] > 0 ? (float) $l['line_total'] / (float) $l['quantity'] : 0;
                        $leftTotal = round((float) $l['line_total'] - (float) $l['returned_total'], 2); ?>
                        <tr class="<?= $left <= 0.0005 ? 'text-secondary' : '' ?>">
                            <td>
                                <?= e($l['name']) ?>
                                <?php if ((float) $l['returned_qty'] > 0): ?><small class="d-block text-secondary">Daha önce iade: <?= e(qty_format($l['returned_qty'])) ?> <?= e($l['unit'] ?? '') ?></small><?php endif ?>
                            </td>
                            <td class="text-end text-nowrap"><?= e(qty_format($l['quantity'])) ?> <?= e($l['unit'] ?? '') ?></td>
                            <td class="text-end text-nowrap"><?= e(money($unit)) ?></td>
                            <td class="text-end">
                                <?php if ($left > 0.0005): ?>
                                    <input class="form-control form-control-sm text-end ret-qty" name="qty[<?= (int) $l['id'] ?>]" inputmode="decimal" placeholder="0"
                                        data-max="<?= e((string) $left) ?>" data-unit="<?= e((string) $unit) ?>" data-left-total="<?= e((string) $leftTotal) ?>"
                                        aria-label="<?= e($l['name']) ?> iade miktarı (en fazla <?= e(qty_format($left)) ?>)">
                                    <small class="text-secondary">en fazla <?= e(qty_format($left)) ?></small>
                                <?php else: ?>
                                    <small>Tamamı iade edildi</small>
                                <?php endif ?>
                            </td>
                            <td class="text-end text-nowrap ret-line">—</td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer">
            <dl class="totals mb-0"><dt class="grand">İade tutarı</dt><dd class="grand" id="ret-total">0,00 TL</dd></dl>
        </div>
    </section>

    <section class="card mb-3">
        <div class="card-body">
            <label class="form-label">Para nasıl geri verilecek?</label>
            <div class="d-flex flex-wrap gap-2 mb-3" role="radiogroup">
                <?php foreach (Returns::METHODS as $k => $label):
                    if ($k === 'credit' && !$s['customer_id']) {
                        continue;
                    } ?>
                    <input type="radio" class="btn-check" name="refund_method" id="rm-<?= $k ?>" value="<?= $k ?>" <?= $k === $defaultMethod ? 'checked' : '' ?>>
                    <label class="btn btn-outline-dark" for="rm-<?= $k ?>"><?= e($label) ?></label>
                <?php endforeach ?>
            </div>
            <?php if (!$s['customer_id']): ?>
                <div class="form-text mb-3">Satışta müşteri seçilmediği için iade veresiye hesabına yazılamaz.</div>
            <?php endif ?>
            <label class="form-label" for="reason">İade nedeni <small class="text-secondary">(isteğe bağlı)</small></label>
            <input class="form-control" id="reason" name="reason" maxlength="300" placeholder="Örn: ölçüsü uymadı, fazla alınmış">
        </div>
    </section>

    <div class="form-actions sticky-actions">
        <button class="btn btn-dark btn-lg">İadeyi kaydet <span id="ret-btn-total"></span></button>
        <a href="/satislar/<?= (int) $s['id'] ?>" class="btn btn-link text-secondary">Vazgeç</a>
    </div>
</form>

<script>
(() => {
    const fmt = (n) => n.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TL';
    const num = (v) => parseFloat(String(v).replace(/\./g, '').replace(',', '.')) || 0;
    const inputs = [...document.querySelectorAll('.ret-qty')];
    const calc = () => {
        let total = 0;
        inputs.forEach((i) => {
            const max = +i.dataset.max;
            let q = num(i.value);
            i.classList.toggle('is-invalid', q > max + 0.0005 || q < 0);
            const line = Math.abs(q - max) < 0.0005 ? +i.dataset.leftTotal : Math.round(q * +i.dataset.unit * 100) / 100;
            i.closest('tr').querySelector('.ret-line').textContent = q > 0 ? fmt(line) : '—';
            if (q > 0 && q <= max + 0.0005) total += line;
        });
        document.getElementById('ret-total').textContent = fmt(total);
        document.getElementById('ret-btn-total').textContent = total > 0 ? '· ' + fmt(total) : '';
    };
    inputs.forEach((i) => i.addEventListener('input', calc));
    document.getElementById('ret-all').addEventListener('click', () => {
        inputs.forEach((i) => (i.value = String(+i.dataset.max).replace('.', ',')));
        calc();
    });
    document.getElementById('return-form').addEventListener('submit', (ev) => {
        if (!inputs.some((i) => num(i.value) > 0)) {
            ev.preventDefault();
            alert('İade edilecek miktarı girin.');
        }
    });
    inputs[0]?.focus();
})();
</script>
