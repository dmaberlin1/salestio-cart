<?php

declare(strict_types=1);

namespace App\Tests\Unit\ValueObject;

use App\Exception\InvalidCurrencyException;
use App\ValueObject\Currency;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CurrencyTest extends TestCase
{
    public function testCreatesValidCurrency(): void
    {
        $currency = new Currency('EUR');
        $this->assertSame('EUR', $currency->getCode());
    }

    public function testNormalizesToUppercase(): void
    {
        $currency = new Currency('eur');
        $this->assertSame('EUR', $currency->getCode());
    }

    public function testTrimsWhitespace(): void
    {
        $currency = new Currency('  USD  ');
        $this->assertSame('USD', $currency->getCode());
    }

    public function testToStringReturnsCode(): void
    {
        $this->assertSame('JPY', (string) new Currency('JPY'));
    }

    public function testEqualsReturnsTrueForSameCurrency(): void
    {
        $a = new Currency('EUR');
        $b = new Currency('eur');
        $this->assertTrue($a->equals($b));
    }

    public function testEqualsReturnsFalseForDifferentCurrency(): void
    {
        $a = new Currency('EUR');
        $b = new Currency('USD');
        $this->assertFalse($a->equals($b));
    }

    public function testThrowsForUnsupportedCurrency(): void
    {
        $this->expectException(InvalidCurrencyException::class);
        $this->expectExceptionMessageMatches('/XYZ/');
        new Currency('XYZ');
    }

    public function testThrowsForEmptyString(): void
    {
        $this->expectException(InvalidCurrencyException::class);
        new Currency('');
    }

    #[DataProvider('supportedCurrenciesProvider')]
    public function testAllSupportedCurrenciesAreAccepted(string $code): void
    {
        $currency = new Currency($code);
        $this->assertSame($code, $currency->getCode());
    }

    public static function supportedCurrenciesProvider(): array
    {
        return array_map(
            fn (string $code) => [$code],
            Currency::getSupportedCurrencies()
        );
    }
}
