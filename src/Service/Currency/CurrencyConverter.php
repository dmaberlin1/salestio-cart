<?php

declare(strict_types=1);

namespace App\Service\Currency;

use App\Interface\CurrencyConverterInterface;
use App\Interface\ExchangeRateProviderInterface;
use App\ValueObject\Currency;
use App\ValueObject\Money;

/**
 * Converts monetary amounts between currencies using the injected rate provider.
 */
final class CurrencyConverter implements CurrencyConverterInterface
{
    public function __construct(
        private readonly ExchangeRateProviderInterface $rateProvider,
    ) {
    }

    public function convert(Money $money, Currency $targetCurrency): Money
    {
        // No conversion needed if currencies match
        if ($money->getCurrency()->equals($targetCurrency)) {
            return $money;
        }

        $rate = $this->rateProvider->getRate($money->getCurrency(), $targetCurrency);

        return $rate->convert($money);
    }
}
