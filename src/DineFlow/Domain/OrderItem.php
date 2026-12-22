<?php

declare(strict_types=1);

namespace DineFlow\Domain;

use InvalidArgumentException;

final class OrderItem
{
    public function __construct(
        private readonly string $name,
        private readonly int $quantity
    ) {
        if (trim($this->name) === '') {
            throw new InvalidArgumentException('Item name cannot be empty.');
        }

        if ($this->quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least one.');
        }
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }
}
