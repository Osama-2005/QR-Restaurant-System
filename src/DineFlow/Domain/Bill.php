<?php

declare(strict_types=1);

namespace DineFlow\Domain;

use InvalidArgumentException;

final class Bill
{
    public function __construct(
        private readonly string $id,
        private readonly array $items
    ) {
        if (trim($id) === '' || empty($items)) {
            throw new InvalidArgumentException('A bill must have an ID and items.');
        }

        $ids = [];

        foreach ($items as $item) {
            if (!$item instanceof BillItem) {
                throw new InvalidArgumentException('Invalid bill item.');
            }

            if (in_array($item->getId(), $ids, true)) {
                throw new InvalidArgumentException('Bill item IDs must be unique.');
            }

            $ids[] = $item->getId();
        }
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getItems(): array
    {
        return $this->items;
    }

    public function getTotalCents(): int
    {
        return array_sum(
            array_map(
                static fn(BillItem $item): int => $item->getLineTotalCents(),
                $this->items
            )
        );
    }
}
