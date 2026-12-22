<?php

declare(strict_types=1);

namespace DineFlow\Domain;

use InvalidArgumentException;

final class SaleItem
{
    public function __construct(
        private readonly string $name,
        private readonly int $unitPriceCents,
        private readonly int $quantity
    ) {
        if (trim($name) === '') {
            throw new InvalidArgumentException('Item name is required.');
        }

        if ($unitPriceCents < 0 || $quantity < 1) {
            throw new InvalidArgumentException('Invalid price or quantity.');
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

    public function getSubtotalCents(): int
    {
        return $this->unitPriceCents * $this->quantity;
    }
}
