<?php
declare(strict_types=1);

require_once __DIR__ . '/../../part2/WorkshopOrderTestCase.php';
require_once __DIR__ . '/../../../src/order-detail.php';

final class OrderDetailTest extends WorkshopOrderTestCase
{
    public function testSampleOrderIsAvailableOnlyToItsOwner(): void
    {
        $owner = ['id' => 1, 'email' => 'member-a@example.test', 'name' => '会員A'];
        $otherMember = ['id' => 2, 'email' => 'member-b@example.test', 'name' => '会員B'];

        $order = loadOrderDetail($owner, 1001);

        self::assertNotNull($order);
        self::assertSame(1, (int) $order['member_id']);
        self::assertNull(loadOrderDetail($otherMember, 1001));
        self::assertNull(orderConfirmation(2, $order));
    }

    public function testNewOrderIsAvailableOnlyToItsOwnerAndEscapesNoteTags(): void
    {
        $owner = ['id' => 1, 'email' => 'member-a@example.test', 'name' => '会員A'];
        $otherMember = ['id' => 2, 'email' => 'member-b@example.test', 'name' => '会員B'];
        $cart = [1 => 1];
        $rows = cartRows($cart);
        $note = '<b>新しいメモ</b> & "配送"';
        $id = createOrder(
            1,
            $cart,
            bin2hex(random_bytes(16)),
            cartSignature($rows),
            '見本のお届け先',
            '',
            $note,
        );

        $order = loadOrderDetail($owner, $id);

        self::assertNotNull($order);
        self::assertSame($note, $order['note']);
        self::assertSame('&lt;b&gt;新しいメモ&lt;/b&gt; &amp; &quot;配送&quot;', orderNoteHtml($order['note']));
        self::assertNull(loadOrderDetail($otherMember, $id));
    }

    public function testNewOrderWithEmptyNoteIsNotReplacedByArchivedSampleNote(): void
    {
        $owner = ['id' => 1, 'email' => 'member-a@example.test', 'name' => '会員A'];
        $cart = [1 => 1];
        $rows = cartRows($cart);
        $id = createOrder(
            1,
            $cart,
            bin2hex(random_bytes(16)),
            cartSignature($rows),
            '見本のお届け先',
            '',
            '',
        );

        $order = loadOrderDetail($owner, $id);

        self::assertNotNull($order);
        self::assertSame('', $order['note']);
    }

    public function testSampleNoteTagsAreEscapedAsLiteralText(): void
    {
        $owner = ['id' => 1, 'email' => 'member-a@example.test', 'name' => '会員A'];
        $order = loadOrderDetail($owner, 1001);

        self::assertNotNull($order);
        self::assertSame(
            '&lt;b&gt;割れ物注意&lt;/b&gt;でお願いします',
            orderNoteHtml($order['note']),
        );
    }
}
