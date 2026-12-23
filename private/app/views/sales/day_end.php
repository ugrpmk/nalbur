<?php
use App\Core\View;

$n2 = fn ($v) => number_format((float) $v, 2, ',', '.');
?>
<?= View::partial('sales/_receipt_head', ['docTitle' => 'Gün sonu ' . date_tr($date), 'company' => $company]) ?>
    <div class="c b big">GÜN SONU RAPORU</div>
    <div class="c"><?= e(date_tr($date)) ?> · Yazdırma <?= e(date('H:i')) ?></div>
    <hr>
    <div class="row"><span>Satış adedi</span><span><?= (int) $sum['n'] ?></span></div>
    <div class="row b"><span>Satış toplamı</span><span><?= $n2($sum['total']) ?></span></div>
    <?php if ((float) $sum['discount'] > 0): ?><div class="row"><span>Yapılan indirim</span><span><?= $n2($sum['discount']) ?></span></div><?php endif ?>
    <div class="row"><span>KDV</span><span><?= $n2($sum['vat']) ?></span></div>
    <hr>
    <div class="b">Ödeme şekline göre</div>
    <div class="row"><span>Nakit<?= $sum['returns']['cash'] > 0 ? '' : ' (kasada olmalı)' ?></span><span><?= $n2($sum['cash']) ?></span></div>
    <div class="row"><span>Kredi kartı</span><span><?= $n2($sum['card']) ?></span></div>
    <div class="row"><span>Havale / EFT</span><span><?= $n2($sum['transfer']) ?></span></div>
    <div class="row"><span>Veresiye</span><span><?= $n2($sum['credit']) ?></span></div>
    <?php $ret = $sum['returns']; if ($ret['n'] > 0): ?>
        <hr>
        <div class="b">Müşteri iadeleri (<?= (int) $ret['n'] ?>)</div>
        <div class="row b"><span>İade toplamı</span><span>-<?= $n2($ret['total']) ?></span></div>
        <?php foreach (['cash' => 'Nakit verilen', 'card' => 'Karta iade', 'transfer' => 'Havale ile', 'credit' => 'Veresiyeden düşülen'] as $k => $l):
            if ($ret[$k] > 0): ?><div class="row"><span><?= $l ?></span><span>-<?= $n2($ret[$k]) ?></span></div><?php endif;
        endforeach ?>
        <div class="row b"><span>Kasada olması gereken nakit</span><span><?= $n2($sum['cash_net']) ?></span></div>
    <?php endif ?>
    <?php if ($sum['cancelled_n'] > 0): ?>
        <hr>
        <div class="row"><span>İptal edilen (<?= (int) $sum['cancelled_n'] ?>)</span><span><?= $n2($sum['cancelled_total']) ?></span></div>
    <?php endif ?>
    <?php if ($showProfit && (float) $sum['total'] > 0): ?>
        <hr>
        <div class="row"><span>Maliyet (KDV hariç)</span><span><?= $n2($sum['cost']) ?></span></div>
        <div class="row b"><span>Brüt kâr</span><span><?= $n2($sum['profit']) ?></span></div>
    <?php endif ?>
    <?php if (count($users) > 1): ?>
        <hr>
        <div class="b">Kullanıcıya göre</div>
        <?php foreach ($users as $u): ?>
            <div class="row"><span><?= e($u['name']) ?> (<?= (int) $u['n'] ?>)</span><span><?= $n2($u['total']) ?></span></div>
        <?php endforeach ?>
    <?php endif ?>
    <hr>
    <div class="c sub">Veresiye tahsilatları bu rapora dahil değildir.</div>
</div>
<script>window.addEventListener('load', () => setTimeout(() => window.print(), 150));</script>
</body>
</html>
