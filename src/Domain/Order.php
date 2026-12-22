<?php

declare(strict_types=1);

namespace DineFlow\Domain;

use InvalidArgumentException;

final class Order
{
    public function __construct(
        private readonly int $number,
        private readonly array $items,
        private readonly OrderStatus $status = OrderStatus::NEW
    ) {
        if ($this->number < 1) {
            throw new InvalidArgumentException('Order number must be positive.');
        }

        if (empty($this->items)) {
            throw new InvalidArgumentException('An order must contain at least one item.');
        }

        foreach ($this->items as $item) {
            if (!$item instanceof OrderItem) {
                throw new InvalidArgumentException('Invalid order item.');
            }
        }
    }

    public function getNumber(): int
    {
        return $this->number;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }
}
