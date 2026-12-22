<?php

declare(strict_types=1);

namespace DineFlow\Domain;

use InvalidArgumentException;

final class SalesOrder
{
    public function __construct(
        private readonly int $orderNumber,
        private readonly string $orderDate,
        private readonly array $items
    ) {
        if ($orderNumber < 1 || trim($orderDate) === '') {
            throw new InvalidArgumentException('Invalid sales order details.');
        }

        if (empty($items)) {
            throw new InvalidArgumentException('A sales order must contain items.');
        }

        foreach ($items as $item) {
            if (!$item instanceof SaleItem) {
                throw new InvalidArgumentException('Invalid sales order item.');
            }
        }
    }

    public function getOrderNumber(): int
    {
        return $this->orderNumber;
    }

    public function getOrderDate(): string
    {
        return $this->orderDate;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getTotalCents(): int
    {
        return array_sum(
            array_map(
                static fn(SaleItem $item): int => $item->getSubtotalCents(),
                $this->items
            )
        );
    }
}
