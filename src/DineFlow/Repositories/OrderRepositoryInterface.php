<?php

declare(strict_types=1);

namespace DineFlow\Repositories;

use DineFlow\Domain\OrderStatus;

interface OrderRepositoryInterface
{
    /** Orders for the kitchen screen, oldest first. */
    public function findAll(): array;

    /**
     * Change the status of one order from $from to $to.
     * Returns false when the order is not in status $from any more (nothing is changed).
     */
    public function updateStatus(int $orderId, OrderStatus $from, OrderStatus $to): bool;
}
