<?php
declare(strict_types=1);

function orderConfirmation(int $viewerId, array $order): ?array
{
    if ($viewerId < 1 || (int) ($order['member_id'] ?? 0) !== $viewerId) {
        return null;
    }

    return [
        'order' => $order,
        'coupon_discount' => (int) ($order['coupon_discount'] ?? 0),
        'total' => (int) $order['subtotal'] -
            (int) ($order['coupon_discount'] ?? 0) +
            (int) $order['shipping'] +
        (int) ($order['cool_fee'] ?? 0) +
            (int) ($order['gift_fee'] ?? 0),
        'delivery_note' => $order['note'],
    ];
}
