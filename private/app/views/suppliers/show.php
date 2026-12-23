<?php
use App\Services\SupplierLedger;

$bal = $from ? SupplierLedger::balance((int) $s['id']) : (float) $statement['closing'];
$rows = array_reverse($statement['rows']);
$methodIcon = ['cash' => 'cash', 'card' => 'credit-card', 'transfer' => 'bank', 'cheque' => 'receipt', 'note' => 'file-earmark-text', 'other' => 'three-dots'];
?>
<div class="customer-head">
    <div class="d-flex align-items-start gap-3">
        <span class="avatar-lg"><?= icon('truck') ?></span>
        <div class="flex-grow-1 min-w-0">
            <div class="d-flex flex-wrap gap-2 mb-1">
                <?php if (!$s['is_active']): ?><span class="badge text-bg-secondary">Pasif</span><?php endif ?>
                <?php if ($aging['overdue'] > 0): ?><span class="badge badge-overdue">Vadesi geçen <?= e(money($aging['overdue'])) ?></span><?php endif ?>
            </div>
            <h2 class="customer-name"><?= e($s['name']) ?></h2>
            <div class="customer-contact">
                <?php if ($s['contact_person']): ?><span><?= icon('person') ?> <?= e($s['contact_person']) ?></span><?php endif ?>
                <?php if ($s['phone']): ?><a href="tel:<?= e(preg_replace('/[^\d+]/', '', $s['phone'])) ?>"><?= icon('telephone') ?> <?= e(phone_format($s['phone'])) ?></a><?php endif ?>
                <?php if ($wa = phone_wa($s['phone'])): ?><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
            </div>
            <?php if ($s['iban']): ?>
                <div class="iban-row">
                    <code><?= e(format_iban($s['iban'])) ?></code>
                    <button type="button" class="btn btn-sm btn-light" data-copy="<?= e($s['iban']) ?>"><?= icon('clipboard') ?> Kopyala</button>
                    <?php if ($s['iban_holder']): ?><small class="text-secondary"><?= e($s['iban_holder']) ?></small><?php endif ?>
                </div>
            <?php endif ?>
            <?php if ($s['notes']): ?><div class="customer-note"><?= nl2br(e($s['notes'])) ?></div><?php endif ?>
        </div>
    </div>
    <div class="customer-balance <?= $bal > 0.004 ? 'debt' : ($bal < -0.004 ? 'credit' : 'zero') ?>">
        <span class="label"><?= $bal > 0.004 ? 'Borcumuz' : ($bal < -0.004 ? 'Alacağımız' : 'Hesap kapalı') ?></span>
        <span class="value"><?= e(money(abs($bal))) ?></span>
        <?php if ($s['payment_days'] !== null): ?><span class="sub text-secondary">Vade <?= (int) $s['payment_days'] ?> gün</span><?php endif ?>
    </div>
</div>

<?php if (can('suppliers.manage')): ?>
    <div class="action-bar my-3">
        <a href="/alis/yeni?toptanci=<?= (int) $s['id'] ?>" class="btn btn-dark"><?= icon('cart-plus') ?> Alış ekle</a>
        <a href="/toptancilar/<?= (int) $s['id'] ?>/odeme" class="btn btn-dark"><?= icon('cash-coin') ?> Ödeme yap</a>
        <a href="/alis/yeni?toptanci=<?= (int) $s['id'] ?>&tur=iade" class="btn btn-light"><?= icon('arrow-return-left') ?> İade</a>
        <a href="/toptancilar/<?= (int) $s['id'] ?>/duzenle" class="btn btn-light" aria-label="Düzenle"><?= icon('pencil') ?><span class="d-none d-sm-inline">Düzenle</span></a>
    </div>
<?php else: ?>
    <div class="my-3"></div>
