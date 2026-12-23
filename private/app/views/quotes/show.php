<?php
use App\Services\Documents;
use App\Services\Quotes;

$incl = $q['display_vat'] === 'incl';
$vat = Quotes::vatBreakdown($items);
$company = (string) setting('company.name');
$waText = 'Merhaba ' . $q['customer_name'] . ', ' . $company . ' fiyat teklifimiz (' . $q['quote_no'] . ', toplam ' . money($q['total']) . '): ' . $publicUrl;
$open = in_array($q['status'], ['draft', 'sent'], true);
$transferred = $q['transaction_id'] && \App\Core\DB::value('SELECT 1 FROM customer_transactions WHERE id = ?', [$q['transaction_id']]);
$pdfName = 'teklif-' . $q['quote_no'] . '-' . Documents::slug($q['customer_name']) . '.pdf';
?>
<div class="row g-3">
    <div class="col-lg-7">
        <section class="card mb-3">
            <div class="card-body">
                <div class="d-flex align-items-start gap-3">
                    <div class="flex-grow-1 min-w-0">
                        <div class="small text-secondary"><?= e($q['quote_no']) ?> · <?= e(date_tr($q['quote_date'])) ?></div>
                        <div class="fs-5 fw-semibold">
                            <?php if ($q['customer_id'] && can('customers.view')): ?>
                                <a href="/musteriler/<?= (int) $q['customer_id'] ?>" class="text-reset"><?= e($q['customer_name']) ?></a>
                            <?php else: ?><?= e($q['customer_name']) ?><?php endif ?>
                        </div>
                        <?php if ($q['subject']): ?><div class="text-secondary"><?= e($q['subject']) ?></div><?php endif ?>
                        <span class="badge <?= Quotes::STATUSES[$status][1] ?>"><?= e(Quotes::STATUSES[$status][0]) ?></span>
                        <?php if ($q['valid_until']): ?><span class="small text-secondary ms-1">Geçerlilik <?= e(date_tr($q['valid_until'])) ?></span><?php endif ?>
                    </div>
                    <div class="text-end">
                        <div class="small text-secondary">Toplam</div>
                        <div class="fs-3 fw-semibold font-tabular"><?= e(money($q['total'])) ?></div>
                    </div>
                </div>
                <?php if ($q['customer_phone'] || $q['customer_email'] || $q['customer_address']): ?>
                    <div class="small text-secondary mt-2">
                        <?= e(implode(' · ', array_filter([$q['customer_phone'] ? phone_format($q['customer_phone']) : null, $q['customer_email'], $q['customer_address']]))) ?>
                    </div>
                <?php endif ?>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Ürün / hizmet</th>
                            <th class="text-end">Miktar</th>
                            <th class="text-end">Birim fiyat<small class="text-secondary fw-normal"> (KDV <?= $incl ? 'dahil' : 'hariç' ?>)</small></th>
                            <th class="text-end">İsk.</th>
                            <th class="text-end">Tutar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $it):
                            $d = Quotes::displayLine($q, $it); ?>
                            <tr>
                                <td><?= e($it['name']) ?> <small class="text-secondary">%<?= e(qty_format($it['vat_rate'])) ?></small></td>
                                <td class="text-end text-nowrap"><?= e(qty_format($it['quantity'])) ?> <?= e($it['unit'] ?? '') ?></td>
                                <td class="text-end text-nowrap"><?= e(money($d['price'])) ?></td>
                                <td class="text-end text-nowrap"><?= (float) $it['discount_rate'] > 0 ? '%' . e(qty_format($it['discount_rate'])) : '' ?></td>
                                <td class="text-end text-nowrap"><?= e(money($d['amount'])) ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                <dl class="totals mb-0">
                    <dt>Ara toplam (KDV hariç)</dt><dd><?= e(money($q['subtotal'])) ?></dd>
                    <?php if ((float) $q['discount_total'] > 0): ?><dt>İskonto</dt><dd>−<?= e(money($q['discount_total'])) ?></dd><?php endif ?>
                    <?php foreach ($vat as $rate => [$net, $v]): ?>
                        <dt>KDV %<?= e((string) $rate) ?> <small class="text-secondary">(matrah <?= e(money($net)) ?>)</small></dt><dd><?= e(money($v)) ?></dd>
                    <?php endforeach ?>
                    <dt class="grand">Genel toplam</dt><dd class="grand"><?= e(money($q['total'])) ?></dd>
                </dl>
            </div>
        </section>

        <?php if ($q['notes']): ?>
            <section class="card mb-3">
                <div class="card-header">Şartlar ve notlar</div>
                <div class="card-body small"><?= nl2br(e($q['notes'])) ?></div>
            </section>
        <?php endif ?>
    </div>

    <div class="col-lg-5">
        <section class="card mb-3">
            <div class="card-header">Belge</div>
            <form method="post" action="/teklifler/<?= (int) $q['id'] ?>/cikti" class="card-body pb-0" id="output-form">
                <?= csrf_field() ?>
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input" type="checkbox" role="switch" name="show_vat" value="1" id="o-vat" <?= $q['show_vat'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="o-vat">KDV'yi ayrıca göster <small class="text-secondary">(kapalı: fiyatlar KDV dahil)</small></label>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" role="switch" name="show_banks" value="1" id="o-bank" <?= $q['show_banks'] ? 'checked' : '' ?>>
                    <label class="form-check-label" for="o-bank">IBAN / banka bilgilerini göster</label>
                </div>
                <div class="small text-success d-none" id="o-saved">Kaydedildi; PDF, yazdırma ve müşteri bağlantısında geçerli.</div>
            </form>
            <div class="card-body d-flex flex-wrap gap-2">
                <a href="/teklifler/<?= (int) $q['id'] ?>/pdf" target="_blank" class="btn btn-dark"><?= icon('file-earmark-pdf') ?> PDF</a>
                <a href="/teklifler/<?= (int) $q['id'] ?>/pdf?indir=1" class="btn btn-light"><?= icon('download') ?> İndir</a>
                <a href="/teklifler/<?= (int) $q['id'] ?>/yazdir" target="_blank" class="btn btn-light"><?= icon('printer') ?> Yazdır</a>
                <button type="button" class="btn btn-light d-none" id="share-pdf"><?= icon('share') ?> PDF paylaş</button>
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-header">Müşteriyle paylaş</div>
            <div class="card-body">
                <div class="share-box">
                    <img src="<?= e(Documents::qrDataUri($publicUrl, 5)) ?>" alt="Online teklif karekodu" class="share-qr">
                    <div class="flex-grow-1 min-w-0">
                        <div class="input-group mb-2">
                            <input class="form-control form-control-sm" value="<?= e($publicUrl) ?>" readonly id="public-url">
                            <button type="button" class="btn btn-sm btn-light" id="copy-url" title="Kopyala"><?= icon('clipboard') ?></button>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-success btn-sm" target="_blank" rel="noopener" id="wa-send"
                               href="https://wa.me/<?= e($waPhone ?? '') ?>?text=<?= rawurlencode($waText) ?>"><?= icon('whatsapp') ?> WhatsApp ile gönder</a>
                            <a class="btn btn-light btn-sm" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener"><?= icon('box-arrow-up-right') ?> Müşteri görünümü</a>
                        </div>
                        <?php if (!$waPhone): ?><div class="form-text">Cep telefonu yok; WhatsApp'ta kişiyi siz seçersiniz.</div><?php endif ?>
                    </div>
                </div>
                <div class="small text-secondary mt-2">
                    <?php if ($q['view_count'] > 0): ?>
                        <?= icon('eye') ?> Müşteri <?= (int) $q['view_count'] ?> kez açtı · son <?= e(date_tr($q['last_viewed_at'], true)) ?>
                    <?php else: ?>
                        Bağlantı henüz açılmadı.
                    <?php endif ?>
                </div>
            </div>
            <div class="card-footer">
                <form method="post" action="/teklifler/<?= (int) $q['id'] ?>/yeni-link" data-confirm="Yeni bağlantı oluşturulursa daha önce gönderilen bağlantı çalışmaz. Devam edilsin mi?">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-link text-secondary p-0"><?= icon('arrow-clockwise') ?> Bağlantıyı yenile (eskisini iptal et)</button>
                </form>
            </div>
        </section>

        <section class="card mb-3">
            <div class="card-header">Durum</div>
            <div class="card-body">
                <form method="post" action="/teklifler/<?= (int) $q['id'] ?>/durum" class="d-flex flex-wrap gap-2" data-loading="Kaydediliyor...">
                    <?= csrf_field() ?>
                    <?php foreach (['sent' => 'Gönderildi', 'accepted' => 'Kabul edildi', 'rejected' => 'Reddedildi', 'draft' => 'Taslak'] as $k => $l): ?>
                        <button name="status" value="<?= $k ?>" class="btn btn-sm btn-outline-dark<?= $q['status'] === $k ? ' active' : '' ?>" <?= $q['status'] === $k ? 'disabled' : '' ?>><?= $l ?></button>
                    <?php endforeach ?>
                </form>
                <?php if ($q['status_at']): ?><div class="small text-secondary mt-2">Son değişiklik <?= e(date_tr($q['status_at'], true)) ?></div><?php endif ?>
            </div>
        </section>

        <?php if (can('credit.add')): ?>
            <section class="card mb-3">
                <div class="card-header">Veresiyeye aktar</div>
                <div class="card-body">
                    <?php if ($transferred): ?>
                        <p class="small mb-0"><?= icon('check2-circle') ?> Bu teklif müşterinin hesabına işlendi. <a href="/hareket/<?= (int) $q['transaction_id'] ?>">Kaydı gör</a></p>
                    <?php elseif (!$q['customer_id']): ?>
                        <p class="small text-secondary mb-0">Veresiyeye aktarmak için teklifi düzenleyip kayıtlı bir müşteri seçin.</p>
                    <?php else: ?>
                        <p class="small text-secondary">Teklifteki kalemler <?= e(money($q['total'])) ?> tutarında satış olarak <strong><?= e($customer['name'] ?? $q['customer_name']) ?></strong> hesabına borç yazılır<?= $customer ? ' (şu anki bakiye ' . e(money($customer['balance'])) . ')' : '' ?>.</p>
                        <form method="post" action="/teklifler/<?= (int) $q['id'] ?>/veresiye" class="d-flex gap-2 align-items-end" data-confirm="Teklif <?= e(money($q['total'])) ?> veresiye olarak müşterinin hesabına işlensin mi?">
                            <?= csrf_field() ?>
                            <div class="flex-grow-1">
                                <label class="form-label small" for="due_date">Vade <span class="text-secondary">(isteğe bağlı)</span></label>
                                <input type="date" class="form-control form-control-sm" id="due_date" name="due_date">
                            </div>
                            <button class="btn btn-dark btn-sm"><?= icon('journal-plus') ?> Aktar</button>
                        </form>
                    <?php endif ?>
                </div>
            </section>
        <?php endif ?>

        <div class="small text-secondary px-1">Hazırlayan <?= e((string) $q['user_name']) ?> · <?= e(date_tr($q['created_at'], true)) ?></div>
    </div>
