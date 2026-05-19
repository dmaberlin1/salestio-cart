<?php

declare(strict_types=1);

namespace App\DTO;

use App\Exception\InvalidCartItemException;
use App\ValueObject\Currency;
use App\ValueObject\Money;

/**
 * Data Transfer Object representing a single item in the shopping cart.
 * Immutable after construction.
 */
final class CartItem
{
    private readonly string $id;
    private readonly Money $unitPrice;
    private readonly int $quantity;

    public function __construct(string $id, Money $unitPrice, int $quantity)
    {
        if (trim($id) === '') {
            throw new InvalidCartItemException('Cart item ID cannot be empty.');
        }

        if ($quantity <= 0) {
            throw new InvalidCartItemException(
                sprintf('Cart item quantity must be positive, got: %d for item "%s"', $quantity, $id)
            );
        }

        $this->id = $id;
        $this->unitPrice = $unitPrice;
        $this->quantity = $quantity;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getUnitPrice(): Money
    {
        return $this->unitPrice;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    /**
     * Total price for this line item (unit price × quantity), in original currency.
     */
    public function getLineTotal(): Money
    {
        return $this->unitPrice->multiply((float) $this->quantity);
    }

    /**
     * Build a CartItem from raw array data (e.g., parsed JSON).
     *
     * @param string $id
     * @param array{currency: string, price: float|int, quantity: int} $data
     */
    public static function fromArray(string $id, array $data): self
    {
        $requiredKeys = ['currency', 'price', 'quantity'];
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $data)) {
                throw new InvalidCartItemException(
                    sprintf('Cart item "%s" is missing required field: "%s"', $id, $key)
                );
            }
        }

        if (!is_numeric($data['price']) || (float) $data['price'] < 0) {
            throw new InvalidCartItemException(
                sprintf('Cart item "%s" has invalid price: %s', $id, $data['price'])
            );
        }

        if (!is_int($data['quantity']) || $data['quantity'] <= 0) {
            throw new InvalidCartItemException(
                sprintf('Cart item "%s" has invalid quantity: %s', $id, $data['quantity'])
            );
        }

        $currency = new Currency((string) $data['currency']);
        $money = new Money((float) $data['price'], $currency);

        return new self($id, $money, (int) $data['quantity']);
    }
}
