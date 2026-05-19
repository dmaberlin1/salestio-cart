<?php

declare(strict_types=1);

namespace App\Interface;

use App\DTO\CartRequest;
use App\DTO\CartResponse;

/**
 * Contract for cart total calculation.
 */
interface CartCalculatorInterface
{
    /**
     * Calculate the total cart value in the checkout currency.
     *
     * @throws \App\Exception\ExchangeRateUnavailableException
     */
    public function calculate(CartRequest $request): CartResponse;
}
