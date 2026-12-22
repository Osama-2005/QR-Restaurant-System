<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\SaleItem;
use DineFlow\Domain\SalesOrder;

final class SampleSalesRepository implements SalesRepositoryInterface
{
    public function findAll(): array
    {
        return [
            new SalesOrder(201, '2026-12-15', [
                new SaleItem('Chicken Burger', 1200, 2),
                new SaleItem('Fries', 500, 2),
                new SaleItem('Cola', 250, 2)
            ]),

            new SalesOrder(202, '2026-12-15', [
                new SaleItem('Margherita Pizza', 1500, 1),
                new SaleItem('Cola', 250, 1),
                new SaleItem('Garlic Bread', 650, 1)
            ]),

            new SalesOrder(203, '2026-12-16', [
                new SaleItem('Chicken Burger', 1200, 1),
                new SaleItem('Fries', 500, 1),
                new SaleItem('Lemonade', 300, 2)
            ]),

            new SalesOrder(204, '2026-12-17', [
                new SaleItem('Margherita Pizza', 1500, 2),
                new SaleItem('Cola', 250, 2),
                new SaleItem('Garlic Bread', 650, 1)
            ])
        ];
    }
}