<?php endif ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span>Hesap hareketleri</span>
                <form method="get" class="ms-auto">
                    <select name="baslangic" class="form-select form-select-sm" onchange="this.form.submit()" aria-label="Dönem">
                        <?php foreach (['' => 'Tümü', date('Y-m-d', strtotime('-3 months')) => 'Son 3 ay', date('Y-m-d', strtotime('-12 months')) => 'Son 12 ay', date('Y-01-01') => 'Bu yıl'] as $k => $l): ?>
                            <option value="<?= $k ?>" <?= (string) $from === $k ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach ?>
                    </select>
                </form>
            </div>
            <?php if (!$rows && !$statement['opening']): ?>
                <div class="empty-state py-4"><p class="mb-0">Henüz hareket yok.</p></div>
            <?php else: ?>
                <div class="ledger">
                    <?php foreach ($rows as $r):
                        $isDebit = (float) $r['debit'] > 0;
                        $sub = array_filter([
                            $r['invoice_no'] ? 'Fatura ' . $r['invoice_no'] : null,
                            $r['card_name'],
                            $r['doc_number'] ? 'No ' . $r['doc_number'] : null,
                            $r['doc_due_date'] ? 'Vade ' . date_tr($r['doc_due_date']) : ($r['due_date'] ? 'Vade ' . date_tr($r['due_date']) : null),
                            $r['description'],
                        ]); ?>
                        <a href="/toptanci-hareket/<?= (int) $r['id'] ?>" class="ledger-row">
                            <span class="ledger-date"><?= e(date_tr($r['trans_date'])) ?></span>
                            <span class="ledger-desc">
                                <strong><?= e(SupplierLedger::TYPES[$r['type']]) ?><?= $r['payment_method'] ? ' · ' . e(SupplierLedger::METHODS[$r['payment_method']]) : '' ?></strong>
                                <small><?= e(implode(' · ', $sub) ?: $r['doc_no']) ?></small>
                            </span>
                            <span class="ledger-amt <?= $isDebit ? 'debt' : 'paid' ?>"><?= $isDebit ? '+' : '−' ?><?= e(money($isDebit ? $r['debit'] : $r['credit'])) ?></span>
                            <span class="ledger-bal"><?= e(money($r['balance'])) ?></span>
                        </a>
                    <?php endforeach ?>
                    <?php if ($from): ?>
                        <div class="ledger-row opening">
                            <span class="ledger-date"><?= e(date_tr($from)) ?></span>
                            <span class="ledger-desc"><strong>Önceki dönemden devir</strong></span>
                            <span class="ledger-amt"></span>
                            <span class="ledger-bal"><?= e(money($statement['opening'])) ?></span>
                        </div>
                    <?php endif ?>
                </div>
            <?php endif ?>
        </div>
    </div>

    <div class="col-lg-4">
        <?php if ($pendingDocs && can('cheques.view')): ?>
            <div class="card mb-3">
                <div class="card-header">Verilen ve ciro edilen çek / senetler</div>
                <div class="list-group list-group-flush">
                    <?php foreach ($pendingDocs as $d): ?>
                        <?= \App\Core\View::partial('cheques/_row', ['c' => $d, 'showDate' => true]) ?>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif ?>
        <?php if ($aging['open']): ?>
            <div class="card mb-3">
                <div class="card-header">Ödenmemiş alışlar</div>
                <div class="list-group list-group-flush small">
                    <?php foreach ($aging['open'] as $o): ?>
                        <a href="/toptanci-hareket/<?= (int) $o['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                            <span>
                                <?= e(date_tr($o['trans_date'])) ?><?= $o['invoice_no'] ? ' · ' . e($o['invoice_no']) : '' ?>
                                <span class="d-block <?= $o['days_overdue'] > 0 ? 'text-danger' : 'text-secondary' ?>">
                                    <?= $o['days_overdue'] > 0 ? $o['days_overdue'] . ' gün gecikti' : ($o['days_overdue'] === 0 ? 'Vadesi bugün' : 'Vade ' . e(date_tr($o['due']))) ?>
                                </span>
                            </span>
                            <strong class="font-tabular"><?= e(money($o['remaining'])) ?></strong>
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif ?>
        <div class="card">
            <div class="card-header">Bilgiler</div>
            <div class="card-body">
                <dl class="calc-table mb-0">
                    <?php if ($s['phone2']): ?><dt>Diğer telefon</dt><dd><?= e(phone_format($s['phone2'])) ?></dd><?php endif ?>
                    <?php if ($s['email']): ?><dt>E-posta</dt><dd class="text-break"><?= e($s['email']) ?></dd><?php endif ?>
                    <?php if ($s['tax_number']): ?><dt>Vergi no</dt><dd><?= e(trim($s['tax_office'] . ' ' . $s['tax_number'])) ?></dd><?php endif ?>
                    <?php if ($s['address']): ?><dt>Adres</dt><dd><?= nl2br(e($s['address'])) ?></dd><?php endif ?>
                    <dt>Toplam alış</dt><dd><?= e(money($statement['debit'])) ?></dd>
                    <dt>Toplam ödeme</dt><dd><?= e(money($statement['credit'])) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('[data-copy]').forEach((b) => b.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(b.dataset.copy); b.classList.add('btn-success'); } catch (e) { /* desteklenmiyor */ }
}));
</script>
