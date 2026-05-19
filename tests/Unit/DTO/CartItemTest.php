<?php

declare(strict_types=1);

namespace App\Tests\Unit\DTO;

use App\DTO\CartItem;
use App\Exception\InvalidCartItemException;
use App\ValueObject\Currency;
use App\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class CartItemTest extends TestCase
{
    public function testCreatesCartItemCorrectly(): void
    {
        $money = new Money(49.99, new Currency('EUR'));
        $item  = new CartItem('42', $money, 1);

        $this->assertSame('42', $item->getId());
        $this->assertSame(49.99, $item->getUnitPrice()->getAmount());
        $this->assertSame(1, $item->getQuantity());
    }

    public function testLineTotalCalculation(): void
    {
        $money = new Money(12.0, new Currency('USD'));
        $item  = new CartItem('55', $money, 3);

        $this->assertSame(36.0, $item->getLineTotal()->getAmount());
    }

    public function testThrowsForZeroQuantity(): void
    {
        $this->expectException(InvalidCartItemException::class);
        new CartItem('1', new Money(10.0, new Currency('EUR')), 0);
    }

    public function testThrowsForNegativeQuantity(): void
    {
        $this->expectException(InvalidCartItemException::class);
        new CartItem('1', new Money(10.0, new Currency('EUR')), -1);
    }

    public function testThrowsForEmptyId(): void
    {
        $this->expectException(InvalidCartItemException::class);
        new CartItem('', new Money(10.0, new Currency('EUR')), 1);
    }

    public function testFromArrayCreatesItem(): void
    {
        $item = CartItem::fromArray('42', [
            'currency' => 'EUR',
            'price'    => 49.99,
            'quantity' => 1,
        ]);

        $this->assertSame('42', $item->getId());
        $this->assertSame(49.99, $item->getUnitPrice()->getAmount());
        $this->assertSame('EUR', $item->getUnitPrice()->getCurrency()->getCode());
        $this->assertSame(1, $item->getQuantity());
    }

    public function testFromArrayThrowsForMissingCurrency(): void
    {
        $this->expectException(InvalidCartItemException::class);
        CartItem::fromArray('42', ['price' => 10.0, 'quantity' => 1]);
    }

    public function testFromArrayThrowsForNegativePrice(): void
    {
        $this->expectException(InvalidCartItemException::class);
        CartItem::fromArray('42', ['currency' => 'USD', 'price' => -1.0, 'quantity' => 1]);
    }

    public function testFromArrayThrowsForInvalidQuantity(): void
    {
        $this->expectException(InvalidCartItemException::class);
        CartItem::fromArray('42', ['currency' => 'USD', 'price' => 10.0, 'quantity' => 0]);
    }
}
