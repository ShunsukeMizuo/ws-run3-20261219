<?php
declare(strict_types=1);

require_once __DIR__ . '/../../part2/WorkshopOrderTestCase.php';

final class OrderQuantityStockTest extends WorkshopOrderTestCase
{
    public function testAllowsTenUnitsAndReducesStock(): void
    {
        $order = $this->placeOrder([1 => 10]);
        $item = query(
            'SELECT quantity FROM order_items WHERE order_id = ? AND product_id = ?',
            [$order['id'], 1],
        )->fetch();

        self::assertSame(10, (int) $item['quantity']);
        self::assertSame(40, (int) query('SELECT stock FROM products WHERE id = ?', [1])->fetchColumn());
    }

    public function testAllowsTenUnitsEachOfTwoDifferentProductsInOneOrder(): void
    {
        $order = $this->placeOrder([1 => 10, 2 => 10]);
        $items = query(
            'SELECT product_id, quantity FROM order_items WHERE order_id = ? ORDER BY product_id',
            [$order['id']],
        )->fetchAll();

        self::assertSame(2, count($items));
        self::assertSame(1, (int) $items[0]['product_id']);
        self::assertSame(10, (int) $items[0]['quantity']);
        self::assertSame(2, (int) $items[1]['product_id']);
        self::assertSame(10, (int) $items[1]['quantity']);
        self::assertSame(40, (int) query('SELECT stock FROM products WHERE id = ?', [1])->fetchColumn());
        self::assertSame(20, (int) query('SELECT stock FROM products WHERE id = ?', [2])->fetchColumn());
    }

    public function testRejectsElevenUnitsWithoutCreatingOrderOrChangingStock(): void
    {
        $rejected = false;
        try {
            $this->placeOrder([1 => 11]);
        } catch (DomainException) {
            $rejected = true;
        }

        self::assertTrue($rejected, '11個の注文は拒否される');
        self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
        self::assertSame(50, (int) query('SELECT stock FROM products WHERE id = ?', [1])->fetchColumn());
    }

    public function testRejectsQuantityAboveStockWithoutCreatingOrderOrChangingStock(): void
    {
        query('UPDATE products SET stock = 2 WHERE id = ?', [1]);
        $rejected = false;
        try {
            $this->placeOrder([1 => 3]);
        } catch (DomainException) {
            $rejected = true;
        }

        self::assertTrue($rejected, '在庫を超える注文は拒否される');
        self::assertSame(0, (int) query('SELECT COUNT(*) FROM orders')->fetchColumn());
        self::assertSame(2, (int) query('SELECT stock FROM products WHERE id = ?', [1])->fetchColumn());
    }
}
