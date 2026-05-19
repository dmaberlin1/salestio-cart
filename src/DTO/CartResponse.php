<?php

declare(strict_types=1);

namespace App\DTO;

use App\ValueObject\Money;

/**
 * Data Transfer Object for the cart checkout response.
 */
final class CartResponse
{
    public function __construct(
        private readonly Money $checkoutPrice,
    ) {
    }

    public function getCheckoutPrice(): Money
    {
        return $this->checkoutPrice;
    }

    /**
     * Serialize to array for JSON response.
     * Amount is rounded to 2 decimal places as per spec.
     */
    public function toArray(): array
    {
        $rounded = $this->checkoutPrice->round(2);

        return [
            'checkoutPrice'    => $rounded->getAmount(),
            'checkoutCurrency' => $rounded->getCurrency()->getCode(),
        ];
    }
}
