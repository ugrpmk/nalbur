<?php
use App\Core\View;
use App\Services\Quotes;
use App\Services\Sales;

$vat = Quotes::vatBreakdown($items);
$grossSum = array_sum(array_map(fn ($it) => round((float) $it['quantity'] * (float) $it['unit_price'], 2), $items));
$disc = round($grossSum - (float) $s['total'], 2);
?>
<?= View::partial('sales/_receipt_head', ['docTitle' => 'Fiş ' . $s['sale_no'], 'company' => $company]) ?>
    <div class="row"><span><?= e(date('d.m.Y H:i', strtotime($s['sold_at']))) ?></span><span>Fiş: <?= e($s['sale_no']) ?></span></div>
    <?php if ($s['customer_name']): ?><div>Müşteri: <?= e($s['customer_name']) ?></div><?php endif ?>
    <?php if ($s['status'] === 'cancelled'): ?><div class="cancel">İPTAL EDİLDİ</div><?php endif ?>
    <hr>
    <table>
        <?php foreach ($items as $it): ?>
            <tr class="it"><td colspan="2"><?= e($it['name']) ?></td></tr>
            <tr class="sub">
                <td><?= e(qty_format($it['quantity'])) ?><?= $it['unit'] ? ' ' . e($it['unit']) : '' ?> x <?= e(number_format((float) $it['unit_price'], 2, ',', '.')) ?></td>
                <td class="r"><?= e(number_format(round((float) $it['quantity'] * (float) $it['unit_price'], 2), 2, ',', '.')) ?></td>
            </tr>
        <?php endforeach ?>
    </table>
    <hr>
    <?php if ($disc >= 0.01): ?>
        <div class="row"><span>Ara toplam</span><span><?= e(number_format($grossSum, 2, ',', '.')) ?></span></div>
        <div class="row"><span>İndirim</span><span>-<?= e(number_format($disc, 2, ',', '.')) ?></span></div>
    <?php endif ?>
    <div class="row b big"><span>TOPLAM</span><span><?= e(money($s['total'])) ?></span></div>
    <?php if (setting('receipt.show_vat') === '1'): ?>
        <?php foreach ($vat as $rate => [$net, $v]): ?>
            <div class="row sub"><span>KDV %<?= e((string) $rate) ?> (matrah <?= e(number_format($net, 2, ',', '.')) ?>)</span><span><?= e(number_format($v, 2, ',', '.')) ?></span></div>
        <?php endforeach ?>
    <?php endif ?>
    <hr>
    <?php foreach (['paid_cash' => 'Nakit', 'paid_card' => 'Kredi kartı', 'paid_transfer' => 'Havale / EFT', 'paid_credit' => 'Veresiye (hesaba)'] as $k => $l):
        if ((float) $s[$k] > 0.004): ?>
            <div class="row"><span><?= $l ?></span><span><?= e(number_format((float) $s[$k], 2, ',', '.')) ?></span></div>
        <?php endif;
    endforeach ?>
    <?php if ($s['cash_received'] !== null && (float) $s['change_given'] > 0): ?>
        <div class="row"><span>Alınan</span><span><?= e(number_format((float) $s['cash_received'], 2, ',', '.')) ?></span></div>
        <div class="row b"><span>Para üstü</span><span><?= e(number_format((float) $s['change_given'], 2, ',', '.')) ?></span></div>
    <?php endif ?>
    <hr>
    <?php if (setting('receipt.footer')): ?><div class="c"><?= nl2br(e((string) setting('receipt.footer'))) ?></div><?php endif ?>
    <div class="c sub" style="margin-top: 4px;">Bilgi fişidir, mali değeri yoktur.</div>
    <div class="c sub"><?= e((string) $s['user_name']) ?></div>
</div>
<?php if ($autoPrint): ?>
<script>
window.addEventListener('load', () => setTimeout(() => window.print(), 150));
</script>
<?php endif ?>
</body>
</html>
