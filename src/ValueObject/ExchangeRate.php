<?php

declare(strict_types=1);

namespace App\ValueObject;

use App\Exception\InvalidExchangeRateException;

/**
 * Immutable value object representing an exchange rate between two currencies.
 * The rate expresses: 1 unit of base currency = rate units of target currency.
 */
final class ExchangeRate
{
    private readonly float $rate;
    private readonly Currency $baseCurrency;
    private readonly Currency $targetCurrency;

    public function __construct(Currency $baseCurrency, Currency $targetCurrency, float $rate)
    {
        if ($rate <= 0) {
            throw new InvalidExchangeRateException(
                sprintf('Exchange rate must be positive, got: %f', $rate)
            );
        }

        $this->baseCurrency = $baseCurrency;
        $this->targetCurrency = $targetCurrency;
        $this->rate = $rate;
    }

    public function getRate(): float
    {
        return $this->rate;
    }

    public function getBaseCurrency(): Currency
    {
        return $this->baseCurrency;
    }

    public function getTargetCurrency(): Currency
    {
        return $this->targetCurrency;
    }

    /**
     * Convert a Money amount from base currency to target currency.
     */
    public function convert(Money $money): Money
    {
        return new Money(
            $money->getAmount() * $this->rate,
            $this->targetCurrency
        );
    }

    public function inverse(): self
    {
        return new self($this->targetCurrency, $this->baseCurrency, 1 / $this->rate);
    }
}
