<?php

declare(strict_types=1);

namespace DineFlow\Domain;

use InvalidArgumentException;

final class BillSplitResult
{
    public function __construct(
        private readonly array $allocations,
        private readonly int $totalCents
    ) {
        if (array_sum($allocations) !== $totalCents) {
            throw new InvalidArgumentException(
                'Allocated shares must equal the bill total.'
            );
        }
    }

    public function getAllocations(): array
    {
        return $this->allocations;
    }

    public function getTotalCents(): int
    {
        return $this->totalCents;
    }
}
