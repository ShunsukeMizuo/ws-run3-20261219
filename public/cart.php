<?php
declare(strict_types=1);
require __DIR__ . '/../src/web.php';
require __DIR__ . '/../src/orders.php';
$_SESSION['cart'] ??= [];
$error = '';
$couponInput = input($_SESSION, 'coupon_code');
if (isPost()) {
    $id = integer(input($_POST, 'id')) ?? 0;
    $item = product($id);
    $action = input($_POST, 'action');
    $quantity = integer(input($_POST, 'quantity'), 0);
    if ($action === 'gift') {
        $_SESSION['gift_wrap'] = input($_POST, 'gift_wrap') === '1';
    } elseif ($action === 'coupon') {
        $couponInput = strtoupper(input($_POST, 'coupon_code'));
        if ($couponInput === '') {
            unset($_SESSION['coupon_code']);
        } elseif ($couponInput !== 'SANUKI10') {
            $error = 'クーポンコードを確認してください。';
        } else {
            $_SESSION['coupon_code'] = $couponInput;
        }
    } elseif ($action === 'remove') {
        unset($_SESSION['cart'][$id]);
    } elseif (
        !$item ||
        $quantity === null ||
        $quantity < 1 ||
        !in_array($action, ['add', 'set'], true)
    ) {
        $error = '商品と数量を確認してください。';
    } else {
        $new = $action === 'add' ? ($_SESSION['cart'][$id] ?? 0) + $quantity : $quantity;
        if ($new > MAX_ORDER_QUANTITY) {
            $error = '同じ商品は1注文につき' . MAX_ORDER_QUANTITY . '個までです。';
        } elseif ($new > $item['stock']) {
            $error = '在庫を超える数量は指定できません。';
        } else {
            $_SESSION['cart'][$id] = $new;
        }
    }
    if ($error === '') {
        unset($_SESSION['checkout']);
        redirect('/cart.php');
    }
}
$rows = cartRows($_SESSION['cart']);
if (!$rows) {
    unset($_SESSION['gift_wrap'], $_SESSION['coupon_code']);
}
$couponCode = input($_SESSION, 'coupon_code');
pageStart('カート');
?>
<h1>カート</h1><?php if ($error): ?>
<p class="error" role="alert"><?= h($error) ?></p>
<?php endif; ?>
<?php if (!$rows): ?><p>カートは空です。</p>
<a href="/">商品を探す</a>
<?php else: $subtotal = 0; foreach ($rows as $row):
    $unit = unitPrice((int)$row['base_price'], $row['tax_class']);
    $subtotal += $unit * $row['quantity']; ?>
<article class="cartrow">
    <div class="photo thumb <?= h($row['photo']) ?>"></div>
    <div>
        <a href="/product.php?id=<?= $row['id'] ?>"><?= h($row['name']) ?></a>
        <p><?= yen($unit) ?> / 点</p>
    </div>
    <form class="inline" method="post"><?= csrfField() ?>
        <input type="hidden" name="id" value="<?= $row['id'] ?>">
        <label>数量
            <input type="number" name="quantity" min="1" max="<?= min(MAX_ORDER_QUANTITY, (int)$row['stock']) ?>" value="<?= $row['quantity'] ?>" required>
        </label>
        <button name="action" value="set" class="secondary">更新</button>
        <button name="action" value="remove" class="link" formnovalidate>削除</button>
    </form>
</article>
<?php endforeach;
$discount = couponDiscount($rows, $couponCode);
$discountedSubtotal = $subtotal - $discount;
$shipping = shippingFee($discountedSubtotal);
$coolFee = coolDeliveryFee($rows);
$giftFee = giftWrappingFee(!empty($_SESSION['gift_wrap']));
?>
<section class="summary">
    <p>商品合計 <b><?= yen($subtotal) ?></b></p>
    <form method="post" class="form"><?= csrfField() ?>
        <input type="hidden" name="action" value="coupon">
        <label>クーポンコード
            <input name="coupon_code" value="<?= h($couponInput) ?>" maxlength="32" autocomplete="off">
        </label>
        <button class="secondary">クーポンを適用</button>
    </form>
    <?php if ($couponCode !== ''): ?>
    <p>SANUKI10値引き <b>-<?= yen($discount) ?></b></p>
    <?php endif; ?>
    <p>クーポン適用後の商品合計 <b><?= yen($discountedSubtotal) ?></b></p>
    <?php if ($shipping > 0): ?>
    <p>割引後の商品合計があと<b><?= yen(5000 - $discountedSubtotal) ?></b>で送料無料です。</p>
    <?php else: ?>
    <p>送料無料です。</p>
    <?php endif; ?>
    <p>送料 <b><?= yen($shipping) ?></b></p>
    <p>クール便料金 <b><?= yen($coolFee) ?></b></p>
    <form method="post" class="form"><?= csrfField() ?>
        <input type="hidden" name="action" value="gift">
        <input type="hidden" name="gift_wrap" value="0">
        <label><input type="checkbox" name="gift_wrap" value="1" <?= !empty($_SESSION['gift_wrap']) ? 'checked' : '' ?>>
            お歳暮用のし付きギフト包装（税込330円）</label>
        <button class="secondary">包装設定を更新</button>
    </form>
    <p>ギフト包装料 <b><?= yen($giftFee) ?></b></p>
    <p>お支払い合計 <strong><?= yen($discountedSubtotal + $shipping + $coolFee + $giftFee) ?></strong></p>
    <a class="button" href="/checkout.php">注文手続きへ</a>
</section>
<?php endif; pageEnd(); ?>
