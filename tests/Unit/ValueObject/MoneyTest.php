<?php

declare(strict_types=1);

namespace App\Tests\Unit\ValueObject;

use App\Exception\InvalidMoneyException;
use App\ValueObject\Currency;
use App\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    private Currency $eur;
    private Currency $usd;

    protected function setUp(): void
    {
        $this->eur = new Currency('EUR');
        $this->usd = new Currency('USD');
    }

    public function testCreatesMoneyWithPositiveAmount(): void
    {
        $money = new Money(49.99, $this->eur);
        $this->assertSame(49.99, $money->getAmount());
        $this->assertSame('EUR', $money->getCurrency()->getCode());
    }

    public function testAllowsZeroAmount(): void
    {
        $money = new Money(0.0, $this->eur);
        $this->assertSame(0.0, $money->getAmount());
    }

    public function testThrowsForNegativeAmount(): void
    {
        $this->expectException(InvalidMoneyException::class);
        new Money(-1.0, $this->eur);
    }

    public function testAddSameCurrency(): void
    {
        $a = new Money(10.0, $this->eur);
        $b = new Money(5.5, $this->eur);
        $result = $a->add($b);
        $this->assertSame(15.5, $result->getAmount());
        $this->assertSame('EUR', $result->getCurrency()->getCode());
    }

    public function testAddThrowsForDifferentCurrencies(): void
    {
        $this->expectException(InvalidMoneyException::class);
        (new Money(10.0, $this->eur))->add(new Money(5.0, $this->usd));
    }

    public function testMultiply(): void
    {
        $money = new Money(12.0, $this->usd);
        $result = $money->multiply(3.0);
        $this->assertSame(36.0, $result->getAmount());
    }

    public function testRound(): void
    {
        $money = new Money(82.1825, $this->eur);
        $rounded = $money->round(2);
        $this->assertSame(82.18, $rounded->getAmount());
    }

    public function testToString(): void
    {
        $money = new Money(49.99, $this->eur);
        $this->assertSame('EUR 49.99', (string) $money);
    }
}
