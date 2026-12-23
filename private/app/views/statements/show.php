<?php
use App\Services\Documents;
use App\Services\Ledger;

$defaultBankIds = array_map(fn ($b) => (int) $b['id'], $banks);
$selectedBanks = isset($_GET['banka']) ? array_map('intval', (array) $_GET['banka']) : $defaultBankIds;
$balance = Ledger::balance((int) $c['id']);
$company = (string) setting('company.name');
$waText = sprintf(
    "Merhaba %s,\n%s hesap ekstreniz: %s\nGüncel bakiye: %s\n\nEkstreyi bu bağlantıdan görüntüleyebilirsiniz:\n%s",
    $c['name'],
    $company,
    date('d.m.Y'),
    money($balance),
    $publicUrl
);
$pdfQuery = fn (array $extra = []) => http_build_query(array_filter([
    'baslangic' => $from, 'bitis' => $to,
]) + $extra);
?>
<a href="/musteriler/<?= (int) $c['id'] ?>" class="customer-pick mb-3 text-decoration-none">
    <span class="avatar-sm"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
    <span class="info"><strong><?= e($c['name']) ?></strong><small>Bakiye: <?= e(money($balance)) ?></small></span>
    <?= icon('chevron-right', 'ms-auto text-secondary') ?>
</a>

