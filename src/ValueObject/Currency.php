<?php

declare(strict_types=1);

namespace App\ValueObject;

use App\Exception\InvalidCurrencyException;

/**
 * Immutable value object representing an ISO 4217 currency code.
 * Ensures only valid, supported currencies are used throughout the system.
 */
final class Currency
{
    /**
     * Supported ISO 4217 currency codes.
     * Extend this list to support additional currencies.
     */
    private const SUPPORTED_CURRENCIES = [
        'USD', 'EUR', 'JPY', 'GBP', 'AUD', 'CAD', 'CHF', 'CNY',
        'SEK', 'NZD', 'MXN', 'SGD', 'HKD', 'NOK', 'KRW', 'TRY',
        'RUB', 'INR', 'BRL', 'ZAR', 'PLN', 'DKK', 'CZK', 'HUF',
        'UAH', 'AED', 'SAR', 'THB', 'IDR', 'MYR', 'PHP', 'PKR',
    ];

    private readonly string $code;

    public function __construct(string $code)
    {
        $normalized = strtoupper(trim($code));

        if (!in_array($normalized, self::SUPPORTED_CURRENCIES, true)) {
            throw new InvalidCurrencyException(
                sprintf(
                    'Currency "%s" is not supported. Supported currencies: %s',
                    $code,
                    implode(', ', self::SUPPORTED_CURRENCIES)
                )
            );
        }

        $this->code = $normalized;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function equals(self $other): bool
    {
        return $this->code === $other->code;
    }

    public function __toString(): string
    {
        return $this->code;
    }

    public static function getSupportedCurrencies(): array
    {
        return self::SUPPORTED_CURRENCIES;
    }
}
