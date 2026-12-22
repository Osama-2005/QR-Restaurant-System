<?php

declare(strict_types=1);

namespace DineFlow\Domain;

final class SalesReport
{
    public function __construct(
        private readonly int $totalSalesCents,
        private readonly int $orderCount,
        private readonly float $averageOrderValueCents,
        private readonly array $topItems,
        private readonly array $dailySales
    ) {
    }

    public function getTotalSalesCents(): int
    {
        return $this->totalSalesCents;
    }

    public function getOrderCount(): int
    {
        return $this->orderCount;
    }

    public function getAverageOrderValueCents(): float
    {
        return $this->averageOrderValueCents;
    }

    public function getTopItems(): array
    {
        return $this->topItems;
    }

    public function getDailySales(): array
    {
        return $this->dailySales;
    }
}
