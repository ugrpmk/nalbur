<?php
use App\Services\Orders;

$open = in_array($o['status'], ['draft', 'sent'], true);
?>
<div class="row g-3">
    <div class="col-lg-7">
        <form method="post" action="/siparisler/<?= (int) $o['id'] ?>" class="card mb-3" id="order-form" data-loading="Kaydediliyor...">
            <?= csrf_field() ?>
            <div class="card-body">
                <div class="d-flex align-items-start gap-3">
                    <div class="flex-grow-1">
                        <div class="small text-secondary"><?= e($o['order_no']) ?> · <?= e(date_tr($o['order_date'])) ?></div>
                        <div class="fs-5 fw-semibold">
                            <?php if (can('suppliers.view')): ?><a href="/toptancilar/<?= (int) $o['supplier_id'] ?>" class="text-reset"><?= e($o['supplier_name']) ?></a><?php else: ?><?= e($o['supplier_name']) ?><?php endif ?>
                        </div>
                        <span class="badge <?= Orders::STATUSES[$o['status']][1] ?>"><?= e(Orders::STATUSES[$o['status']][0]) ?></span>
                        <?php if ($o['sent_at']): ?><span class="small text-secondary ms-1">Gönderim <?= e(date_tr($o['sent_at'], true)) ?></span><?php endif ?>
                        <?php if ($o['received_at']): ?><span class="small text-secondary ms-1">Teslim <?= e(date_tr($o['received_at'], true)) ?></span><?php endif ?>
                    </div>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Ürün</th><th style="width: 90px" class="text-end">Miktar</th><th style="width: 70px">Birim</th><th>Not</th><?php if ($open): ?><th style="width: 32px"></th><?php endif ?></tr></thead>
                    <tbody id="order-lines">
                        <?php foreach ($items as $i => $it): ?>
                            <tr>
                                <?php if ($open): ?>
                                    <td>
                                        <input type="hidden" name="items[<?= $i ?>][product_id]" value="<?= (int) $it['product_id'] ?>">
                                        <input class="form-control form-control-sm" name="items[<?= $i ?>][name]" aria-label="Ürün" value="<?= e($it['name']) ?>" maxlength="200" <?= $it['product_id'] ? 'readonly' : '' ?>>
                                    </td>
                                    <td><input class="form-control form-control-sm text-end" name="items[<?= $i ?>][quantity]" aria-label="Miktar" value="<?= e(qty_format($it['quantity'])) ?>" inputmode="decimal"></td>
                                    <td><input class="form-control form-control-sm" name="items[<?= $i ?>][unit]" aria-label="Birim" value="<?= e($it['unit'] ?? '') ?>" maxlength="10"></td>
                                    <td><input class="form-control form-control-sm" name="items[<?= $i ?>][note]" aria-label="Not" value="<?= e($it['note'] ?? '') ?>" maxlength="300"></td>
                                    <td><button type="button" class="btn btn-link btn-sm text-danger p-0 del-line" aria-label="Kaldır"><?= icon('x-lg') ?></button></td>
                                <?php else: ?>
                                    <td><?= e($it['name']) ?></td>
                                    <td class="text-end"><?= e(qty_format($it['quantity'])) ?></td>
                                    <td><?= e($it['unit'] ?? '') ?></td>
                                    <td class="small text-secondary"><?= e($it['note'] ?? '') ?></td>
                                <?php endif ?>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <?php if ($open): ?>
                <div class="card-body border-top">
                    <button type="button" class="btn btn-sm btn-light mb-3" id="add-line"><?= icon('plus-lg') ?> Kalem ekle</button>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <label class="form-label" for="expected_date">İstenen teslim</label>
                            <input type="date" class="form-control" id="expected_date" name="expected_date" value="<?= e($o['expected_date'] ?? '') ?>">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="notes">Toptancıya not</label>
                            <input class="form-control" id="notes" name="notes" value="<?= e($o['notes'] ?? '') ?>" maxlength="1000">
                        </div>
                    </div>
                </div>
                <div class="card-footer"><button class="btn btn-dark">Kaydet</button> <span class="small text-secondary ms-2">Gönderim metni ve PDF kayıttan sonra güncellenir.</span></div>
            <?php elseif ($o['notes']): ?>
                <div class="card-footer small">Not: <?= e($o['notes']) ?></div>
            <?php endif ?>
        </form>
    </div>

    <div class="col-lg-5">
        <?php if ($open): ?>
            <section class="card mb-3">
                <div class="card-header">Toptancıya gönder</div>
                <div class="card-body">
                    <textarea class="form-control form-control-sm mb-2 font-monospace" rows="8" id="msg" readonly><?= e($message) ?></textarea>
                    <div class="d-flex flex-wrap gap-2">
                        <a class="btn btn-success btn-sm" target="_blank" rel="noopener" id="wa-send" href="https://wa.me/<?= e($waPhone ?? '') ?>?text=<?= rawurlencode($message) ?>"><?= icon('whatsapp') ?> WhatsApp ile gönder</a>
                        <button type="button" class="btn btn-light btn-sm" id="copy-msg"><?= icon('clipboard') ?> Metni kopyala</button>
                        <a href="/siparisler/<?= (int) $o['id'] ?>/pdf" target="_blank" class="btn btn-light btn-sm"><?= icon('file-earmark-pdf') ?> PDF</a>
                    </div>
                    <?php if (!$waPhone): ?><div class="form-text">Toptancının cep telefonu kayıtlı değil; WhatsApp'ta kişiyi siz seçersiniz.</div><?php endif ?>
                    <?php if ($o['status'] === 'draft'): ?>
                        <form method="post" action="/siparisler/<?= (int) $o['id'] ?>/gonderildi" class="mt-2">
                            <?= csrf_field() ?>
                            <button class="btn btn-link btn-sm p-0 text-secondary">Telefonla verdim, gönderildi say</button>
                        </form>
                    <?php endif ?>
                </div>
            </section>

            <?php if (can('suppliers.manage')): ?>
                <section class="card mb-3">
                    <div class="card-header">Mallar geldi mi?</div>
                    <div class="card-body">
                        <p class="small text-secondary">Kalemler alış formuna gelir; gelen miktar ve fatura fiyatlarını yazıp kaydedin. Toptancının hesabına işlenir, sipariş kapanır.</p>
                        <a href="/alis/yeni?siparis=<?= (int) $o['id'] ?>" class="btn btn-dark"><?= icon('box-arrow-in-down') ?> Teslim al, alış olarak kaydet</a>
                    </div>
                </section>
            <?php endif ?>
        <?php elseif ($o['transaction_id'] && can('suppliers.view')): ?>
            <section class="card mb-3">
                <div class="card-body small"><?= icon('check2-circle') ?> Alış kaydı: <a href="/toptanci-hareket/<?= (int) $o['transaction_id'] ?>">toptancı hesabında gör</a></div>
            </section>
        <?php endif ?>
        <div class="small text-secondary px-1">Hazırlayan <?= e((string) $o['user_name']) ?> · <?= e(date_tr($o['created_at'], true)) ?></div>
    </div>
