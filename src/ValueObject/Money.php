<?php

declare(strict_types=1);

namespace App\ValueObject;

use App\Exception\InvalidMoneyException;

/**
 * Immutable value object representing a monetary amount in a specific currency.
 * Uses float internally but enforces non-negative amounts.
 *
 * Note: For production financial systems, consider using bcmath or
 * a dedicated money library (e.g., moneyphp/money) to avoid float precision issues.
 */
final class Money
{
    private readonly float $amount;
    private readonly Currency $currency;

    public function __construct(float $amount, Currency $currency)
    {
        if ($amount < 0) {
            throw new InvalidMoneyException(
                sprintf('Monetary amount cannot be negative, got: %f', $amount)
            );
        }

        $this->amount = $amount;
        $this->currency = $currency;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getCurrency(): Currency
    {
        return $this->currency;
    }

    /**
     * Add another Money value. Both must share the same currency.
     */
    public function add(self $other): self
    {
        if (!$this->currency->equals($other->currency)) {
            throw new InvalidMoneyException(
                sprintf(
                    'Cannot add money of different currencies: %s and %s',
                    $this->currency,
                    $other->currency
                )
            );
        }

        return new self($this->amount + $other->amount, $this->currency);
    }

    /**
     * Multiply by a scalar (e.g., quantity or exchange rate).
     */
    public function multiply(float $factor): self
    {
        return new self($this->amount * $factor, $this->currency);
    }

    /**
     * Round to N decimal places.
     */
    public function round(int $precision = 2): self
    {
        return new self(round($this->amount, $precision), $this->currency);
    }

    public function __toString(): string
    {
        return sprintf('%s %.2f', $this->currency, $this->amount);
    }
}
