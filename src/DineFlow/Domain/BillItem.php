<?php

declare(strict_types=1);

namespace DineFlow\Domain;

use InvalidArgumentException;

final class BillItem
{
    public function __construct(
        private readonly string $id,
        private readonly string $name,
        private readonly int $unitPriceCents,
        private readonly int $quantity
    ) {
        if (trim($id) === '' || trim($name) === '') {
            throw new InvalidArgumentException('Item ID and name are required.');
        }

        if ($unitPriceCents < 0 || $quantity < 1) {
            throw new InvalidArgumentException('Invalid item price or quantity.');
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getLineTotalCents(): int
    {
        return $this->unitPriceCents * $this->quantity;
    }
}
