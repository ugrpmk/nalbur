<?php
use App\Core\View;
use App\Services\Returns;

$n2 = fn ($v) => number_format((float) $v, 2, ',', '.');
?>
<?= View::partial('sales/_receipt_head', ['docTitle' => 'İade ' . $r['return_no'], 'company' => $company]) ?>
    <div class="c b big">İADE FİŞİ</div>
    <div class="row"><span><?= e(date('d.m.Y H:i', strtotime($r['returned_at']))) ?></span><span><?= e($r['return_no']) ?></span></div>
    <div>Satış fişi: <?= e($r['sale_no']) ?> (<?= e(date('d.m.Y', strtotime($r['sold_at']))) ?>)</div>
    <?php if ($r['customer_name']): ?><div>Müşteri: <?= e($r['customer_name']) ?></div><?php endif ?>
    <hr>
    <table>
        <?php foreach ($items as $it): ?>
            <tr class="it"><td colspan="2"><?= e($it['name']) ?></td></tr>
            <tr class="sub">
                <td><?= e(qty_format($it['quantity'])) ?><?= $it['unit'] ? ' ' . e($it['unit']) : '' ?> x <?= e($n2($it['unit_price'])) ?></td>
                <td class="r"><?= e($n2($it['line_total'])) ?></td>
            </tr>
        <?php endforeach ?>
    </table>
    <hr>
    <div class="row b big"><span>İADE TUTARI</span><span><?= e(money($r['total'])) ?></span></div>
    <div class="row"><span>Geri ödeme</span><span><?= e(Returns::METHODS[$r['refund_method']]) ?></span></div>
    <?php if ($r['reason']): ?><div class="sub">Neden: <?= e($r['reason']) ?></div><?php endif ?>
    <hr>
    <div class="c sub" style="margin-top: 4px;">Bilgi fişidir, mali değeri yoktur.</div>
    <div class="c sub"><?= e((string) $r['user_name']) ?></div>
</div>
<?php if ($autoPrint): ?>
<script>
window.addEventListener('load', () => setTimeout(() => window.print(), 150));
</script>
<?php endif ?>
</body>
</html>
