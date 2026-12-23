<?php
use App\Services\Ledger;

$bal = (float) $statement['closing'];
if ($from) {
    $bal = Ledger::balance((int) $c['id']);
}
$limit = $c['credit_limit'] !== null ? (float) $c['credit_limit'] : null;
$wa = phone_wa($c['phone']);
$rows = array_reverse($statement['rows']);
?>
<div class="customer-head">
    <div class="d-flex align-items-start gap-3">
        <span class="avatar-lg"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></span>
        <div class="flex-grow-1 min-w-0">
            <div class="d-flex flex-wrap gap-2 mb-1">
                <?php if (!$c['is_active']): ?><span class="badge text-bg-secondary">Pasif</span><?php endif ?>
                <?php if ($aging['overdue'] > 0): ?><span class="badge badge-overdue"><?= $aging['oldest_days'] ?> gün gecikmiş</span><?php endif ?>
                <?php if ($limit && $bal > $limit): ?><span class="badge text-bg-warning">Limit aşıldı (<?= e(money($limit)) ?>)</span><?php endif ?>
            </div>
            <h2 class="customer-name"><?= e($c['name']) ?></h2>
            <div class="customer-contact">
                <?php if ($c['phone']): ?>
                    <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $c['phone'])) ?>"><?= icon('telephone') ?> <?= e(phone_format($c['phone'])) ?></a>
                <?php endif ?>
                <?php if ($wa): ?><a href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('whatsapp') ?> WhatsApp</a><?php endif ?>
                <?php if ($c['phone2']): ?><span><?= icon('telephone') ?> <?= e(phone_format($c['phone2'])) ?></span><?php endif ?>
            </div>
            <?php if ($c['notes']): ?><div class="customer-note"><?= nl2br(e($c['notes'])) ?></div><?php endif ?>
        </div>
    </div>
    <div class="customer-balance <?= $bal > 0.004 ? 'debt' : ($bal < -0.004 ? 'credit' : 'zero') ?>">
        <span class="label"><?= $bal > 0.004 ? 'Borcu' : ($bal < -0.004 ? 'Alacağı (fazla ödeme)' : 'Hesap kapalı') ?></span>
        <span class="value"><?= e(money(abs($bal))) ?></span>
        <?php if ($aging['overdue'] > 0): ?>
            <span class="sub">Vadesi geçen: <?= e(money($aging['overdue'])) ?></span>
        <?php endif ?>
    </div>
</div>

<div class="action-bar my-3">
    <?php if (can('credit.add') && $c['is_active']): ?>
        <a href="/veresiye/yeni?musteri=<?= (int) $c['id'] ?>" class="btn btn-dark"><?= icon('journal-plus') ?> Veresiye ekle</a>
    <?php endif ?>
    <?php if (can('credit.collect')): ?>
        <a href="/musteriler/<?= (int) $c['id'] ?>/tahsilat" class="btn btn-dark"><?= icon('cash-coin') ?> Tahsilat al</a>
    <?php endif ?>
    <?php if (can('sales.return')): ?>
        <a href="/musteriler/<?= (int) $c['id'] ?>/iade" class="btn btn-light"><?= icon('arrow-counterclockwise') ?> İade al</a>
    <?php endif ?>
    <a href="/musteriler/<?= (int) $c['id'] ?>/ekstre" class="btn btn-light"><?= icon('file-earmark-pdf') ?> Ekstre ve paylaş</a>
    <?php if (can('quotes.manage')): ?>
        <a href="/teklifler/yeni?musteri=<?= (int) $c['id'] ?>" class="btn btn-light" aria-label="Teklif hazırla"><?= icon('file-earmark-text') ?><span class="d-none d-sm-inline">Teklif hazırla</span></a>
    <?php endif ?>
    <?php if (can('customers.manage')): ?>
        <a href="/musteriler/<?= (int) $c['id'] ?>/duzenle" class="btn btn-light" aria-label="Düzenle"><?= icon('pencil') ?><span class="d-none d-sm-inline">Düzenle</span></a>
    <?php endif ?>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header d-flex align-items-center gap-2">
                <span>Hesap hareketleri</span>
                <form method="get" class="ms-auto d-flex gap-2 align-items-center">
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
                        $isDebit = (float) $r['debit'] > 0; ?>
                        <a href="/hareket/<?= (int) $r['id'] ?>" class="ledger-row">
                            <span class="ledger-date"><?= e(date_tr($r['trans_date'])) ?></span>
                            <span class="ledger-desc">
                                <strong><?= e(Ledger::TYPES[$r['type']]) ?><?= $r['payment_method'] ? ' · ' . e(Ledger::METHODS[$r['payment_method']] ?? '') : '' ?></strong>
                                <small><?= e($r['description'] ?: $r['doc_no']) ?><?= $r['due_date'] ? ' · Vade ' . e(date_tr($r['due_date'])) : '' ?></small>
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
        <?php if (can('cheques.view') && \App\Core\DB::tableExists('cheques')):
            $custCheques = array_filter(\App\Services\Cheques::search(['customer_id' => (int) $c['id']]), fn ($x) => in_array($x['status'], ['portfolio', 'deposited', 'endorsed', 'bounced'], true) && ($x['status'] === 'bounced' || $x['due_date'] >= date('Y-m-d', strtotime('-30 days'))));
            if ($custCheques): ?>
            <div class="card mb-3">
                <div class="card-header">Müşteriden alınan çek / senetler</div>
                <div class="list-group list-group-flush">
                    <?php foreach ($custCheques as $x): ?>
                        <?= \App\Core\View::partial('cheques/_row', ['c' => $x, 'showDate' => true]) ?>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif; endif ?>
        <?php if ($aging['open']): ?>
            <div class="card mb-3">
                <div class="card-header">Ödenmemiş veresiyeler</div>
                <div class="list-group list-group-flush small">
                    <?php foreach (array_reverse($aging['open']) as $o): ?>
                        <a href="/hareket/<?= (int) $o['id'] ?>" class="list-group-item list-group-item-action d-flex justify-content-between gap-2">
                            <span>
                                <?= e(date_tr($o['trans_date'])) ?>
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
                    <dt>Borç limiti</dt><dd><?= $limit ? e(money($limit)) : 'Yok' ?></dd>
                    <dt>Ödeme süresi</dt><dd><?= e((string) Ledger::defaultTermDays($c)) ?> gün<?= $c['payment_days'] === null ? ' <small class="text-secondary">(genel)</small>' : '' ?></dd>
                    <?php if ($c['tax_number']): ?><dt>Vergi no</dt><dd><?= e(trim($c['tax_office'] . ' ' . $c['tax_number'])) ?></dd><?php endif ?>
                    <?php if ($c['email']): ?><dt>E-posta</dt><dd class="text-break"><?= e($c['email']) ?></dd><?php endif ?>
                    <?php if ($c['address']): ?><dt>Adres</dt><dd><?= nl2br(e($c['address'])) ?></dd><?php endif ?>
                    <dt>Kayıt</dt><dd><?= e(date_tr($c['created_at'])) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
