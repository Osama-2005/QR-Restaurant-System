<?php

declare(strict_types=1);

namespace DineFlow\Services;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderStatus;
use DineFlow\Repositories\OrderRepositoryInterface;

final class KitchenOrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $repository
    ) {
    }

    public function getActiveOrders(): array
    {
        $orders = array_filter(
            $this->repository->findAll(),
            static fn (Order $order): bool =>
                $order->getStatus() !== OrderStatus::COMPLETED
        );

        usort(
            $orders,
            static fn (Order $first, Order $second): int =>
                $first->getNumber() <=> $second->getNumber()
        );

        return array_values($orders);
    }
}
