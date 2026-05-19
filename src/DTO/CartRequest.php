<?php

declare(strict_types=1);

namespace App\DTO;

use App\Exception\InvalidCartRequestException;
use App\ValueObject\Currency;

/**
 * Data Transfer Object representing an incoming cart checkout request.
 * Immutable after construction.
 */
final class CartRequest
{
    /** @var CartItem[] */
    private readonly array $items;
    private readonly Currency $checkoutCurrency;

    /**
     * @param CartItem[] $items
     */
    public function __construct(array $items, Currency $checkoutCurrency)
    {
        if (empty($items)) {
            throw new InvalidCartRequestException('Cart must contain at least one item.');
        }

        foreach ($items as $item) {
            if (!$item instanceof CartItem) {
                throw new InvalidCartRequestException(
                    'All cart items must be instances of CartItem.'
                );
            }
        }

        $this->items = $items;
        $this->checkoutCurrency = $checkoutCurrency;
    }

    /**
     * @return CartItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function getCheckoutCurrency(): Currency
    {
        return $this->checkoutCurrency;
    }

    /**
     * Build a CartRequest from raw decoded JSON payload.
     *
     * @param array{items?: array, checkoutCurrency?: string} $payload
     */
    public static function fromArray(array $payload): self
    {
        if (!isset($payload['items']) || !is_array($payload['items']) || empty($payload['items'])) {
            throw new InvalidCartRequestException(
                'Payload must contain a non-empty "items" object.'
            );
        }

        if (empty($payload['checkoutCurrency'])) {
            throw new InvalidCartRequestException(
                'Payload must contain a "checkoutCurrency" field.'
            );
        }

        $items = [];
        foreach ($payload['items'] as $itemId => $itemData) {
            if (!is_array($itemData)) {
                throw new InvalidCartRequestException(
                    sprintf('Item "%s" data must be an object.', $itemId)
                );
            }
            $items[] = CartItem::fromArray((string) $itemId, $itemData);
        }

        $checkoutCurrency = new Currency((string) $payload['checkoutCurrency']);

        return new self($items, $checkoutCurrency);
    }
}
