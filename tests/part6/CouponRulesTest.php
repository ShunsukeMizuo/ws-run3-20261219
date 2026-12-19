<?php
declare(strict_types=1);

require_once __DIR__ . '/../part2/WorkshopOrderTestCase.php';

final class CouponRulesTest extends WorkshopOrderTestCase
{
    public function testCouponDiscountUsesRoundedUnitPriceBeforeQuantity(): void
    {
        $cart = [6 => 3];
        $rows = cartRows($cart);
        $id = createOrder(
            1,
            $cart,
            bin2hex(random_bytes(16)),
            cartSignature($rows),
            '見本のお届け先',
            '',
            '',
            false,
            'SANUKI10',
        );
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();

        self::assertSame(4146, (int) $order['subtotal']);
        self::assertSame(414, (int) $order['coupon_discount']);
        self::assertSame(880, (int) $order['shipping']);
        self::assertSame(4612, orderConfirmation(1, $order)['total']);
    }

    public function testCouponDoesNotDiscountAlcoholOnlyBasket(): void
    {
        $cart = [7 => 1];
        $rows = cartRows($cart);
        $id = createOrder(
            1,
            $cart,
            bin2hex(random_bytes(16)),
            cartSignature($rows),
            '見本のお届け先',
            '',
            '',
            false,
            'SANUKI10',
        );
        $order = query('SELECT * FROM orders WHERE id=?', [$id])->fetch();

        self::assertSame(0, (int) $order['coupon_discount']);
        self::assertSame(3080, orderConfirmation(1, $order)['total']);
    }

    public function testRejectsUnknownCouponWithoutCreatingOrderOrChangingStock(): void
    {
        $cart = [1 => 1];
        $rows = cartRows($cart);

        try {
            createOrder(
                1,
                $cart,
                bin2hex(random_bytes(16)),
                cartSignature($rows),
                '見本のお届け先',
                '',
                '',
                false,
                'UNKNOWN',
            );
            self::fail('無効なクーポンは注文できない');
        } catch (DomainException $error) {
            self::assertSame('クーポンコードを確認してください。', $error->getMessage());
        }

        self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
        self::assertSame(50, (int) query('SELECT stock FROM products WHERE id=?', [1])->fetchColumn());
    }
}
