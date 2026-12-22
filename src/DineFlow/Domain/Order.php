<?php

declare(strict_types=1);

namespace DineFlow\Domain;

use InvalidArgumentException;

final class Order
{
    public function __construct(
        private readonly int $number,
        private readonly array $items,
        private readonly OrderStatus $status = OrderStatus::PENDING,
        // Optional extra data read from the database (null for orders built without it)
        private readonly ?int $tableNumber = null,
        private readonly ?string $createdAt = null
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

    public function getTableNumber(): ?int
    {
        return $this->tableNumber;
    }

    /** Creation time as text "Y-m-d H:i:s" (Jordan time), or null. */
    public function getCreatedAt(): ?string
    {
        return $this->createdAt;
    }
}
