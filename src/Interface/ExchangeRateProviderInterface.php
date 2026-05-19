<?php

declare(strict_types=1);

namespace App\Interface;

use App\ValueObject\Currency;
use App\ValueObject\ExchangeRate;

/**
 * Contract for exchange rate data providers.
 * Implementations may fetch from external APIs, databases, or use fixed test rates.
 */
interface ExchangeRateProviderInterface
{
    /**
     * Get the exchange rate to convert from $from to $to currency.
     *
     * @throws \App\Exception\ExchangeRateUnavailableException
     */
    public function getRate(Currency $from, Currency $to): ExchangeRate;
}
