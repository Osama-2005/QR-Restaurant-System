<?php

declare(strict_types=1);

namespace Tests\Unit;

use DineFlow\Domain\Order;
use DineFlow\Domain\OrderItem;
use DineFlow\Domain\OrderStatus;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class OrderTest extends TestCase
{
    public function testCreatesOrderWithItemsAndStatus(): void
    {
        $item = new OrderItem('Pizza', 2);
        $order = new Order(101, [$item], OrderStatus::NEW);

        $this->assertSame(101, $order->getNumber());
        $this->assertCount(1, $order->getItems());
        $this->assertSame(OrderStatus::NEW, $order->getStatus());
    }

    public function testRejectsInvalidOrderNumber(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Order(0, [new OrderItem('Pizza', 1)]);
    }

    public function testRejectsEmptyOrder(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Order(101, []);
    }

    public function testRejectsInvalidOrderItem(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new Order(101, ['Invalid item']);
    }
}
