<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderItem;
use DineFlow\Domain\OrderStatus;

/**
 * Fixed demo orders kept in memory. Used by the unit tests (the kitchen page uses PdoOrderRepository).
 */
final class SampleOrderRepository implements OrderRepositoryInterface
{
    /** @var Order[] */
    private array $orders;

    public function __construct()
    {
        $this->orders = [
            new Order(
                101,
                [
                    new OrderItem('Chicken Burger', 2),
                    new OrderItem('Fries', 1),
                    new OrderItem('Cola', 2)
                ],
                OrderStatus::PENDING,
                3,
                '2026-01-01 12:00:00'
            ),

            new Order(
                102,
                [
                    new OrderItem('Margherita Pizza', 1),
                    new OrderItem('Garlic Bread', 2)
                ],
                OrderStatus::PREPARING,
                5,
                '2026-01-01 12:05:00'
            ),

            new Order(
                103,
                [
                    new OrderItem('Beef Burger', 1)
                ],
                OrderStatus::SERVED,
                1,
                '2026-01-01 11:50:00'
            )
        ];
    }

    public function findAll(): array
    {
        return $this->orders;
    }

    public function updateStatus(int $orderId, OrderStatus $from, OrderStatus $to): bool
    {
        foreach ($this->orders as $index => $order) {
            if ($order->getNumber() === $orderId && $order->getStatus() === $from) {
                // Order is immutable, so the changed order replaces the old one
                $this->orders[$index] = new Order(
                    $order->getNumber(),
                    $order->getItems(),
                    $to,
                    $order->getTableNumber(),
                    $order->getCreatedAt()
                );

                return true;
            }
        }

        return false;
    }
}
