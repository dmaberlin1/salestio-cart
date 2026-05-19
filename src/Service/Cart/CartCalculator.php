<?php

declare(strict_types=1);

namespace App\Service\Cart;

use App\DTO\CartRequest;
use App\DTO\CartResponse;
use App\Interface\CartCalculatorInterface;
use App\Interface\CurrencyConverterInterface;
use App\ValueObject\Money;

/**
 * Calculates the total value of a shopping cart in the requested checkout currency.
 *
 * Algorithm:
 *  1. For each cart item, compute line total (unit price × quantity).
 *  2. Convert each line total to the checkout currency.
 *  3. Sum all converted line totals.
 *  4. Return the sum (caller is responsible for rounding at serialization time).
 */
final class CartCalculator implements CartCalculatorInterface
{
    public function __construct(
        private readonly CurrencyConverterInterface $currencyConverter,
    ) {
    }

    public function calculate(CartRequest $request): CartResponse
    {
        $checkoutCurrency = $request->getCheckoutCurrency();

        // Start with zero in the checkout currency
        $total = new Money(0.0, $checkoutCurrency);

        foreach ($request->getItems() as $item) {
            // 1. Compute line total in the item's own currency
            $lineTotal = $item->getLineTotal();

            // 2. Convert to checkout currency
            $converted = $this->currencyConverter->convert($lineTotal, $checkoutCurrency);

            // 3. Accumulate
            $total = $total->add($converted);
        }

        return new CartResponse($total);
    }
}