<div class="row g-3">
    <div class="col-lg-5">
        <form method="get" action="/musteriler/<?= (int) $c['id'] ?>/ekstre/pdf" target="_blank" class="card mb-3" id="pdf-form">
            <div class="card-header">PDF ekstre</div>
            <div class="card-body">
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label" for="baslangic">Başlangıç</label>
                        <input type="date" class="form-control" id="baslangic" name="baslangic" value="<?= e($from ?? '') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label" for="bitis">Bitiş</label>
                        <input type="date" class="form-control" id="bitis" name="bitis" value="<?= e($to ?? '') ?>">
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-1">
                        <?php foreach (['Tümü' => ['', ''], 'Bu ay' => [date('Y-m-01'), ''], 'Son 3 ay' => [date('Y-m-d', strtotime('-3 months')), ''], 'Bu yıl' => [date('Y-01-01'), '']] as $l => [$f, $tt]): ?>
                            <button type="button" class="btn btn-sm btn-light" data-range="<?= e($f) ?>|<?= e($tt) ?>"><?= e($l) ?></button>
                        <?php endforeach ?>
                    </div>
                </div>

                <div class="form-check form-switch mb-3">
                    <input class="form-check-input" type="checkbox" role="switch" name="detay" value="1" id="detay" checked>
                    <label class="form-check-label" for="detay">Ürün ayrıntılarını göster</label>
                </div>

                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" name="kdv" value="1" id="kdv">
                    <label class="form-check-label" for="kdv">KDV'yi ayrıca göster <small class="text-secondary">(kapalı: fiyatlar KDV dahil)</small></label>
                </div>
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" role="switch" name="iban" value="1" id="iban">
                    <label class="form-check-label" for="iban">IBAN / banka bilgilerini göster</label>
                </div>
                <?php if (!$allBanks): ?>
                    <p class="small text-secondary ps-4 d-none" id="bank-list">Kayıtlı banka hesabı yok.
                        <?php if (can('settings.manage')): ?><a href="/ayarlar/liste/banka">Ayarlardan ekleyin.</a><?php endif ?></p>
                <?php else: ?>
                    <div class="ps-4 d-none" id="bank-list">
                    <?php foreach ($allBanks as $b): ?>
                        <div class="form-check">
                            <input class="form-check-input bank-check" type="checkbox" name="banka[]" value="<?= (int) $b['id'] ?>" id="bank-<?= (int) $b['id'] ?>"
                                <?= in_array((int) $b['id'], $selectedBanks, true) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="bank-<?= (int) $b['id'] ?>"><?= e($b['bank_name']) ?> <small class="text-secondary"><?= e(format_iban($b['iban'])) ?></small></label>
                        </div>
                    <?php endforeach ?>
                    </div>
                    <input type="hidden" name="banka_yok" value="" id="banka_yok">
                <?php endif ?>
            </div>
            <div class="card-footer d-flex flex-wrap gap-2">
                <button class="btn btn-dark"><?= icon('file-earmark-pdf') ?> PDF aç / yazdır</button>
                <button class="btn btn-light" name="indir" value="1"><?= icon('download') ?> İndir</button>
                <button type="button" class="btn btn-light d-none" id="share-pdf"><?= icon('share') ?> PDF paylaş</button>
            </div>
        </form>
    </div>

    <div class="col-lg-7">
        <div class="card mb-3">
            <div class="card-header">Müşteriyle paylaş</div>
            <div class="card-body">
                <p class="small text-secondary">Müşteri bu bağlantıdan giriş yapmadan son 12 ayın ekstresini ve banka bilgilerini görür. Bağlantı tahmin edilemeyecek şekilde üretilir.</p>
                <div class="share-box">
                    <img src="<?= e(Documents::qrDataUri($publicUrl, 5)) ?>" alt="Online ekstre karekodu" class="share-qr">
                    <div class="flex-grow-1 min-w-0">
                        <div class="input-group mb-2">
                            <input class="form-control form-control-sm" value="<?= e($publicUrl) ?>" readonly id="public-url">
                            <button type="button" class="btn btn-sm btn-light" id="copy-url" title="Kopyala"><?= icon('clipboard') ?></button>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-success btn-sm" target="_blank" rel="noopener"
                               href="https://wa.me/<?= e($waPhone ?? '') ?>?text=<?= rawurlencode($waText) ?>"><?= icon('whatsapp') ?> WhatsApp ile gönder</a>
                            <a class="btn btn-light btn-sm" href="<?= e($publicUrl) ?>" target="_blank" rel="noopener"><?= icon('box-arrow-up-right') ?> Müşteri görünümü</a>
                        </div>
                        <?php if (!$waPhone): ?><div class="form-text">Müşterinin cep telefonu kayıtlı değil; WhatsApp'ta kişiyi siz seçersiniz.</div><?php endif ?>
                    </div>
                </div>
            </div>
            <?php if (can('customers.manage')): ?>
                <div class="card-footer">
                    <form method="post" action="/musteriler/<?= (int) $c['id'] ?>/yeni-link" data-confirm="Yeni bağlantı oluşturulursa müşteriye daha önce gönderilen bağlantı çalışmaz. Devam edilsin mi?">
                        <?= csrf_field() ?>
                        <button class="btn btn-sm btn-link text-secondary p-0"><?= icon('arrow-clockwise') ?> Bağlantıyı yenile (eskisini iptal et)</button>
                    </form>
                </div>
            <?php endif ?>
        </div>

        <div class="card">
            <div class="card-header">Özet<?= $from || $to ? ' · ' . e(($from ? date_tr($from) : '…') . ' – ' . ($to ? date_tr($to) : 'bugün')) : '' ?></div>
            <div class="card-body">
                <dl class="calc-table mb-0">
                    <?php if ($from): ?><dt>Devreden bakiye</dt><dd><?= e(money($statement['opening'])) ?></dd><?php endif ?>
                    <dt>Veresiye (borç)</dt><dd><?= e(money($statement['debit'])) ?></dd>
                    <dt>Tahsilat (alacak)</dt><dd><?= e(money($statement['credit'])) ?></dd>
                    <dt class="fw-semibold">Dönem sonu bakiye</dt><dd class="fw-semibold"><?= e(money($statement['closing'])) ?></dd>
                    <?php if ($aging['overdue'] > 0): ?><dt>Vadesi geçen</dt><dd class="text-danger"><?= e(money($aging['overdue'])) ?></dd><?php endif ?>
                    <dt>Hareket sayısı</dt><dd><?= count($statement['rows']) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('pdf-form');
    form.iban.addEventListener('change', () => document.getElementById('bank-list').classList.toggle('d-none', !form.iban.checked));
    form.querySelectorAll('[data-range]').forEach((b) => b.addEventListener('click', () => {
        const [f, t] = b.dataset.range.split('|');
        form.baslangic.value = f;
        form.bitis.value = t;
    }));
    // Hiç banka seçilmezse PDF'te banka bölümü çıkmasın
    form.addEventListener('submit', () => {
        const none = document.getElementById('banka_yok');
        if (none) none.value = form.querySelectorAll('.bank-check:checked').length ? '' : '1';
        if (!form.detay.checked) {
            let h = form.querySelector('input[name=detay][type=hidden]');
            if (!h) { h = document.createElement('input'); h.type = 'hidden'; h.name = 'detay'; form.appendChild(h); }
            h.value = '0';
        } else {
            form.querySelector('input[name=detay][type=hidden]')?.remove();
        }
        setTimeout(() => form.classList.remove('is-loading'), 300);
    });
    document.getElementById('copy-url').addEventListener('click', async (ev) => {
        const v = document.getElementById('public-url');
        try { await navigator.clipboard.writeText(v.value); } catch (e) { v.select(); document.execCommand('copy'); }
        ev.currentTarget.classList.add('btn-success');
    });
    // Telefonda PDF'i dosya olarak paylaş (iOS paylaşım menüsü)
    const share = document.getElementById('share-pdf');
    if (navigator.canShare && navigator.canShare({ files: [new File([''], 'x.pdf', { type: 'application/pdf' })] })) {
        share.classList.remove('d-none');
        share.addEventListener('click', async () => {
            share.disabled = true;
            try {
                const params = new URLSearchParams(new FormData(form));
                if (!form.detay.checked) params.set('detay', '0');
                if (!form.querySelectorAll('.bank-check:checked').length) params.set('banka_yok', '1');
                const res = await fetch(form.action + '?' + params.toString());
                const blob = await res.blob();
                const file = new File([blob], <?= json_encode('ekstre-' . Documents::slug($c['name']) . '.pdf') ?>, { type: 'application/pdf' });
                await navigator.share({ files: [file], title: 'Hesap ekstresi' });
            } catch (e) { /* kullanıcı vazgeçti */ }
            share.disabled = false;
        });
    }
})();
</script>
