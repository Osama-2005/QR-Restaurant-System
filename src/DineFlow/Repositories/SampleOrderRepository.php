<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderItem;
use DineFlow\Domain\OrderStatus;

final class SampleOrderRepository implements OrderRepositoryInterface
{
    public function findAll(): array
    {
        return [
            new Order(
                101,
                [
                    new OrderItem('Chicken Burger', 2),
                    new OrderItem('Fries', 1),
                    new OrderItem('Cola', 2)
                ],
                OrderStatus::NEW
            ),

            new Order(
                102,
                [
                    new OrderItem('Margherita Pizza', 1),
                    new OrderItem('Garlic Bread', 2)
                ],
                OrderStatus::PREPARING
            ),

            new Order(
                103,
                [
                    new OrderItem('Beef Burger', 1)
                ],
                OrderStatus::COMPLETED
            )
        ];
    }
}
