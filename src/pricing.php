<?php
declare(strict_types=1);

function unitPrice(int $base, string $taxClass): int
{
    return intdiv($base * ($taxClass === '食品' ? 108 : 110), 100);
}

function shippingFee(int $subtotal): int
{
    return $subtotal >= 5000 ? 0 : 880;
}

function giftWrappingFee(bool $giftWrap): int
{
    return $giftWrap ? 330 : 0;
}

/**
 * @param list<array{chilled:int|string|bool}> $rows
 */
function coolDeliveryFee(array $rows): int
{
    foreach ($rows as $row) {
        if (!empty($row['chilled'])) {
            return 330;
        }
    }

    return 0;
}

/**
 * @param list<array{unit:int,quantity:int,tax_class:string}> $rows
 */
function couponDiscount(array $rows, string $couponCode): int
{
    if ($couponCode === '') {
        return 0;
    }
    if ($couponCode !== 'SANUKI10') {
        throw new DomainException('クーポンコードを確認してください。');
    }

    $eligibleSubtotal = 0;
    foreach ($rows as $row) {
        if ($row['tax_class'] !== 'お酒') {
            $eligibleSubtotal += $row['unit'] * $row['quantity'];
        }
    }

    return intdiv($eligibleSubtotal, 10);
}
