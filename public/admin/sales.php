<?php
declare(strict_types=1);
require __DIR__ . '/../../src/web.php';
requireMember(true);
$rows = query(
    "SELECT DATE_FORMAT(ordered_at, '%Y-%m') AS sales_month,
            COUNT(*) AS order_count,
            SUM(subtotal) AS item_total,
            SUM(coupon_discount) AS coupon_total,
            SUM(shipping) AS shipping_total,
            SUM(cool_fee) AS cool_total,
            SUM(gift_fee) AS gift_total,
            SUM(subtotal - coupon_discount + shipping + cool_fee + gift_fee) AS payment_total
     FROM orders
     GROUP BY DATE_FORMAT(ordered_at, '%Y-%m')
     ORDER BY sales_month DESC",
)->fetchAll();
pageStart('月別売上');
?>
<a class="back" href="/admin/index.php">← 商品管理</a>
<h1>月別売上</h1>
<?php if (!$rows): ?>
<p>売上データはありません。</p>
<?php else: ?>
<div class="tablewrap">
    <table>
        <thead>
            <tr>
                <th>注文月</th>
                <th>注文件数</th>
                <th>商品合計（税込）</th>
                <th>クーポン値引き合計（税込）</th>
                <th>送料合計（税込）</th>
                <th>クール便料金合計（税込）</th>
                <th>包装料合計（税込）</th>
                <th>お支払い合計（税込）</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
            <tr>
                <th scope="row"><?= h($row['sales_month']) ?></th>
                <td><?= number_format((int) $row['order_count']) ?>件</td>
                <td><?= yen((int) $row['item_total']) ?></td>
                <td><?= yen((int) $row['coupon_total']) ?></td>
                <td><?= yen((int) $row['shipping_total']) ?></td>
                <td><?= yen((int) $row['cool_total']) ?></td>
                <td><?= yen((int) $row['gift_total']) ?></td>
                <td><?= yen((int) $row['payment_total']) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>
<?php pageEnd(); ?>
