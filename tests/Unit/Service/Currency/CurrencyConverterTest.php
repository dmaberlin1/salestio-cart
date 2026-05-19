<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service\Currency;

use App\Interface\ExchangeRateProviderInterface;
use App\Service\Currency\CurrencyConverter;
use App\ValueObject\Currency;
use App\ValueObject\ExchangeRate;
use App\ValueObject\Money;
use PHPUnit\Framework\TestCase;

final class CurrencyConverterTest extends TestCase
{
    public function testConvertsUsingRateProvider(): void
    {
        $eur = new Currency('EUR');
        $jpy = new Currency('JPY');

        $rate     = new ExchangeRate($eur, $jpy, 160.50);
        $provider = $this->createMock(ExchangeRateProviderInterface::class);
        $provider->method('getRate')->with($eur, $jpy)->willReturn($rate);

        $converter = new CurrencyConverter($provider);
        $result    = $converter->convert(new Money(1.0, $eur), $jpy);

        $this->assertSame(160.50, $result->getAmount());
        $this->assertSame('JPY', $result->getCurrency()->getCode());
    }

    public function testSkipsConversionWhenSameCurrency(): void
    {
        $eur      = new Currency('EUR');
        $provider = $this->createMock(ExchangeRateProviderInterface::class);
        $provider->expects($this->never())->method('getRate');

        $converter = new CurrencyConverter($provider);
        $money     = new Money(50.0, $eur);
        $result    = $converter->convert($money, $eur);

        $this->assertSame(50.0, $result->getAmount());
    }
}
