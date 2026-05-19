<?php

declare(strict_types=1);

namespace App\Interface;

use App\ValueObject\Currency;
use App\ValueObject\Money;

/**
 * Contract for currency conversion.
 */
interface CurrencyConverterInterface
{
    /**
     * Convert a Money amount to the target currency.
     *
     * @throws \App\Exception\ExchangeRateUnavailableException
     */
    public function convert(Money $money, Currency $targetCurrency): Money;
}