</div>

<div class="form-actions">
    <a href="/teklifler/<?= (int) $q['id'] ?>/duzenle" class="btn btn-dark btn-lg"><?= icon('pencil') ?> Düzenle</a>
    <a href="/teklifler/<?= (int) $q['id'] ?>/kopya" class="btn btn-light btn-lg"><?= icon('copy') ?> Kopyala</a>
    <form method="post" action="/teklifler/<?= (int) $q['id'] ?>/sil" class="ms-auto">
        <?= csrf_field() ?>
        <button class="btn btn-link text-danger" data-confirm="Teklif <?= e($q['quote_no']) ?> silinsin mi?<?= $transferred ? ' Veresiye kaydı silinmez.' : '' ?>">Sil</button>
    </form>
</div>

<script>
(() => {
    const token = document.querySelector('meta[name=csrf-token]')?.content;
    const of = document.getElementById('output-form');
    of.addEventListener('change', async () => {
        await fetch(of.action, { method: 'POST', body: new FormData(of), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        document.getElementById('o-saved').classList.remove('d-none');
    });
    document.getElementById('copy-url').addEventListener('click', async (ev) => {
        const v = document.getElementById('public-url');
        try { await navigator.clipboard.writeText(v.value); } catch (e) { v.select(); document.execCommand('copy'); }
        ev.currentTarget.classList.add('btn-success');
    });
    <?php if ($q['status'] === 'draft'): ?>
    // WhatsApp'a gönderilen taslak "gönderildi" sayılır
    document.getElementById('wa-send').addEventListener('click', () => {
        const fd = new FormData(); fd.append('_token', token); fd.append('status', 'sent');
        fetch('/teklifler/<?= (int) $q['id'] ?>/durum', { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    });
    <?php endif ?>
    const share = document.getElementById('share-pdf');
    if (navigator.canShare && navigator.canShare({ files: [new File([''], 'x.pdf', { type: 'application/pdf' })] })) {
        share.classList.remove('d-none');
        share.addEventListener('click', async () => {
            share.disabled = true;
            try {
                const blob = await (await fetch('/teklifler/<?= (int) $q['id'] ?>/pdf')).blob();
                const file = new File([blob], <?= json_encode($pdfName) ?>, { type: 'application/pdf' });
                await navigator.share({ files: [file], title: 'Fiyat teklifi' });
            } catch (e) { /* kullanıcı vazgeçti */ }
            share.disabled = false;
        });
    }
})();
</script>