</div>

<div class="form-actions">
    <a href="/siparisler" class="btn btn-light btn-lg">Siparişler</a>
    <?php if ($open): ?>
        <form method="post" action="/siparisler/<?= (int) $o['id'] ?>/iptal" class="ms-auto">
            <?= csrf_field() ?>
            <button class="btn btn-link text-danger" data-confirm="Sipariş iptal edilsin mi? Kalemler eksik listesine geri döner.">Siparişi iptal et</button>
        </form>
    <?php endif ?>
</div>

<?php if ($open): ?>
<script>
(() => {
    const body = document.getElementById('order-lines');
    let n = <?= count($items) ?> + 100;
    document.getElementById('add-line').addEventListener('click', () => {
        const i = n++;
        const tr = document.createElement('tr');
        tr.innerHTML = `<td><input type="hidden" name="items[${i}][product_id]" value=""><input class="form-control form-control-sm" name="items[${i}][name]" maxlength="200" placeholder="Ürün adı"></td>
            <td><input class="form-control form-control-sm text-end" name="items[${i}][quantity]" aria-label="Miktar" value="1" inputmode="decimal"></td>
            <td><input class="form-control form-control-sm" name="items[${i}][unit]" aria-label="Birim" value="ad" maxlength="10"></td>
            <td><input class="form-control form-control-sm" name="items[${i}][note]" aria-label="Not" maxlength="300"></td>
            <td><button type="button" class="btn btn-link btn-sm text-danger p-0 del-line" aria-label="Kaldır">×</button></td>`;
        body.appendChild(tr);
        tr.querySelector('input:not([type=hidden])').focus();
    });
    body.addEventListener('click', (ev) => { if (ev.target.closest('.del-line')) ev.target.closest('tr').remove(); });
    document.getElementById('copy-msg').addEventListener('click', async (ev) => {
        const t = document.getElementById('msg');
        try { await navigator.clipboard.writeText(t.value); } catch (e) { t.select(); document.execCommand('copy'); }
        ev.currentTarget.classList.add('btn-success');
    });
    <?php if ($o['status'] === 'draft'): ?>
    document.getElementById('wa-send').addEventListener('click', () => {
        const fd = new FormData();
        fd.append('_token', document.querySelector('meta[name=csrf-token]').content);
        fetch('/siparisler/<?= (int) $o['id'] ?>/gonderildi', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    });
    <?php endif ?>
})();
</script>
<?php endif ?>
