<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Cart;

use App\DTO\CartRequest;
use App\Interface\CurrencyConverterInterface;
use App\Service\Cart\CartCalculator;
use App\ValueObject\Currency;
use App\ValueObject\Money;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class CartCalculatorTest extends TestCase
{
    private CurrencyConverterInterface&MockObject $converter;
    private CartCalculator $calculator;

    protected function setUp(): void
    {
        $this->converter = $this->createMock(CurrencyConverterInterface::class);
        $this->calculator = new CartCalculator($this->converter);
    }

    /**
     * Test the exact example from the specification:
     *   Item 42: EUR 49.99 × 1 = EUR 49.99
     *   Item 55: USD 12 × 3 = USD 36.00 → EUR 33.18 (mocked)
     *   Total: EUR 83.17 → with precise mocking we verify accumulation logic
     */
    public function testCalculateSumsConvertedLineTotals(): void
    {
        $eur = new Currency('EUR');
        $usd = new Currency('USD');

        // Item 42: EUR 49.99 × 1 → already EUR, stays 49.99
        // Item 55: USD 12 × 3 = USD 36.00 → converter gives EUR 33.18

        $this->converter
            ->expects($this->exactly(2))
            ->method('convert')
            ->willReturnCallback(function (Money $money, Currency $target): Money {
                // EUR stays EUR
                if ($money->getCurrency()->equals($target)) {
                    return $money;
                }
                // USD 36 → EUR 33.18
                return new Money(33.18, $target);
            });

        $payload = [
            'items' => [
                '42' => ['currency' => 'EUR', 'price' => 49.99, 'quantity' => 1],
                '55' => ['currency' => 'USD', 'price' => 12.0,  'quantity' => 3],
            ],
            'checkoutCurrency' => 'EUR',
        ];

        $request  = CartRequest::fromArray($payload);
        $response = $this->calculator->calculate($request);
        $result   = $response->toArray();

        // 49.99 + 33.18 = 83.17
        $this->assertSame(83.17, $result['checkoutPrice']);
        $this->assertSame('EUR', $result['checkoutCurrency']);
    }

    public function testCalculateWithSingleItemSameCurrency(): void
    {
        $this->converter
            ->method('convert')
            ->willReturnCallback(fn (Money $money, Currency $target) => $money);

        $payload = [
            'items' => [
                '1' => ['currency' => 'USD', 'price' => 100.0, 'quantity' => 2],
            ],
            'checkoutCurrency' => 'USD',
        ];

        $request  = CartRequest::fromArray($payload);
        $response = $this->calculator->calculate($request);

        $this->assertSame(200.0, $response->toArray()['checkoutPrice']);
    }

    public function testCalculateRoundsToTwoDecimalPlaces(): void
    {
        // Simulate a conversion that results in a floating-point precision issue
        $this->converter
            ->method('convert')
            ->willReturn(new Money(0.1 + 0.2, new Currency('EUR'))); // classic float: 0.30000000000000004

        $payload = [
            'items' => [
                '1' => ['currency' => 'USD', 'price' => 1.0, 'quantity' => 1],
            ],
            'checkoutCurrency' => 'EUR',
        ];

        $request  = CartRequest::fromArray($payload);
        $response = $this->calculator->calculate($request);
        $result   = $response->toArray();

        // Should be rounded to exactly 2 decimal places
        $this->assertSame(round(0.1 + 0.2, 2), $result['checkoutPrice']);
    }
}
