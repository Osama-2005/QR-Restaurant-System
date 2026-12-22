<?php

declare(strict_types=1);

namespace DineFlow\Services;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderStatus;
use DineFlow\Repositories\OrderRepositoryInterface;
use InvalidArgumentException;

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
                $order->getStatus()->isActive()
        );

        usort(
            $orders,
            static fn (Order $first, Order $second): int =>
                $first->getNumber() <=> $second->getNumber()
        );

        return array_values($orders);
    }

    /**
     * Move an order to the next status. Any other change (skipping a step, going back,
     * or changing a finished order) is refused.
     * Returns false when the order was changed by someone else in the meantime.
     */
    public function changeStatus(int $orderId, OrderStatus $from, OrderStatus $to): bool
    {
        if ($from->next() !== $to) {
            throw new InvalidArgumentException(
                'An order cannot change from ' . $from->value . ' to ' . $to->value . '.'
            );
        }

        return $this->repository->updateStatus($orderId, $from, $to);
    }
}
